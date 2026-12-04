<?php

namespace App\Services\Transparency;

use App\Models\Expense;
use App\Models\Fund;
use App\Services\Funds\FundBalanceService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

class PublicTransparencyService
{
    public function __construct(
        private readonly FundBalanceService $fundBalanceService,
    ) {}

    /**
     * @return Collection<int, array{fund: Fund, verified_in: int, approved_out: int, balance: int}>
     */
    public function getFundSummaries(): Collection
    {
        return $this->fundBalanceService->getActiveFundBalances();
    }

    /**
     * @return array{count: int, total: int}
     */
    public function getPrivateApprovedExpenseStats(): array
    {
        $row = Expense::query()
            ->selectRaw('COUNT(*) as total_count, COALESCE(SUM(total_amount), 0) as total_amount')
            ->where('status', 'approved')
            ->where('is_public', false)
            ->first();

        return [
            'count' => (int) ($row?->total_count ?? 0),
            'total' => (int) ($row?->total_amount ?? 0),
        ];
    }

    /**
     * @param  array{fund_id?: ?int, month?: ?string}  $filters
     * @return Builder<Expense>
     */
    public function getPublicExpensesQuery(array $filters): Builder
    {
        $query = Expense::query()
            ->with('fund')
            ->select('expenses.*')
            ->where('expenses.status', 'approved')
            ->where('expenses.is_public', true);

        if (! empty($filters['fund_id'])) {
            $query->where('expenses.fund_id', (int) $filters['fund_id']);
        }

        if (! empty($filters['month'])) {
            [$year, $month] = explode('-', (string) $filters['month']);
            $query->whereYear('expenses.expense_date', (int) $year)
                ->whereMonth('expenses.expense_date', (int) $month);
        }

        return $query;
    }

    /**
     * @param  array{fund_id?: ?int, month?: ?string}  $filters
     */
    public function getPublicExpenses(array $filters): LengthAwarePaginator
    {
        return $this->getPublicExpensesQuery($filters)
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();
    }

    /**
     * @return EloquentCollection<int, Fund>
     */
    public function getSelectableFunds(): EloquentCollection
    {
        return Fund::query()
            ->where('status', 'active')
            ->orderBy('id')
            ->get();
    }

    public function maskBeneficiaryName(string $name, string $purposeType): string
    {
        if (! in_array($purposeType, ['bantuan_siswa', 'bantuan_warga'], true)) {
            return $name;
        }

        $words = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY);
        if (empty($words)) {
            return '-';
        }

        return collect($words)
            ->map(fn (string $word): string => mb_strtoupper(mb_substr($word, 0, 1)).'.')
            ->implode(' ');
    }
}
