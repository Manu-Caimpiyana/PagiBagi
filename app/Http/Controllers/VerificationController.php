<?php

namespace App\Http\Controllers;

use App\Models\CollectionSubmission;
use App\Models\Rombel;
use App\Services\Collections\CollectionSubmissionService;
use App\Services\Collections\VerificationService;
use App\Services\Funds\FundBalanceService;
use App\Services\Notifications\NotificationDispatcherService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class VerificationController extends Controller
{
    public function __construct(
        private readonly VerificationService $verificationService,
        private readonly FundBalanceService $fundBalanceService,
        private readonly CollectionSubmissionService $collectionService,
        private readonly NotificationDispatcherService $notificationDispatcher,
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        $validated = $request->validate([
            'status' => ['nullable', 'in:all,submitted,revision_requested,verified,draft'],
            'rombel_id' => ['nullable', 'integer', 'exists:rombels,id'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'monitor_date' => ['nullable', 'date'],
            'notification_id' => ['nullable', 'uuid'],
            'table' => ['nullable', 'in:submissions,monitor'],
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

        if ($request->ajax()) {
            if (($validated['table'] ?? 'submissions') === 'monitor') {
                return $this->monitorDataTable($monitorDate);
            }

            return $this->submissionsDataTable($filters);
        }

        $statusCounts = $this->verificationService->getStatusCounts();
        $unsubmittedRombels = $this->verificationService->getUnsubmittedRombelsForDate($monitorDate);
        $fundBalances = $this->fundBalanceService->getActiveFundBalances();
        $totalVerifiedBalance = (int) $fundBalances->sum('balance');

        $rombels = Rombel::query()
            ->orderByDesc('is_active')
            ->orderByDesc('academic_year')
            ->orderBy('name')
            ->get();

        return view('guru-pj.verifikasi.index', compact(
            'user',
            'activeStatus',
            'filters',
            'monitorDate',
            'statusCounts',
            'unsubmittedRombels',
            'fundBalances',
            'totalVerifiedBalance',
            'rombels',
        ));
    }

    /**
     * @param  array{status: string, rombel_id: mixed, date_from: mixed, date_to: mixed}  $filters
     */
    private function submissionsDataTable(array $filters): JsonResponse
    {
        $statusBadges = [
            'submitted' => ['label' => 'Menunggu Verifikasi', 'class' => 'border-[#B9D4F1] bg-[#E7F1FC] text-[#346392]'],
            'revision_requested' => ['label' => 'Perlu Revisi', 'class' => 'border-[#F2C2B0] bg-[#FCEAE3] text-[#A84628]'],
            'verified' => ['label' => 'Terverifikasi', 'class' => 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330]'],
            'draft' => ['label' => 'Draft', 'class' => 'border-[#D6CFC0] bg-[#EFE8D8] text-[#5C584F]'],
        ];

        $query = $this->verificationService->getFilteredSubmissionsQuery($filters);

        return DataTables::eloquent($query)
            ->setRowId(fn (CollectionSubmission $submission): string => 'verifikasi-row-'.$submission->id)
            ->setRowClass('transition-colors hover:bg-[#FAF5EB]/45')
            ->addColumn('rombel_info', function (CollectionSubmission $submission): string {
                $rombelName = e($submission->rombel?->name ?? '-');
                $academicYear = e($submission->rombel?->academic_year ?? '-');
                $submitter = $submission->submitter
                    ? ' &middot; '.e($submission->submitter->name)
                    : '';

                return '<p id="verifikasi-row-rombel-'.$submission->id.'" class="font-extrabold text-[#1E252B]">'.$rombelName.'</p>'
                    .'<p id="verifikasi-row-meta-'.$submission->id.'" class="text-[11px] text-[#7C7A72]">TA '.$academicYear.$submitter.'</p>';
            })
            ->filterColumn('rombel_info', function ($query, $keyword): void {
                $like = '%'.$keyword.'%';
                $query->where(function ($sub) use ($like): void {
                    $sub->whereHas('rombel', fn ($q) => $q->where('name', 'like', $like)->orWhere('academic_year', 'like', $like))
                        ->orWhereHas('submitter', fn ($q) => $q->where('name', 'like', $like));
                });
            })
            ->editColumn('collection_date', function (CollectionSubmission $submission): string {
                return '<span id="verifikasi-row-date-'.$submission->id.'" class="tabular-nums whitespace-nowrap font-semibold text-[#1E252B]">'
                    .e($submission->collection_date?->translatedFormat('d M Y') ?? '-')
                    .'</span>';
            })
            ->addColumn('fund_breakdown', function (CollectionSubmission $submission): string {
                $totalDigital = (int) $submission->fundTotals->sum('digital_amount');
                $physical = (int) $submission->physical_amount;
                $hasDiff = $physical !== $totalDigital;

                $html = '<div id="verifikasi-row-funds-'.$submission->id.'" class="space-y-1">';
                foreach ($submission->fundTotals as $ft) {
                    $fundName = e($ft->fund?->name ?? 'Dana');
                    $amount = number_format((int) $ft->digital_amount, 0, ',', '.');
                    $html .= '<div id="verifikasi-row-'.$submission->id.'-fund-'.$ft->id.'" class="tabular-nums flex items-center gap-2 text-[11px]">'
                        .'<span class="font-bold text-[#4E565E]">'.$fundName.':</span>'
                        .'<span class="font-extrabold text-[#1E252B]">Rp '.$amount.'</span>'
                        .'</div>';
                }

                $diffBadge = $hasDiff
                    ? '<span id="verifikasi-row-'.$submission->id.'-diff" class="rounded-full border border-[#F2C2B0] bg-[#FCEAE3] px-1.5 py-0.5 text-[10px] font-bold text-[#A84628]">Selisih</span>'
                    : '';

                $html .= '<div id="verifikasi-row-'.$submission->id.'-physical" class="tabular-nums flex flex-wrap items-center gap-2 border-t border-[#EFE8D8] pt-1 text-[11px]">'
                    .'<span class="font-semibold text-[#7C7A72]">Fisik Rombel:</span>'
                    .'<span class="font-extrabold text-[#1E252B]">Rp '.number_format($physical, 0, ',', '.').'</span>'
                    .$diffBadge
                    .'</div></div>';

                return $html;
            })
            ->editColumn('submitted_at', function (CollectionSubmission $submission): string {
                if ($submission->submitted_at) {
                    return '<span id="verifikasi-row-submitted-at-'.$submission->id.'" class="tabular-nums whitespace-nowrap text-[#4E565E]">'
                        .e($submission->submitted_at->translatedFormat('d M Y, H:i'))
                        .'</span>';
                }

                return '<span id="verifikasi-row-submitted-at-'.$submission->id.'" class="text-[#7C7A72]">Belum dikirim</span>';
            })
            ->editColumn('status', function (CollectionSubmission $submission) use ($statusBadges): string {
                $badge = $statusBadges[$submission->status] ?? $statusBadges['draft'];
                $handover = $submission->physical_form_handed_over
                    ? '<span id="verifikasi-row-handover-'.$submission->id.'" class="mt-1 block text-[10px] font-semibold text-[#4E6330]">Map fisik diserahkan</span>'
                    : '';

                return '<span id="verifikasi-row-status-'.$submission->id.'" class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-bold '.$badge['class'].'">'
                    .e($badge['label']).'</span>'.$handover;
            })
            ->addColumn('action', function (CollectionSubmission $submission): string {
                $url = e(route('guru-pj.verifikasi.show', $submission));

                return '<a id="verifikasi-btn-show-'.$submission->id.'" href="'.$url.'" class="inline-flex items-center gap-1 rounded-full bg-[#E87B5A] px-3.5 py-1.5 text-[11px] font-bold text-white transition hover:bg-[#D66A4A]">'
                    .'<span>Periksa &amp; Verifikasi</span><span aria-hidden="true">&rarr;</span></a>';
            })
            ->rawColumns(['rombel_info', 'collection_date', 'fund_breakdown', 'submitted_at', 'status', 'action'])
            ->toJson();
    }

    private function monitorDataTable(string $monitorDate): JsonResponse
    {
        $unsubmittedStatusLabels = [
            'not_started' => ['label' => 'Belum Membuka Setoran', 'class' => 'border-[#D6CFC0] bg-[#EFE8D8] text-[#5C584F]'],
            'draft' => ['label' => 'Masih Draft', 'class' => 'border-[#B9D4F1] bg-[#E7F1FC] text-[#346392]'],
            'revision_requested' => ['label' => 'Perlu Revisi', 'class' => 'border-[#F2C2B0] bg-[#FCEAE3] text-[#A84628]'],
        ];

        $rows = $this->verificationService->getUnsubmittedRombelsForDate($monitorDate)
            ->map(function (array $item) use ($unsubmittedStatusLabels): array {
                $rombel = $item['rombel'];
                $uBadge = $unsubmittedStatusLabels[$item['submission_status']] ?? $unsubmittedStatusLabels['not_started'];

                return [
                    'rombel_id' => $rombel->id,
                    'rombel_name' => $rombel->name,
                    'rombel_display' => '<span class="font-bold text-[#1E252B]">'.e($rombel->name).'</span>'
                        .' <span class="ml-1 text-[11px] font-normal text-[#7C7A72]">('.e($rombel->academic_year).')</span>',
                    'secretary_name' => $item['secretary_name'],
                    'status_badge' => '<span id="verifikasi-monitor-status-'.$rombel->id.'" class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-bold '.$uBadge['class'].'">'
                        .e($uBadge['label']).'</span>',
                ];
            });

        return DataTables::collection($rows)
            ->setRowId(fn (array $row): string => 'verifikasi-monitor-row-'.$row['rombel_id'])
            ->rawColumns(['rombel_display', 'status_badge'])
            ->toJson();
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

        $user = $request->user();

        return view('guru-pj.verifikasi.show', compact(
            'user',
            'submission',
            'students',
            'contributionsMap',
        ));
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
