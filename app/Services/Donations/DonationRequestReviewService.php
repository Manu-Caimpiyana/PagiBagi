<?php

namespace App\Services\Donations;

use App\Models\DonationRequest;
use App\Models\User;
use App\Notifications\DonationRequestForwardedNotification;
use App\Services\Notifications\NotificationDispatcherService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DonationRequestReviewService
{
    public function __construct(
        private readonly NotificationDispatcherService $notificationDispatcher,
    ) {}

    /**
     * @return array<string, int>
     */
    public function getStatusCounts(): array
    {
        $counts = DonationRequest::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $pendingGuru = (int) ($counts['pending_guru'] ?? 0);
        $pendingKepsek = (int) ($counts['pending_kepsek'] ?? 0);
        $approved = (int) ($counts['approved'] ?? 0);
        $disbursed = (int) ($counts['disbursed'] ?? 0);
        $rejected = (int) ($counts['rejected'] ?? 0);
        $cancelled = (int) ($counts['cancelled'] ?? 0);

        return [
            'pending_guru' => $pendingGuru,
            'pending_kepsek' => $pendingKepsek,
            'approved' => $approved,
            'disbursed' => $disbursed,
            'rejected' => $rejected,
            'cancelled' => $cancelled,
            'all' => $pendingGuru + $pendingKepsek + $approved + $disbursed + $rejected + $cancelled,
        ];
    }

    /**
     * @param  array{status?: ?string, search?: ?string}  $filters
     * @return Builder<DonationRequest>
     */
    public function getFilteredRequestsQuery(array $filters): Builder
    {
        $status = $filters['status'] ?? 'pending_guru';
        $search = trim((string) ($filters['search'] ?? ''));

        $query = DonationRequest::query()
            ->with(['requester', 'reviewer', 'approver', 'fund'])
            ->select('donation_requests.*');

        if ($status !== 'all') {
            $query->where('donation_requests.status', $status);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('ticket_code', 'like', "%{$search}%")
                    ->orWhere('requester_name', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%");
            });
        }

        return $query;
    }

    /**
     * @param  array{status?: ?string, search?: ?string}  $filters
     */
    public function getFilteredRequests(array $filters): LengthAwarePaginator
    {
        $status = $filters['status'] ?? 'pending_guru';
        $query = $this->getFilteredRequestsQuery($filters);

        if ($status === 'all') {
            $query->orderByRaw("CASE status WHEN 'pending_guru' THEN 1 WHEN 'pending_kepsek' THEN 2 WHEN 'approved' THEN 3 WHEN 'disbursed' THEN 4 WHEN 'rejected' THEN 5 ELSE 6 END");
        }

        return $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();
    }

    public function forwardToKepalaSekolah(
        DonationRequest $donationRequest,
        User $guruPj,
        ?string $reviewNote = null,
    ): DonationRequest {
        return DB::transaction(function () use ($donationRequest, $guruPj, $reviewNote): DonationRequest {
            $locked = DonationRequest::query()
                ->whereKey($donationRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== 'pending_guru') {
                throw ValidationException::withMessages([
                    'status' => 'Pengajuan ini sudah diperiksa atau dibatalkan sebelum diproses.',
                ]);
            }

            $cleanNote = filled($reviewNote) ? trim($reviewNote) : null;

            $locked->update([
                'status' => 'pending_kepsek',
                'reviewed_by' => $guruPj->id,
                'reviewed_at' => now(),
                'review_note' => $cleanNote,
                'rejection_note' => null,
            ]);

            $kepalaSekolahs = User::query()
                ->where('role', 'kepala_sekolah')
                ->where('is_active', true)
                ->get();

            $this->notificationDispatcher->dispatchUnique(
                $kepalaSekolahs,
                new DonationRequestForwardedNotification($locked),
            );

            return $locked->fresh(['reviewer']);
        });
    }

    public function rejectByGuruPj(
        DonationRequest $donationRequest,
        User $guruPj,
        string $rejectionNote,
    ): DonationRequest {
        return DB::transaction(function () use ($donationRequest, $guruPj, $rejectionNote): DonationRequest {
            $locked = DonationRequest::query()
                ->whereKey($donationRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== 'pending_guru') {
                throw ValidationException::withMessages([
                    'status' => 'Pengajuan ini sudah diperiksa atau dibatalkan sebelum diproses.',
                ]);
            }

            $locked->update([
                'status' => 'rejected',
                'reviewed_by' => $guruPj->id,
                'reviewed_at' => now(),
                'rejection_note' => trim($rejectionNote),
            ]);

            return $locked->fresh(['reviewer']);
        });
    }
}
