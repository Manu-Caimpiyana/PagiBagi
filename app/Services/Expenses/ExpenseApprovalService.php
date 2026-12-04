<?php

namespace App\Services\Expenses;

use App\Models\DonationRequest;
use App\Models\Expense;
use App\Models\Fund;
use App\Models\User;
use App\Notifications\ExpenseDecidedNotification;
use App\Services\Funds\FundBalanceService;
use App\Services\Notifications\NotificationDispatcherService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExpenseApprovalService
{
    public function __construct(
        private readonly FundBalanceService $fundBalanceService,
        private readonly ReceiptNumberGeneratorService $receiptGenerator,
        private readonly NotificationDispatcherService $notificationDispatcher,
    ) {}

    /**
     * @return array<string, int>
     */
    public function getStatusCounts(): array
    {
        $counts = Expense::query()
            ->selectRaw('status, COUNT(*) as total')
            ->whereIn('status', ['pending_approval', 'approved', 'rejected'])
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $pending = (int) ($counts['pending_approval'] ?? 0);
        $approved = (int) ($counts['approved'] ?? 0);
        $rejected = (int) ($counts['rejected'] ?? 0);

        return [
            'pending_approval' => $pending,
            'approved' => $approved,
            'rejected' => $rejected,
            'all' => $pending + $approved + $rejected,
        ];
    }

    /**
     * @param  array{status?: ?string, search?: ?string}  $filters
     * @return Builder<Expense>
     */
    public function getFilteredExpensesQuery(array $filters): Builder
    {
        $status = $filters['status'] ?? 'pending_approval';
        $search = trim((string) ($filters['search'] ?? ''));

        $query = Expense::query()
            ->with(['fund', 'donationRequest', 'creator', 'approver'])
            ->select('expenses.*');

        if ($status === 'all') {
            $query->whereIn('expenses.status', ['pending_approval', 'approved', 'rejected']);
        } else {
            $query->where('expenses.status', $status);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('beneficiary_name', 'like', "%{$search}%")
                    ->orWhere('receipt_number', 'like', "%{$search}%");
            });
        }

        return $query;
    }

    /**
     * @param  array{status?: ?string, search?: ?string}  $filters
     */
    public function getFilteredExpenses(array $filters): LengthAwarePaginator
    {
        $status = $filters['status'] ?? 'pending_approval';
        $query = $this->getFilteredExpensesQuery($filters);

        if ($status === 'all') {
            $query->orderByRaw("CASE status WHEN 'pending_approval' THEN 1 WHEN 'approved' THEN 2 ELSE 3 END");
        }

        return $query
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();
    }

    public function approve(Expense $expense, User $kepalaSekolah): Expense
    {
        return DB::transaction(function () use ($expense, $kepalaSekolah): Expense {
            $locked = Expense::query()
                ->whereKey($expense->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== 'pending_approval') {
                throw ValidationException::withMessages([
                    'status' => 'Laporan pengeluaran ini tidak berstatus menunggu persetujuan.',
                ]);
            }

            Fund::query()->whereKey($locked->fund_id)->lockForUpdate()->firstOrFail();
            $balance = $this->fundBalanceService->getAvailableBalance((int) $locked->fund_id);

            if ((int) $locked->total_amount > $balance) {
                throw ValidationException::withMessages([
                    'balance' => 'Saldo dana sumber saat ini (Rp '.number_format($balance, 0, ',', '.').') tidak mencukupi untuk menyetujui pengeluaran ini.',
                ]);
            }

            $approvedAt = now();
            $receiptNumber = $this->receiptGenerator->nextNumber((int) $approvedAt->format('Y'));

            $locked->update([
                'status' => 'approved',
                'approved_by' => $kepalaSekolah->id,
                'approved_at' => $approvedAt,
                'rejection_note' => null,
                'receipt_number' => $receiptNumber,
            ]);

            if ($locked->donation_request_id !== null) {
                DonationRequest::query()
                    ->whereKey($locked->donation_request_id)
                    ->where('status', 'approved')
                    ->update(['status' => 'disbursed']);
            }

            $locked->load(['fund', 'creator']);
            if ($locked->creator !== null) {
                $this->notificationDispatcher->dispatchUnique(
                    [$locked->creator],
                    new ExpenseDecidedNotification($locked),
                );
            }

            return $locked->fresh(['fund', 'items', 'creator', 'approver', 'donationRequest']);
        });
    }

    public function reject(Expense $expense, User $kepalaSekolah, string $rejectionNote): Expense
    {
        return DB::transaction(function () use ($expense, $kepalaSekolah, $rejectionNote): Expense {
            $locked = Expense::query()
                ->whereKey($expense->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== 'pending_approval') {
                throw ValidationException::withMessages([
                    'status' => 'Laporan pengeluaran ini tidak berstatus menunggu persetujuan.',
                ]);
            }

            $locked->update([
                'status' => 'rejected',
                'approved_by' => $kepalaSekolah->id,
                'approved_at' => null,
                'rejection_note' => trim($rejectionNote),
            ]);

            $locked->load(['fund', 'creator']);
            if ($locked->creator !== null) {
                $this->notificationDispatcher->dispatchUnique(
                    [$locked->creator],
                    new ExpenseDecidedNotification($locked),
                );
            }

            return $locked->fresh(['fund', 'items', 'creator', 'approver', 'donationRequest']);
        });
    }
}
