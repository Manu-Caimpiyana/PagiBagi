<?php

namespace App\Services\Reports;

use App\Models\CollectionSubmission;
use App\Models\Contribution;
use App\Models\Expense;
use App\Models\Fund;
use App\Models\SubmissionFundTotal;
use App\Models\User;
use Illuminate\Support\Collection;

class FinancialReportService
{
    /**
     * @param  array{date_from: string, date_to: string, rombel_id?: ?int, fund_id?: ?int}  $filters
     * @return array{rows: Collection<int, array<string, mixed>>, totals: array{count: int, digital_total: int, verified_total: int}}
     */
    public function getSubmissionsReport(array $filters): array
    {
        $dateFrom = $filters['date_from'];
        $dateTo = $filters['date_to'];
        $rombelId = ! empty($filters['rombel_id']) ? (int) $filters['rombel_id'] : null;
        $fundId = ! empty($filters['fund_id']) ? (int) $filters['fund_id'] : null;

        $query = CollectionSubmission::query()
            ->with(['rombel', 'submitter', 'verifier', 'fundTotals.fund'])
            ->where('status', 'verified')
            ->whereBetween('collection_date', [$dateFrom, $dateTo]);

        if ($rombelId !== null) {
            $query->where('rombel_id', $rombelId);
        }

        if ($fundId !== null) {
            $query->whereHas('fundTotals', fn ($q) => $q->where('fund_id', $fundId));
        }

        $submissions = $query
            ->orderBy('collection_date')
            ->orderBy('id')
            ->get();

        $rows = $submissions->map(function (CollectionSubmission $submission) use ($fundId): array {
            $fundTotals = $fundId !== null
                ? $submission->fundTotals->where('fund_id', $fundId)
                : $submission->fundTotals;

            $digitalTotal = (int) $fundTotals->sum('digital_amount');
            $verifiedTotal = (int) $fundTotals->sum(fn ($ft) => (int) ($ft->verified_amount ?? 0));

            $breakdownSummary = $fundTotals
                ->filter(fn ($ft) => ((int) ($ft->verified_amount ?? 0)) > 0 || (int) $ft->digital_amount > 0)
                ->map(fn ($ft): string => ($ft->fund?->name ?? 'Dana').': Rp '.number_format((int) ($ft->verified_amount ?? 0), 0, ',', '.'))
                ->implode(', ');

            return [
                'id' => $submission->id,
                'collection_date' => $submission->collection_date?->toDateString() ?? '-',
                'collection_date_formatted' => $submission->collection_date?->translatedFormat('d M Y') ?? '-',
                'rombel_name' => $submission->rombel?->name ?? '-',
                'academic_year' => $submission->rombel?->academic_year ?? '-',
                'submitter_name' => $submission->submitter?->name ?? '-',
                'verifier_name' => $submission->verifier?->name ?? '-',
                'verified_at_formatted' => $submission->verified_at?->translatedFormat('d M Y, H:i') ?? '-',
                'breakdown_summary' => $breakdownSummary !== '' ? $breakdownSummary : '-',
                'digital_total' => $digitalTotal,
                'verified_total' => $verifiedTotal,
            ];
        });

        return [
            'rows' => $rows,
            'totals' => [
                'count' => $rows->count(),
                'digital_total' => (int) $rows->sum('digital_total'),
                'verified_total' => (int) $rows->sum('verified_total'),
            ],
        ];
    }

