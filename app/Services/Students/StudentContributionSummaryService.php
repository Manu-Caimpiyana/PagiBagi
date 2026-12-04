<?php

namespace App\Services\Students;

use App\Models\CollectionSubmission;
use App\Models\Contribution;
use App\Models\Fund;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class StudentContributionSummaryService
{
    /**
     * @return array{
     *     totals_by_fund: Collection<int, Contribution>,
     *     grand_verified_total: int,
     *     verified_fridays_count: int,
     *     current_streak: int,
     *     best_streak: int
     * }
     */
    public function getMetricsForStudent(User $student): array
    {
        $totalsByFund = Contribution::query()
            ->selectRaw('contributions.fund_id, funds.name as fund_name, SUM(contributions.amount) as total_amount')
            ->join('collection_submissions', 'collection_submissions.id', '=', 'contributions.submission_id')
            ->join('funds', 'funds.id', '=', 'contributions.fund_id')
            ->where('contributions.user_id', $student->id)
            ->where('collection_submissions.status', 'verified')
            ->groupBy('contributions.fund_id', 'funds.name')
            ->orderBy('contributions.fund_id')
            ->get();

        $participatedDates = Contribution::query()
            ->join('collection_submissions', 'collection_submissions.id', '=', 'contributions.submission_id')
            ->where('contributions.user_id', $student->id)
            ->where('collection_submissions.status', 'verified')
            ->where('contributions.amount', '>', 0)
            ->distinct()
            ->orderBy('collection_submissions.collection_date')
            ->pluck('collection_submissions.collection_date')
            ->map(fn ($date): string => Carbon::parse((string) $date)->toDateString())
            ->values()
            ->all();

        $rombelVerifiedDates = $student->rombel_id
            ? CollectionSubmission::query()
                ->where('rombel_id', $student->rombel_id)
                ->where('status', 'verified')
                ->orderBy('collection_date')
                ->pluck('collection_date')
                ->map(fn ($date): string => Carbon::parse((string) $date)->toDateString())
                ->values()
                ->all()
            : $participatedDates;

        $participatedSet = array_flip($participatedDates);
        $currentStreak = 0;
        $bestStreak = 0;

        foreach ($rombelVerifiedDates as $date) {
            if (isset($participatedSet[$date])) {
                $currentStreak++;
                $bestStreak = max($bestStreak, $currentStreak);
            } else {
                $currentStreak = 0;
            }
        }

        return [
            'totals_by_fund' => $totalsByFund,
            'grand_verified_total' => (int) $totalsByFund->sum('total_amount'),
            'verified_fridays_count' => count($participatedDates),
            'current_streak' => $currentStreak,
            'best_streak' => $bestStreak,
        ];
    }

    /**
     * @param  array{fund_id?: ?int, month?: ?string}  $filters
     * @return Builder<Contribution>
     */
    public function getContributionHistoryQuery(User $student, array $filters): Builder
    {
        $query = Contribution::query()
            ->with(['fund', 'submission'])
            ->join('collection_submissions', 'collection_submissions.id', '=', 'contributions.submission_id')
            ->select('contributions.*', 'collection_submissions.collection_date as submission_date', 'collection_submissions.status as submission_status')
            ->where('contributions.user_id', $student->id);

        if (! empty($filters['fund_id'])) {
            $query->where('contributions.fund_id', (int) $filters['fund_id']);
        }

        if (! empty($filters['month'])) {
            [$year, $month] = explode('-', (string) $filters['month']);
            $query->whereYear('collection_submissions.collection_date', (int) $year)
                ->whereMonth('collection_submissions.collection_date', (int) $month);
        }

        return $query;
    }

    /**
     * @param  array{fund_id?: ?int, month?: ?string}  $filters
     */
    public function getContributionHistory(User $student, array $filters): LengthAwarePaginator
    {
        return $this->getContributionHistoryQuery($student, $filters)
            ->orderByDesc('collection_submissions.collection_date')
            ->orderByDesc('contributions.id')
            ->paginate(15)
            ->withQueryString();
    }

    /**
     * @return Collection<int, Fund>
     */
    public function getSelectableFunds(): Collection
    {
        return Fund::query()
            ->where('status', 'active')
            ->orderBy('id')
            ->get();
    }
}
