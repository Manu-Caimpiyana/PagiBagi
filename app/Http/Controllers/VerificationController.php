<?php

namespace App\Http\Controllers;

use App\Models\CollectionSubmission;
use App\Models\Rombel;
use App\Services\Collections\CollectionSubmissionService;
use App\Services\Collections\VerificationService;
use App\Services\Funds\FundBalanceService;
use App\Services\Notifications\NotificationDispatcherService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VerificationController extends Controller
{
    public function __construct(
        private readonly VerificationService $verificationService,
        private readonly FundBalanceService $fundBalanceService,
        private readonly CollectionSubmissionService $collectionService,
        private readonly NotificationDispatcherService $notificationDispatcher,
    ) {}

    public function index(Request $request): View
    {
        $validated = $request->validate([
            'status' => ['nullable', 'in:all,submitted,revision_requested,verified,draft'],
            'rombel_id' => ['nullable', 'integer', 'exists:rombels,id'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'monitor_date' => ['nullable', 'date'],
            'notification_id' => ['nullable', 'uuid'],
        ]);

        $user = $request->user();

        if (! empty($validated['notification_id'])) {
            $notification = $user->unreadNotifications()
                ->where('id', $validated['notification_id'])
                ->first();

            if ($notification) {
                $notification->markAsRead();
            }
        }

        $today = Carbon::today();
        $allowNonFriday = (bool) config('pagibagi.testing.allow_non_friday_submission', false);
        $defaultMonitorDate = ($today->isFriday() || $allowNonFriday)
            ? $today->toDateString()
            : $today->copy()->previous(Carbon::FRIDAY)->toDateString();

        $activeStatus = $validated['status'] ?? 'submitted';
        $monitorDate = $validated['monitor_date'] ?? $defaultMonitorDate;

        $filters = [
            'status' => $activeStatus,
            'rombel_id' => $validated['rombel_id'] ?? null,
            'date_from' => $validated['date_from'] ?? null,
            'date_to' => $validated['date_to'] ?? null,
        ];

        $statusCounts = $this->verificationService->getStatusCounts();
        $submissions = $this->verificationService->getFilteredSubmissions($filters);
        $unsubmittedRombels = $this->verificationService->getUnsubmittedRombelsForDate($monitorDate);
        $fundBalances = $this->fundBalanceService->getActiveFundBalances();
        $totalVerifiedBalance = (int) $fundBalances->sum('balance');

        $rombels = Rombel::query()
            ->orderByDesc('is_active')
            ->orderByDesc('academic_year')
            ->orderBy('name')
            ->get();

        return view('guru-pj.verifikasi.index', [
            'user' => $user,
            'activeStatus' => $activeStatus,
            'filters' => $filters,
            'monitorDate' => $monitorDate,
            'statusCounts' => $statusCounts,
            'submissions' => $submissions,
            'unsubmittedRombels' => $unsubmittedRombels,
            'fundBalances' => $fundBalances,
            'totalVerifiedBalance' => $totalVerifiedBalance,
            'rombels' => $rombels,
        ]);
    }

    public function show(Request $request, CollectionSubmission $submission): View
    {
        $this->notificationDispatcher->markEntityNotificationsAsRead(
            $request->user(),
            ['collection_submission', 'submission'],
            $submission->id,
        );

        $submission->load(['rombel', 'submitter', 'verifier', 'fundTotals.fund']);

        $students = $this->collectionService->getActiveStudentsForRombel((int) $submission->rombel_id);
        $contributionsMap = $this->collectionService->getContributionsMap($submission);

        return view('guru-pj.verifikasi.show', [
            'user' => $request->user(),
            'submission' => $submission,
            'students' => $students,
            'contributionsMap' => $contributionsMap,
        ]);
    }

    public function verify(Request $request, CollectionSubmission $submission): RedirectResponse
    {
        $submission->load('fundTotals');

        $rules = [
            'verified_amounts' => ['required', 'array'],
            'verification_note' => ['nullable', 'string', 'max:1000'],
        ];

        $messages = [
            'verified_amounts.required' => 'Nominal yang diterima per dana wajib diisi.',
        ];

        foreach ($submission->fundTotals as $fundTotal) {
            $rules["verified_amounts.{$fundTotal->fund_id}"] = ['required', 'integer', 'min:0', 'max:1000000000'];
            $messages["verified_amounts.{$fundTotal->fund_id}.required"] = 'Nominal verifikasi wajib diisi.';
            $messages["verified_amounts.{$fundTotal->fund_id}.integer"] = 'Nominal verifikasi harus berupa bilangan bulat rupiah.';
            $messages["verified_amounts.{$fundTotal->fund_id}.min"] = 'Nominal verifikasi tidak boleh negatif.';
        }

        $validated = $request->validate($rules, $messages);

        $hasDifference = false;
        foreach ($submission->fundTotals as $fundTotal) {
            $verifiedAmount = (int) ($validated['verified_amounts'][$fundTotal->fund_id] ?? 0);
            if ($verifiedAmount !== (int) $fundTotal->digital_amount) {
                $hasDifference = true;
                break;
            }
        }

        if ($hasDifference) {
            $request->validate([
                'verification_note' => ['required', 'string', 'min:5', 'max:1000'],
            ], [
                'verification_note.required' => 'Catatan wajib diisi karena jumlah diterima berbeda dari catatan digital.',
                'verification_note.min' => 'Catatan wajib diisi minimal 5 karakter ketika jumlah diterima berbeda dari catatan digital.',
            ]);
        }

        $this->verificationService->verifySubmission(
            $submission,
            $request->user(),
            $validated['verified_amounts'],
            $request->input('verification_note'),
        );

        return redirect()
            ->route('guru-pj.verifikasi.show', $submission)
            ->with('success', 'Setoran berhasil disahkan dan saldo dana telah diperbarui.');
    }

    public function requestRevision(Request $request, CollectionSubmission $submission): RedirectResponse
    {
        $validated = $request->validate([
            'verification_note' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'verification_note.required' => 'Alasan permintaan revisi wajib diisi.',
            'verification_note.min' => 'Alasan permintaan revisi wajib diisi minimal 5 karakter.',
        ]);

        $this->verificationService->requestRevision(
            $submission,
            $request->user(),
            $validated['verification_note'],
        );

        return redirect()
            ->route('guru-pj.verifikasi.show', $submission)
            ->with('success', 'Permintaan revisi telah dikirim ke sekretaris rombel.');
    }
}