    /**
     * @param  array{date_from: string, date_to: string, rombel_id?: ?int, rayon_id?: ?int, fund_id?: ?int}  $filters
     * @return array{rows: Collection<int, array<string, mixed>>, totals: array{student_count: int, contributing_count: int, total_amount: int}}
     */
    public function getStudentContributionsReport(array $filters): array
    {
        $dateFrom = $filters['date_from'];
        $dateTo = $filters['date_to'];
        $rombelId = ! empty($filters['rombel_id']) ? (int) $filters['rombel_id'] : null;
        $rayonId = ! empty($filters['rayon_id']) ? (int) $filters['rayon_id'] : null;
        $fundId = ! empty($filters['fund_id']) ? (int) $filters['fund_id'] : null;

        $contribQuery = Contribution::query()
            ->selectRaw('contributions.user_id, COALESCE(SUM(contributions.amount), 0) as total_amount, COUNT(DISTINCT contributions.submission_id) as submission_count')
            ->join('collection_submissions', 'collection_submissions.id', '=', 'contributions.submission_id')
            ->where('collection_submissions.status', 'verified')
            ->whereBetween('collection_submissions.collection_date', [$dateFrom, $dateTo]);

        if ($fundId !== null) {
            $contribQuery->where('contributions.fund_id', $fundId);
        }

        $contribStats = $contribQuery
            ->groupBy('contributions.user_id')
            ->get()
            ->keyBy('user_id');

        $contributorIds = $contribStats->keys()->map(fn ($id) => (int) $id)->all();

        $studentsQuery = User::withTrashed()
            ->with(['rombel', 'rayon'])
            ->whereIn('role', ['siswa', 'sekretaris'])
            ->where(function ($q) use ($contributorIds): void {
                $q->where(function ($active): void {
                    $active->where('is_active', true)->whereNull('deleted_at');
                });

                if ($contributorIds !== []) {
                    $q->orWhereIn('id', $contributorIds);
                }
            });

        if ($rombelId !== null) {
            $studentsQuery->where('rombel_id', $rombelId);
        }

        if ($rayonId !== null) {
            $studentsQuery->where('rayon_id', $rayonId);
        }

        $students = $studentsQuery
            ->orderBy('name')
            ->get();

        $rows = $students->map(function (User $student) use ($contribStats): array {
            $stat = $contribStats->get($student->id);
            $totalAmount = (int) ($stat->total_amount ?? 0);
            $submissionCount = (int) ($stat->submission_count ?? 0);
            $isArchived = ! $student->is_active || $student->deleted_at !== null;

            return [
                'user_id' => $student->id,
                'nis' => $student->nis ?? '-',
                'name' => $student->name,
                'rombel_name' => $student->rombel?->name ?? '-',
                'rayon_name' => $student->rayon?->name ?? '-',
                'is_archived' => $isArchived,
                'account_status' => $isArchived ? 'Nonaktif/Arsip' : 'Aktif',
                'submission_count' => $submissionCount,
                'total_amount' => $totalAmount,
            ];
        });

        return [
            'rows' => $rows,
            'totals' => [
                'student_count' => $rows->count(),
                'contributing_count' => $rows->filter(fn (array $r): bool => $r['total_amount'] > 0)->count(),
                'total_amount' => (int) $rows->sum('total_amount'),
            ],
        ];
    }

