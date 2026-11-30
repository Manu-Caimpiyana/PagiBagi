<?php

namespace App\Services\Funds;

use App\Models\Fund;
use App\Models\User;
use App\Notifications\CampaignDecidedNotification;
use App\Services\Notifications\NotificationDispatcherService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CampaignApprovalService
{
    public function __construct(
        private readonly NotificationDispatcherService $notificationDispatcher,
    ) {}

    /**
     * @return array<string, int>
     */
    public function getStatusCounts(): array
    {
        $counts = Fund::query()
            ->selectRaw('status, COUNT(*) as total')
            ->where('type', 'campaign')
            ->whereIn('status', ['pending_approval', 'active', 'rejected', 'completed'])
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $pending = (int) ($counts['pending_approval'] ?? 0);
        $active = (int) ($counts['active'] ?? 0);
        $rejected = (int) ($counts['rejected'] ?? 0);
        $completed = (int) ($counts['completed'] ?? 0);

        return [
            'pending_approval' => $pending,
            'active' => $active,
            'rejected' => $rejected,
            'completed' => $completed,
            'all' => $pending + $active + $rejected + $completed,
        ];
    }

    /**
     * @param  array{status?: ?string, search?: ?string}  $filters
     */
    public function getFilteredCampaigns(array $filters): LengthAwarePaginator
    {
        $status = $filters['status'] ?? 'pending_approval';
        $search = trim((string) ($filters['search'] ?? ''));

        $query = Fund::query()
            ->with(['creator', 'approver'])
            ->where('type', 'campaign');

        if ($status === 'all') {
            $query->whereIn('status', ['pending_approval', 'active', 'rejected', 'completed'])
                ->orderByRaw("CASE status WHEN 'pending_approval' THEN 1 WHEN 'active' THEN 2 WHEN 'completed' THEN 3 ELSE 4 END");
        } else {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        return $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();
    }

    public function approve(Fund $fund, User $kepalaSekolah): Fund
    {
        return DB::transaction(function () use ($fund, $kepalaSekolah): Fund {
            $locked = Fund::query()
                ->whereKey($fund->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->type !== 'campaign' || $locked->status !== 'pending_approval') {
                throw ValidationException::withMessages([
                    'status' => 'Hanya pengajuan campaign berstatus menunggu persetujuan yang dapat diaktifkan.',
                ]);
            }

            $locked->update([
                'status' => 'active',
                'approved_by' => $kepalaSekolah->id,
                'approved_at' => now(),
                'rejection_note' => null,
            ]);

            $locked->load('creator');
            if ($locked->creator !== null) {
                $this->notificationDispatcher->dispatchUnique(
                    [$locked->creator],
                    new CampaignDecidedNotification($locked),
                );
            }

            return $locked->fresh(['creator', 'approver']);
        });
    }

    public function reject(Fund $fund, User $kepalaSekolah, string $rejectionNote): Fund
    {
        return DB::transaction(function () use ($fund, $kepalaSekolah, $rejectionNote): Fund {
            $locked = Fund::query()
                ->whereKey($fund->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->type !== 'campaign' || $locked->status !== 'pending_approval') {
                throw ValidationException::withMessages([
                    'status' => 'Hanya pengajuan campaign berstatus menunggu persetujuan yang dapat ditolak.',
                ]);
            }

            $locked->update([
                'status' => 'rejected',
                'approved_by' => $kepalaSekolah->id,
                'approved_at' => null,
                'rejection_note' => trim($rejectionNote),
            ]);

            $locked->load('creator');
            if ($locked->creator !== null) {
                $this->notificationDispatcher->dispatchUnique(
                    [$locked->creator],
                    new CampaignDecidedNotification($locked),
                );
            }

            return $locked->fresh(['creator', 'approver']);
        });
    }
}
