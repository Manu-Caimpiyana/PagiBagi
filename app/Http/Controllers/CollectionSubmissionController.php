<?php

namespace App\Http\Controllers;

use App\Models\CollectionSubmission;
use App\Models\Fund;
use App\Models\User;
use App\Services\Collections\CollectionSubmissionService;
use App\Services\Notifications\NotificationDispatcherService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CollectionSubmissionController extends Controller
{
    public function __construct(
        private readonly CollectionSubmissionService $collectionService,
        private readonly NotificationDispatcherService $notificationDispatcher,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user()->load(['rombel', 'rayon']);
        $today = Carbon::today();
        $isFriday = $today->isFriday();
        $isTestingBypass = ! $isFriday && $this->isNonFridayTestingEnabled();
        $canOpenToday = $isFriday || $isTestingBypass;
        $nextFridayDate = $isFriday ? $today->copy() : $today->copy()->next(Carbon::FRIDAY);

        $rombelStudentCount = 0;
        $todaySubmission = null;
        $submissions = collect();
        $totalVerifiedAmount = 0;

        if ($user->rombel_id) {
            $rombelStudentCount = $this->collectionService
                ->getActiveStudentsForRombel((int) $user->rombel_id)
                ->count();

            if ($canOpenToday) {
                $todaySubmission = CollectionSubmission::query()
                    ->with(['fundTotals.fund'])
                    ->where('rombel_id', $user->rombel_id)
                    ->whereDate('collection_date', $today->toDateString())
                    ->first();
            }

            $submissions = CollectionSubmission::query()
                ->with(['fundTotals.fund', 'verifier'])
                ->where('rombel_id', $user->rombel_id)
                ->orderByDesc('collection_date')
                ->paginate(10);

            $totalVerifiedAmount = (int) CollectionSubmission::query()
                ->where('rombel_id', $user->rombel_id)
                ->where('status', 'verified')
                ->withSum('fundTotals', 'verified_amount')
                ->get()
                ->sum('fund_totals_sum_verified_amount');
        }

        $activeFunds = Fund::query()->where('status', 'active')->orderBy('id')->get();

        return view('sekretaris.setoran.index', [
            'user' => $user,
            'isFriday' => $isFriday,
            'canOpenToday' => $canOpenToday,
            'isTestingBypass' => $isTestingBypass,
            'todayDate' => $today,
            'nextFridayDate' => $nextFridayDate,
            'todaySubmission' => $todaySubmission,
            'submissions' => $submissions,
            'rombelStudentCount' => $rombelStudentCount,
            'activeFunds' => $activeFunds,
            'totalVerifiedAmount' => $totalVerifiedAmount,
        ]);
    }

    public function start(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->rombel_id) {
            return redirect()->route('sekretaris.setoran.index')
                ->with('error', 'Akun Anda belum terhubung ke rombel mana pun. Hubungi Guru PJ.');
        }

        if (! $this->canOpenSubmissionToday(Carbon::today())) {
            return redirect()->route('sekretaris.setoran.index')
                ->with('error', 'Setoran mingguan hanya dapat dibuka pada hari Jumat.');
        }

        $submission = $this->collectionService->openTodayDraftForSecretary($user);

        return redirect()->route('sekretaris.setoran.show', $submission);
    }

    private function isNonFridayTestingEnabled(): bool
    {
        return (bool) config('pagibagi.testing.allow_non_friday_submission', false);
    }

    private function canOpenSubmissionToday(Carbon $today): bool
    {
        return $today->isFriday() || $this->isNonFridayTestingEnabled();
    }

    public function show(Request $request, CollectionSubmission $submission): View
    {
        $user = $request->user()->load(['rombel', 'rayon']);

        if ((int) $submission->rombel_id !== (int) $user->rombel_id) {
            abort(403, 'Anda tidak berwenang mengakses setoran rombel lain.');
        }

        $this->notificationDispatcher->markEntityNotificationsAsRead(
            $user,
            ['collection_submission', 'submission'],
            $submission->id,
        );

        if ($submission->status === 'draft') {
            $this->collectionService->syncActiveFundsForDraft($submission);
        }

        $submission->load(['rombel', 'submitter', 'verifier', 'fundTotals.fund']);

        $displayFundTotals = $submission->status === 'draft'
            ? $submission->fundTotals->filter(fn ($fundTotal) => $fundTotal->fund?->status === 'active')->values()
            : $submission->fundTotals->sortBy('fund_id')->values();

        $students = $this->collectionService->getActiveStudentsForRombel((int) $submission->rombel_id);
        $contributionsMap = $this->collectionService->getContributionsMap($submission);
        $isEditable = $submission->status === 'draft';

        return view('sekretaris.setoran.show', [
            'user' => $user,
            'submission' => $submission,
            'displayFundTotals' => $displayFundTotals,
            'students' => $students,
            'contributionsMap' => $contributionsMap,
            'isEditable' => $isEditable,
        ]);
    }

    public function upsertContribution(Request $request, CollectionSubmission $submission): JsonResponse
    {
        if ((int) $submission->rombel_id !== (int) $request->user()->rombel_id) {
            abort(403, 'Anda tidak berwenang mengubah setoran rombel lain.');
        }

        if ($submission->status !== 'draft') {
            return response()->json([
                'message' => 'Setoran sudah dikirim atau diverifikasi sehingga tidak dapat diubah.',
            ], 422);
        }

        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.user_id' => ['required', 'integer'],
            'items.*.fund_id' => ['required', 'integer'],
            'items.*.amount' => ['nullable', 'integer', 'min:0', 'max:100000000'],
        ], [
            'items.required' => 'Daftar item infak wajib diisi.',
            'items.array' => 'Format daftar item infak tidak valid.',
            'items.*.user_id.required' => 'ID siswa wajib diisi.',
            'items.*.user_id.integer' => 'ID siswa harus berupa angka.',
            'items.*.fund_id.required' => 'ID dana wajib diisi.',
            'items.*.fund_id.integer' => 'ID dana harus berupa angka.',
            'items.*.amount.integer' => 'Nominal infak harus berupa bilangan bulat rupiah.',
            'items.*.amount.min' => 'Nominal infak tidak boleh bernilai negatif.',
            'items.*.amount.max' => 'Nominal infak maksimal Rp 100.000.000 per siswa.',
        ]);

        $validStudentIds = User::query()
            ->where('rombel_id', $submission->rombel_id)
            ->whereIn('role', ['siswa', 'sekretaris'])
            ->where('is_active', true)
            ->pluck('id')
            ->flip();

        $activeFundIds = Fund::query()
            ->where('status', 'active')
            ->pluck('id')
            ->flip();

        foreach ($validated['items'] as $index => $item) {
            if (! $validStudentIds->has((int) $item['user_id'])) {
                return response()->json([
                    'message' => 'Siswa pada baris ke-'.($index + 1).' bukan anggota aktif rombel ini.',
                    'errors' => [
                        "items.{$index}.user_id" => ['Siswa bukan anggota aktif rombel ini.'],
                    ],
                ], 422);
            }

            if (! $activeFundIds->has((int) $item['fund_id'])) {
                return response()->json([
                    'message' => 'Dana pada baris ke-'.($index + 1).' tidak berstatus aktif.',
                    'errors' => [
                        "items.{$index}.fund_id" => ['Dana tidak berstatus aktif.'],
                    ],
                ], 422);
            }
        }

        $summary = $this->collectionService->upsertContributions($submission, $validated['items']);

        return response()->json([
            'status' => 'saved',
            'saved_at' => now()->toIso8601String(),
            ...$summary,
        ]);
    }

    public function updateCashCounter(Request $request, CollectionSubmission $submission): JsonResponse
    {
        if ($guardResponse = $this->guardMutableDraftSubmission($request, $submission)) {
            return $guardResponse;
        }

        $rules = [
            'breakdown' => ['required', 'array'],
        ];

        $messages = [
            'breakdown.required' => 'Rincian pecahan uang wajib diisi.',
            'breakdown.array' => 'Format rincian pecahan tidak valid.',
        ];

        foreach (CollectionSubmissionService::CASH_DENOMINATIONS as $denomination) {
            $rules["breakdown.{$denomination}"] = ['nullable', 'integer', 'min:0', 'max:100000'];
            $messages["breakdown.{$denomination}.integer"] = "Jumlah pecahan Rp {$denomination} harus berupa bilangan bulat.";
            $messages["breakdown.{$denomination}.min"] = "Jumlah pecahan Rp {$denomination} tidak boleh negatif.";
            $messages["breakdown.{$denomination}.max"] = "Jumlah pecahan Rp {$denomination} melebihi batas maksimum.";
        }

        $validated = $request->validate($rules, $messages);

        $allowedKeys = array_map('strval', CollectionSubmissionService::CASH_DENOMINATIONS);
        $providedKeys = array_map('strval', array_keys((array) $request->input('breakdown', [])));
        $unknownKeys = array_diff($providedKeys, $allowedKeys);

        if ($unknownKeys !== []) {
            return response()->json([
                'message' => 'Terdapat pecahan uang yang tidak valid.',
                'errors' => [
                    'breakdown' => ['Hanya 8 pecahan resmi (100000, 50000, 20000, 10000, 5000, 2000, 1000, 500) yang diizinkan.'],
                ],
            ], 422);
        }

        $result = $this->collectionService->updateCashCounter(
            $submission,
            $validated['breakdown'] ?? [],
        );

        return response()->json([
            'status' => 'saved',
            ...$result,
        ]);
    }

    public function submit(Request $request, CollectionSubmission $submission): JsonResponse|RedirectResponse
    {
        if ((int) $submission->rombel_id !== (int) $request->user()->rombel_id) {
            abort(403, 'Anda tidak berwenang mengirim setoran rombel lain.');
        }

        $validated = $request->validate([
            'physical_form_handed_over' => ['nullable', 'boolean'],
        ]);

        $handedOver = (bool) ($validated['physical_form_handed_over'] ?? false);

        $this->collectionService->submitToGuruPj($submission, $request->user(), $handedOver);

        $message = 'Setoran berhasil dikirim ke Guru PJ dan sekarang terkunci (mode baca-saja).';

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'submitted',
                'message' => $message,
            ]);
        }

        return redirect()->route('sekretaris.setoran.show', $submission)->with('success', $message);
    }

    public function markPhysicalFormHandedOver(Request $request, CollectionSubmission $submission): JsonResponse|RedirectResponse
    {
        if ((int) $submission->rombel_id !== (int) $request->user()->rombel_id) {
            abort(403, 'Anda tidak berwenang memperbarui setoran rombel lain.');
        }

        $validated = $request->validate([
            'physical_form_handed_over' => ['required', 'boolean'],
        ]);

        $handedOver = (bool) $validated['physical_form_handed_over'];
        $updated = $this->collectionService->markPhysicalHandover($submission, $handedOver);

        $message = $updated->physical_form_handed_over
            ? 'Map fisik & uang tunai ditandai sudah diserahkan ke Guru PJ.'
            : 'Status penyerahan map fisik dikembalikan ke belum diserahkan.';

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'updated',
                'physical_form_handed_over' => $updated->physical_form_handed_over,
                'message' => $message,
            ]);
        }

        return redirect()->route('sekretaris.setoran.show', $submission)->with('success', $message);
    }

    public function startRevision(Request $request, CollectionSubmission $submission): JsonResponse|RedirectResponse
    {
        if ((int) $submission->rombel_id !== (int) $request->user()->rombel_id) {
            abort(403, 'Anda tidak berwenang membuka kembali setoran rombel lain.');
        }

        $this->collectionService->reopenForRevision($submission, $request->user());

        $message = 'Lembar setoran dibuka kembali ke mode draft. Silakan perbaiki data lalu kirim ulang ke Guru PJ.';

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'draft',
                'message' => $message,
            ]);
        }

        return redirect()->route('sekretaris.setoran.show', $submission)->with('success', $message);
    }

    private function guardMutableDraftSubmission(Request $request, CollectionSubmission $submission): ?JsonResponse
    {
        if ((int) $submission->rombel_id !== (int) $request->user()->rombel_id) {
            abort(403, 'Anda tidak berwenang mengubah setoran rombel lain.');
        }

        if ($submission->status !== 'draft') {
            return response()->json([
                'message' => 'Setoran sudah dikirim atau diverifikasi sehingga tidak dapat diubah.',
            ], 422);
        }

        return null;
    }

    private function validationFailure(Request $request, string $message, string $field): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'errors' => [$field => [$message]],
            ], 422);
        }

        return redirect()->route('sekretaris.setoran.show', $request->route('submission'))
            ->withErrors([$field => $message])
            ->with('error', $message);
    }
}