    /**
     * @param  array{date_from: string, date_to: string, fund_id?: ?int, purpose_type?: ?string}  $filters
     * @return array{rows: Collection<int, array<string, mixed>>, totals: array{count: int, total_amount: int}}
     */
    public function getExpensesReport(array $filters): array
    {
        $dateFrom = $filters['date_from'];
        $dateTo = $filters['date_to'];
        $fundId = ! empty($filters['fund_id']) ? (int) $filters['fund_id'] : null;
        $purposeType = $filters['purpose_type'] ?? null;

        $query = Expense::query()
            ->with(['fund', 'approver'])
            ->where('status', 'approved')
            ->whereBetween('expense_date', [$dateFrom, $dateTo]);

        if ($fundId !== null) {
            $query->where('fund_id', $fundId);
        }

        if (! empty($purposeType)) {
            $query->where('purpose_type', $purposeType);
        }

        $expenses = $query
            ->orderBy('expense_date')
            ->orderBy('id')
            ->get();

        $purposeLabels = [
            'bantuan_siswa' => 'Bantuan Siswa',
            'bantuan_warga' => 'Bantuan Warga',
            'kegiatan' => 'Kegiatan Sekolah',
            'pembangunan_masjid' => 'Pembangunan Masjid',
            'operasional' => 'Operasional',
            'lainnya' => 'Lainnya',
        ];

        $rows = $expenses->map(fn (Expense $expense): array => [
            'id' => $expense->id,
            'expense_date' => $expense->expense_date?->toDateString() ?? '-',
            'expense_date_formatted' => $expense->expense_date?->translatedFormat('d M Y') ?? '-',
            'receipt_number' => $expense->receipt_number ?? '-',
            'title' => $expense->title,
            'purpose_type' => $expense->purpose_type,
            'purpose_label' => $purposeLabels[$expense->purpose_type] ?? $expense->purpose_type,
            'fund_name' => $expense->fund?->name ?? '-',
            'beneficiary_name' => $expense->beneficiary_name ?? '-',
            'approver_name' => $expense->approver?->name ?? '-',
            'total_amount' => (int) $expense->total_amount,
        ]);

        return [
            'rows' => $rows,
            'totals' => [
                'count' => $rows->count(),
                'total_amount' => (int) $rows->sum('total_amount'),
            ],
        ];
    }

    /**
     * @return array{rows: Collection<int, array<string, mixed>>, totals: array{opening_balance: int, period_in: int, period_out: int, closing_balance: int}}
     */
    public function getFundBalancesReport(string $dateFrom, string $dateTo): array
    {
        $funds = Fund::query()->orderBy('id')->get();

        $openingIn = SubmissionFundTotal::query()
            ->selectRaw('fund_id, SUM(COALESCE(verified_amount, 0)) as total')
            ->whereHas('submission', fn ($q) => $q
                ->where('status', 'verified')
                ->whereDate('collection_date', '<', $dateFrom))
            ->groupBy('fund_id')
            ->pluck('total', 'fund_id');

        $openingOut = Expense::query()
            ->selectRaw('fund_id, SUM(total_amount) as total')
            ->where('status', 'approved')
            ->whereDate('expense_date', '<', $dateFrom)
            ->groupBy('fund_id')
            ->pluck('total', 'fund_id');

        $periodIn = SubmissionFundTotal::query()
            ->selectRaw('fund_id, SUM(COALESCE(verified_amount, 0)) as total')
            ->whereHas('submission', fn ($q) => $q
                ->where('status', 'verified')
                ->whereBetween('collection_date', [$dateFrom, $dateTo]))
            ->groupBy('fund_id')
            ->pluck('total', 'fund_id');

        $periodOut = Expense::query()
            ->selectRaw('fund_id, SUM(total_amount) as total')
            ->where('status', 'approved')
            ->whereBetween('expense_date', [$dateFrom, $dateTo])
            ->groupBy('fund_id')
            ->pluck('total', 'fund_id');

        $rows = $funds->map(function (Fund $fund) use ($openingIn, $openingOut, $periodIn, $periodOut): array {
            $openingBalance = (int) ($openingIn[$fund->id] ?? 0) - (int) ($openingOut[$fund->id] ?? 0);
            $in = (int) ($periodIn[$fund->id] ?? 0);
            $out = (int) ($periodOut[$fund->id] ?? 0);
            $closingBalance = $openingBalance + $in - $out;

            return [
                'fund_code' => $fund->code,
                'fund_name' => $fund->name,
                'fund_type' => $fund->type,
                'opening_balance' => $openingBalance,
                'period_in' => $in,
                'period_out' => $out,
                'closing_balance' => $closingBalance,
            ];
        });

        return [
            'rows' => $rows,
            'totals' => [
                'opening_balance' => (int) $rows->sum('opening_balance'),
                'period_in' => (int) $rows->sum('period_in'),
                'period_out' => (int) $rows->sum('period_out'),
                'closing_balance' => (int) $rows->sum('closing_balance'),
            ],
        ];
    }
}
