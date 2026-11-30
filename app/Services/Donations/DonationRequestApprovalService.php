<?php

namespace App\Services\Donations;

use App\Models\DonationRequest;
use App\Models\Fund;
use App\Models\User;
use App\Notifications\DonationRequestDecidedNotification;
use App\Services\Funds\FundBalanceService;
use App\Services\Notifications\NotificationDispatcherService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DonationRequestApprovalService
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
        $counts = DonationRequest::query()
            ->selectRaw('status, COUNT(*) as total')
            ->whereIn('status', ['pending_kepsek', 'approved', 'disbursed', 'rejected'])
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $pendingKepsek = (int) ($counts['pending_kepsek'] ?? 0);
        $approved = (int) ($counts['approved'] ?? 0);
        $disbursed = (int) ($counts['disbursed'] ?? 0);
        $rejected = (int) ($counts['rejected'] ?? 0);

        return [
            'pending_kepsek' => $pendingKepsek,
            'approved' => $approved,
            'disbursed' => $disbursed,
            'rejected' => $rejected,
            'all' => $pendingKepsek + $approved + $disbursed + $rejected,
        ];
    }

    /**
     * @param  array{status?: ?string, search?: ?string}  $filters
     */
    public function getFilteredRequests(array $filters): LengthAwarePaginator
    {
        $status = $filters['status'] ?? 'pending_kepsek';
        $search = trim((string) ($filters['search'] ?? ''));

        $query = DonationRequest::query()
            ->with(['requester', 'reviewer', 'approver', 'fund']);

        if ($status === 'all') {
            $query->whereIn('status', ['pending_kepsek', 'approved', 'disbursed', 'rejected'])
                ->orderByRaw("CASE status WHEN 'pending_kepsek' THEN 1 WHEN 'approved' THEN 2 WHEN 'disbursed' THEN 3 ELSE 4 END");
        } else {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('ticket_code', 'like', "%{$search}%")
                    ->orWhere('requester_name', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%");
            });
        }

        return $query
            ->orderByDesc('reviewed_at')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();
    }

    public function approve(
        DonationRequest $donationRequest,
        User $kepalaSekolah,
        int $fundId,
        int $amountApproved,
    ): DonationRequest {
        return DB::transaction(function () use ($donationRequest, $kepalaSekolah, $fundId, $amountApproved): DonationRequest {
            $locked = DonationRequest::query()
                ->whereKey($donationRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== 'pending_kepsek') {
                throw ValidationException::withMessages([
                    'status' => 'Pengajuan bantuan ini sudah diputuskan atau tidak menunggu persetujuan Kepala Sekolah.',
                ]);
            }

            if ($amountApproved < 1 || $amountApproved > (int) $locked->amount_requested) {
                throw ValidationException::withMessages([
                    'amount_approved' => 'Nominal yang disetujui harus antara Rp 1 hingga nominal yang diminta.',
                ]);
            }

            $fund = Fund::query()
                ->whereKey($fundId)
                ->where('status', 'active')
                ->lockForUpdate()
                ->first();

            if ($fund === null) {
                throw ValidationException::withMessages([
                    'fund_id' => 'Dana sumber tidak ditemukan atau sudah tidak aktif.',
                ]);
            }

            $balance = $this->fundBalanceService->getAvailableBalance($fundId);

            if ($amountApproved > $balance) {
                throw ValidationException::withMessages([
                    'amount_approved' => 'Nominal disetujui melebihi saldo dana tersedia saat ini (Rp '.number_format($balance, 0, ',', '.').').',
                ]);
            }

            $locked->update([
                'status' => 'approved',
                'fund_id' => $fundId,
                'amount_approved' => $amountApproved,
                'approved_by' => $kepalaSekolah->id,
                'approved_at' => now(),
                'rejection_note' => null,
            ]);

            $locked->load('fund');

            $guruPjs = User::query()
                ->where('role', 'guru_pj')
                ->where('is_active', true)
                ->get();

            $this->notificationDispatcher->dispatchUnique(
                $guruPjs,
                new DonationRequestDecidedNotification($locked),
            );

            return $locked->fresh(['fund', 'approver', 'reviewer']);
        });
    }

    public function reject(
        DonationRequest $donationRequest,
        User $kepalaSekolah,
        string $rejectionNote,
    ): DonationRequest {
        return DB::transaction(function () use ($donationRequest, $kepalaSekolah, $rejectionNote): DonationRequest {
            $locked = DonationRequest::query()
                ->whereKey($donationRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== 'pending_kepsek') {
                throw ValidationException::withMessages([
                    'status' => 'Pengajuan bantuan ini sudah diputuskan atau tidak menunggu persetujuan Kepala Sekolah.',
                ]);
            }

            $locked->update([
                'status' => 'rejected',
                'approved_by' => $kepalaSekolah->id,
                'approved_at' => now(),
                'rejection_note' => trim($rejectionNote),
            ]);

            $guruPjs = User::query()
                ->where('role', 'guru_pj')
                ->where('is_active', true)
                ->get();

            $this->notificationDispatcher->dispatchUnique(
                $guruPjs,
                new DonationRequestDecidedNotification($locked),
            );

            return $locked->fresh(['approver', 'reviewer']);
        });
    }
}
