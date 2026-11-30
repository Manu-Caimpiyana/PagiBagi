<?php

namespace App\Services\Funds;

use App\Models\Expense;
use App\Models\Fund;
use App\Models\SubmissionFundTotal;
use Illuminate\Support\Collection;

class FundBalanceService
{
    /**
     * @return Collection<int, array{fund: Fund, verified_in: int, approved_out: int, balance: int}>
     */
    public function getActiveFundBalances(): Collection
    {
        $activeFunds = Fund::query()
            ->where('status', 'active')
            ->orderBy('id')
            ->get();

        if ($activeFunds->isEmpty()) {
            return collect();
        }

        $fundIds = $activeFunds->pluck('id')->all();

        $verifiedInByFund = SubmissionFundTotal::query()
            ->selectRaw('submission_fund_totals.fund_id, COALESCE(SUM(submission_fund_totals.verified_amount), 0) as total_in')
            ->join('collection_submissions', 'collection_submissions.id', '=', 'submission_fund_totals.submission_id')
            ->where('collection_submissions.status', 'verified')
            ->whereIn('submission_fund_totals.fund_id', $fundIds)
            ->groupBy('submission_fund_totals.fund_id')
            ->pluck('total_in', 'submission_fund_totals.fund_id');

        $approvedOutByFund = Expense::query()
            ->selectRaw('fund_id, COALESCE(SUM(total_amount), 0) as total_out')
            ->where('status', 'approved')
            ->whereIn('fund_id', $fundIds)
            ->groupBy('fund_id')
            ->pluck('total_out', 'fund_id');

        return $activeFunds->map(function (Fund $fund) use ($verifiedInByFund, $approvedOutByFund): array {
            $verifiedIn = (int) ($verifiedInByFund[$fund->id] ?? 0);
            $approvedOut = (int) ($approvedOutByFund[$fund->id] ?? 0);

            return [
                'fund' => $fund,
                'verified_in' => $verifiedIn,
                'approved_out' => $approvedOut,
                'balance' => $verifiedIn - $approvedOut,
            ];
        });
    }

    public function getTotalVerifiedBalance(): int
    {
        return (int) $this->getActiveFundBalances()->sum('balance');
    }

    public function getAvailableBalance(int $fundId): int
    {
        $verifiedIn = (int) SubmissionFundTotal::query()
            ->join('collection_submissions', 'collection_submissions.id', '=', 'submission_fund_totals.submission_id')
            ->where('collection_submissions.status', 'verified')
            ->where('submission_fund_totals.fund_id', $fundId)
            ->sum('submission_fund_totals.verified_amount');

        $approvedOut = (int) Expense::query()
            ->where('status', 'approved')
            ->where('fund_id', $fundId)
            ->sum('total_amount');

        return $verifiedIn - $approvedOut;
    }

    /**
     * @param  array<int, int>  $fundIds
     * @return array<int, array{verified_in: int, approved_out: int, balance: int}>
     */
    public function getFundStatsByIds(array $fundIds): array
    {
        if ($fundIds === []) {
            return [];
        }

        $verifiedInByFund = SubmissionFundTotal::query()
            ->selectRaw('submission_fund_totals.fund_id, COALESCE(SUM(submission_fund_totals.verified_amount), 0) as total_in')
            ->join('collection_submissions', 'collection_submissions.id', '=', 'submission_fund_totals.submission_id')
            ->where('collection_submissions.status', 'verified')
            ->whereIn('submission_fund_totals.fund_id', $fundIds)
            ->groupBy('submission_fund_totals.fund_id')
            ->pluck('total_in', 'submission_fund_totals.fund_id');

        $approvedOutByFund = Expense::query()
            ->selectRaw('fund_id, COALESCE(SUM(total_amount), 0) as total_out')
            ->where('status', 'approved')
            ->whereIn('fund_id', $fundIds)
            ->groupBy('fund_id')
            ->pluck('total_out', 'fund_id');

        $stats = [];
        foreach ($fundIds as $fundId) {
            $verifiedIn = (int) ($verifiedInByFund[$fundId] ?? 0);
            $approvedOut = (int) ($approvedOutByFund[$fundId] ?? 0);

            $stats[(int) $fundId] = [
                'verified_in' => $verifiedIn,
                'approved_out' => $approvedOut,
                'balance' => $verifiedIn - $approvedOut,
            ];
        }

        return $stats;
    }
}
