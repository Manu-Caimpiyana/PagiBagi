<?php

namespace App\Services\Expenses;

use App\Models\DonationRequest;
use App\Models\Expense;
use App\Models\Fund;
use App\Models\User;
use App\Notifications\ExpenseSubmittedNotification;
use App\Services\Funds\FundBalanceService;
use App\Services\Notifications\NotificationDispatcherService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ExpenseService
{
    public function __construct(
        private readonly FundBalanceService $fundBalanceService,
        private readonly NotificationDispatcherService $notificationDispatcher,
    ) {}

    /**
     * @return array<string, int>
     */
    public function getStatusCounts(): array
    {
        $counts = Expense::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $draft = (int) ($counts['draft'] ?? 0);
        $pending = (int) ($counts['pending_approval'] ?? 0);
        $approved = (int) ($counts['approved'] ?? 0);
        $rejected = (int) ($counts['rejected'] ?? 0);
        $cancelled = (int) ($counts['cancelled'] ?? 0);

        return [
            'draft' => $draft,
            'pending_approval' => $pending,
            'approved' => $approved,
            'rejected' => $rejected,
            'cancelled' => $cancelled,
            'all' => $draft + $pending + $approved + $rejected + $cancelled,
        ];
    }

    /**
     * @param  array{fund_id?: ?int, status?: ?string, date_from?: ?string, date_to?: ?string, search?: ?string}  $filters
     * @return Builder<Expense>
     */
    public function getFilteredExpensesQuery(array $filters): Builder
    {
        $query = Expense::query()
            ->with(['fund', 'donationRequest', 'creator', 'approver'])
            ->select('expenses.*');

        if (! empty($filters['fund_id'])) {
            $query->where('expenses.fund_id', (int) $filters['fund_id']);
        }

        $status = $filters['status'] ?? 'all';
        if ($status !== '' && $status !== 'all') {
            $query->where('expenses.status', $status);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('expenses.expense_date', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('expenses.expense_date', '<=', $filters['date_to']);
        }

        $search = trim((string) ($filters['search'] ?? ''));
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
     * @param  array{fund_id?: ?int, status?: ?string, date_from?: ?string, date_to?: ?string, search?: ?string}  $filters
     */
    public function getFilteredExpenses(array $filters): LengthAwarePaginator
    {
        return $this->getFilteredExpensesQuery($filters)
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();
    }

    /**
     * @return Collection<int, Fund>
     */
    public function getSelectableFunds(): Collection
    {
        return Fund::query()
            ->whereIn('type', ['masjid', 'pagi_berbagi'])
            ->where('status', 'active')
            ->orderBy('id')
            ->get();
    }

    /**
     * @return Collection<int, DonationRequest>
     */
    public function getLinkableDonationRequests(?int $currentDonationRequestId = null): Collection
    {
        return DonationRequest::query()
            ->with('fund')
            ->where('status', 'approved')
            ->where(function ($query) use ($currentDonationRequestId): void {
                $query->whereDoesntHave('expenses', function ($expenseQuery): void {
                    $expenseQuery->whereIn('status', ['draft', 'pending_approval', 'approved']);
                });

                if ($currentDonationRequestId !== null) {
                    $query->orWhere('id', $currentDonationRequestId);
                }
            })
            ->orderByDesc('approved_at')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function saveExpense(
        ?Expense $expense,
        User $guruPj,
        array $data,
        ?UploadedFile $proofFile,
        string $action,
    ): Expense {
        return DB::transaction(function () use ($expense, $guruPj, $data, $proofFile, $action): Expense {
            $lockedExpense = null;
            if ($expense !== null) {
                $lockedExpense = Expense::query()
                    ->whereKey($expense->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (! in_array($lockedExpense->status, ['draft', 'rejected'], true)) {
                    throw ValidationException::withMessages([
                        'status' => 'Laporan pengeluaran yang sedang menunggu persetujuan, disetujui, atau dibatalkan tidak dapat diubah.',
                    ]);
                }
            }

            $fund = Fund::query()
                ->whereKey((int) $data['fund_id'])
                ->whereIn('type', ['masjid', 'pagi_berbagi'])
                ->where('status', 'active')
                ->lockForUpdate()
                ->first();

            if ($fund === null) {
                throw ValidationException::withMessages([
                    'fund_id' => 'Dana sumber yang dipilih tidak valid atau belum aktif.',
                ]);
            }

            $donationRequestId = ! empty($data['donation_request_id'])
                ? (int) $data['donation_request_id']
                : null;

            if ($donationRequestId !== null) {
                $donationRequest = DonationRequest::query()
                    ->whereKey($donationRequestId)
                    ->where('status', 'approved')
                    ->first();

                if ($donationRequest === null) {
                    throw ValidationException::withMessages([
                        'donation_request_id' => 'Pengajuan bantuan yang ditautkan harus berstatus disetujui Kepala Sekolah.',
                    ]);
                }

                $alreadyLinked = Expense::query()
                    ->where('donation_request_id', $donationRequestId)
                    ->whereIn('status', ['draft', 'pending_approval', 'approved'])
                    ->when($lockedExpense !== null, fn ($q) => $q->where('id', '!=', $lockedExpense->id))
                    ->exists();

                if ($alreadyLinked) {
                    throw ValidationException::withMessages([
                        'donation_request_id' => 'Pengajuan bantuan ini sudah tertaut ke laporan pengeluaran lain.',
                    ]);
                }
            }

            $itemsPayload = [];
            $totalAmount = 0;

            foreach ($data['items'] as $item) {
                $qty = (int) $item['quantity'];
                $price = (int) $item['unit_price'];
                $subtotal = $qty * $price;
                $totalAmount += $subtotal;

                $itemsPayload[] = [
                    'name' => trim((string) $item['name']),
                    'quantity' => $qty,
                    'unit_price' => $price,
                    'subtotal' => $subtotal,
                ];
            }

            $existingProofPath = $lockedExpense?->proof_path;

            if ($action === 'submit') {
                if (! $proofFile && ! $existingProofPath) {
                    throw ValidationException::withMessages([
                        'proof' => 'Foto atau dokumen bukti pengeluaran wajib diunggah sebelum diajukan.',
                    ]);
                }

                $balance = $this->fundBalanceService->getAvailableBalance((int) $fund->id);

                if ($totalAmount > $balance) {
                    throw ValidationException::withMessages([
                        'total_amount' => 'Total pengeluaran (Rp '.number_format($totalAmount, 0, ',', '.').') melebihi saldo dana tersedia (Rp '.number_format($balance, 0, ',', '.').').',
                    ]);
                }
            }

            $proofPath = $existingProofPath;
            if ($proofFile !== null) {
                $newPath = $proofFile->store('expenses/proofs', 'public');
                if ($existingProofPath && Storage::disk('public')->exists($existingProofPath)) {
                    Storage::disk('public')->delete($existingProofPath);
                }
                $proofPath = $newPath;
            }

            $targetStatus = $action === 'submit' ? 'pending_approval' : 'draft';

            $record = $lockedExpense ?? new Expense(['created_by' => $guruPj->id]);
            $record->fill([
                'fund_id' => $fund->id,
                'donation_request_id' => $donationRequestId,
                'title' => trim((string) $data['title']),
                'purpose_type' => $data['purpose_type'],
                'description' => filled($data['description'] ?? null) ? trim((string) $data['description']) : null,
                'beneficiary_name' => trim((string) $data['beneficiary_name']),
                'expense_date' => $data['expense_date'],
                'total_amount' => $totalAmount,
                'status' => $targetStatus,
                'is_public' => (bool) ($data['is_public'] ?? true),
                'proof_path' => $proofPath,
                'rejection_note' => $targetStatus === 'pending_approval' ? null : $record->rejection_note,
            ]);
            $record->save();

            $record->items()->delete();
            $record->items()->createMany($itemsPayload);

            if ($targetStatus === 'pending_approval') {
                $record->load('fund');
                $this->notifyKepalaSekolah($record);
            }

            return $record->fresh(['items', 'fund', 'donationRequest']);
        });
    }

    public function submitExisting(Expense $expense): Expense
    {
        return DB::transaction(function () use ($expense): Expense {
            $locked = Expense::query()
                ->whereKey($expense->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($locked->status, ['draft', 'rejected'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya laporan berstatus draft atau ditolak yang dapat diajukan.',
                ]);
            }

            if ($locked->items()->count() < 1) {
                throw ValidationException::withMessages([
                    'items' => 'Laporan pengeluaran wajib memiliki minimal 1 rincian barang.',
                ]);
            }

            if (! filled($locked->proof_path)) {
                throw ValidationException::withMessages([
                    'proof' => 'Foto atau dokumen bukti pengeluaran wajib diunggah sebelum diajukan.',
                ]);
            }

            Fund::query()->whereKey($locked->fund_id)->lockForUpdate()->firstOrFail();
            $balance = $this->fundBalanceService->getAvailableBalance((int) $locked->fund_id);

            if ((int) $locked->total_amount > $balance) {
                throw ValidationException::withMessages([
                    'total_amount' => 'Total pengeluaran (Rp '.number_format((int) $locked->total_amount, 0, ',', '.').') melebihi saldo dana tersedia (Rp '.number_format($balance, 0, ',', '.').').',
                ]);
            }

            $locked->update([
                'status' => 'pending_approval',
                'rejection_note' => null,
            ]);

            $locked->load('fund');
            $this->notifyKepalaSekolah($locked);

            return $locked->fresh(['items', 'fund']);
        });
    }

    public function cancelExpense(Expense $expense): Expense
    {
        return DB::transaction(function () use ($expense): Expense {
            $locked = Expense::query()
                ->whereKey($expense->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($locked->status, ['draft', 'rejected'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya laporan berstatus draft atau ditolak yang dapat dibatalkan.',
                ]);
            }

            $locked->update([
                'status' => 'cancelled',
            ]);

            return $locked->fresh();
        });
    }

    private function notifyKepalaSekolah(Expense $expense): void
    {
        $kepalaSekolahs = User::query()
            ->where('role', 'kepala_sekolah')
            ->where('is_active', true)
            ->get();

        $this->notificationDispatcher->dispatchUnique(
            $kepalaSekolahs,
            new ExpenseSubmittedNotification($expense),
        );
    }
}
