<?php

namespace App\Services\Funds;

use App\Models\Contribution;
use App\Models\Expense;
use App\Models\Fund;
use App\Models\SubmissionFundTotal;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class PublicCampaignService
{
    public function __construct(
        private readonly FundBalanceService $fundBalanceService,
    ) {}

    /**
     * @return array{active: int, completed: int}
     */
    public function getStatusCounts(): array
    {
        $counts = Fund::query()
            ->selectRaw('status, COUNT(*) as total')
            ->where('type', 'campaign')
            ->whereIn('status', ['active', 'completed'])
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        return [
            'active' => (int) ($counts['active'] ?? 0),
            'completed' => (int) ($counts['completed'] ?? 0),
        ];
    }

    public function getPublicCampaigns(string $status = 'active'): LengthAwarePaginator
    {
        $safeStatus = in_array($status, ['active', 'completed'], true) ? $status : 'active';

        return Fund::query()
            ->where('type', 'campaign')
            ->where('status', $safeStatus)
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->paginate(9)
            ->withQueryString();
    }

    /**
     * @param  iterable<int, Fund>  $campaigns
     * @return array<int, array<string, int|float|bool>>
     */
    public function getMetricsForCollection(iterable $campaigns): array
    {
        $ids = [];
        foreach ($campaigns as $campaign) {
            $ids[] = $campaign->id;
        }

        $stats = $this->fundBalanceService->getFundStatsByIds($ids);
        $result = [];

        foreach ($campaigns as $campaign) {
            $stat = $stats[$campaign->id] ?? ['verified_in' => 0, 'approved_out' => 0, 'balance' => 0];
            $collected = $stat['verified_in'];
            $spent = $stat['approved_out'];
            $target = max(1, (int) $campaign->target_amount);
            $percentage = round(($collected / $target) * 100, 1);

            $daysRemaining = $campaign->status === 'active' && $campaign->end_date
                ? max(0, (int) now()->startOfDay()->diffInDays($campaign->end_date->startOfDay(), false))
                : 0;

            $isPeriodEnded = $campaign->status === 'active'
                && $campaign->end_date !== null
                && $campaign->end_date->startOfDay()->lt(now()->startOfDay());

            $result[$campaign->id] = [
                'collected_amount' => $collected,
                'spent_amount' => $spent,
                'available_balance' => max(0, $collected - $spent),
                'target_amount' => (int) $campaign->target_amount,
                'percentage' => $percentage,
                'bar_width' => min(100, $percentage),
                'days_remaining' => $daysRemaining,
                'is_period_ended' => $isPeriodEnded,
            ];
        }

        return $result;
    }

    /**
     * @return array<string, int|float|bool>
     */
    public function getCampaignMetrics(Fund $fund): array
    {
        $base = $this->getMetricsForCollection([$fund])[$fund->id] ?? [
            'collected_amount' => 0,
            'spent_amount' => 0,
            'available_balance' => 0,
            'target_amount' => (int) $fund->target_amount,
            'percentage' => 0.0,
            'bar_width' => 0.0,
            'days_remaining' => 0,
            'is_period_ended' => false,
        ];

        $rombelCount = (int) SubmissionFundTotal::query()
            ->join('collection_submissions', 'collection_submissions.id', '=', 'submission_fund_totals.submission_id')
            ->where('submission_fund_totals.fund_id', $fund->id)
            ->where('submission_fund_totals.verified_amount', '>', 0)
            ->where('collection_submissions.status', 'verified')
            ->distinct('collection_submissions.rombel_id')
            ->count('collection_submissions.rombel_id');

        $studentCount = (int) Contribution::query()
            ->join('collection_submissions', 'collection_submissions.id', '=', 'contributions.submission_id')
            ->where('contributions.fund_id', $fund->id)
            ->where('contributions.amount', '>', 0)
            ->where('collection_submissions.status', 'verified')
            ->distinct('contributions.user_id')
            ->count('contributions.user_id');

        return array_merge($base, [
            'participating_rombel_count' => $rombelCount,
            'participating_student_count' => $studentCount,
        ]);
    }

    /**
     * @return array{expenses: Collection<int, Expense>, private_count: int}
     */
    public function getPublicExpenses(Fund $fund): array
    {
        $expenses = Expense::query()
            ->where('fund_id', $fund->id)
            ->where('status', 'approved')
            ->where('is_public', true)
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->get();

        $privateCount = Expense::query()
            ->where('fund_id', $fund->id)
            ->where('status', 'approved')
            ->where('is_public', false)
            ->count();

        return [
            'expenses' => $expenses,
            'private_count' => $privateCount,
        ];
    }

    public function maskBeneficiaryName(string $name, string $purposeType): string
    {
        if (! in_array($purposeType, ['bantuan_siswa', 'bantuan_warga'], true)) {
            return $name;
        }

        $words = preg_split('/\s+/', trim($name)) ?: [];
        $masked = array_map(static function (string $word): string {
            if ($word === '') {
                return '';
            }

            return mb_substr($word, 0, 1).'***';
        }, $words);

        return implode(' ', array_filter($masked));
    }
}
