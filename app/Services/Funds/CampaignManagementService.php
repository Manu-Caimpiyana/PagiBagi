<?php

namespace App\Services\Funds;

use App\Models\Fund;
use App\Models\User;
use App\Notifications\CampaignSubmittedNotification;
use App\Services\Notifications\NotificationDispatcherService;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CampaignManagementService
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
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $draft = (int) ($counts['draft'] ?? 0);
        $pending = (int) ($counts['pending_approval'] ?? 0);
        $active = (int) ($counts['active'] ?? 0);
        $rejected = (int) ($counts['rejected'] ?? 0);
        $completed = (int) ($counts['completed'] ?? 0);
        $cancelled = (int) ($counts['cancelled'] ?? 0);

        return [
            'draft' => $draft,
            'pending_approval' => $pending,
            'active' => $active,
            'rejected' => $rejected,
            'completed' => $completed,
            'cancelled' => $cancelled,
            'all' => $draft + $pending + $active + $rejected + $completed + $cancelled,
        ];
    }

    /**
     * @param  array{status?: ?string, search?: ?string}  $filters
     */
    public function getFilteredCampaigns(array $filters): LengthAwarePaginator
    {
        $status = $filters['status'] ?? 'all';
        $search = trim((string) ($filters['search'] ?? ''));

        $query = Fund::query()
            ->with(['creator', 'approver'])
            ->where('type', 'campaign');

        if ($status !== '' && $status !== 'all') {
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
            ->paginate(12)
            ->withQueryString();
    }

    public function generateUniqueCode(int $year): string
    {
        $prefix = "CMP-{$year}-";

        $existingCodes = Fund::query()
            ->where('code', 'like', $prefix.'%')
            ->lockForUpdate()
            ->pluck('code');

        $maxSequence = 0;
        foreach ($existingCodes as $code) {
            $suffix = (int) str_replace($prefix, '', (string) $code);
            if ($suffix > $maxSequence) {
                $maxSequence = $suffix;
            }
        }

        $nextSequence = $maxSequence + 1;

        return $prefix.str_pad((string) $nextSequence, 2, '0', STR_PAD_LEFT);
    }

    public function generateUniqueSlug(string $name, ?int $ignoreFundId = null): string
    {
        $base = Str::slug($name) ?: 'campaign';
        $slug = $base;
        $suffix = 2;

        while (
            Fund::query()
                ->where('slug', $slug)
                ->when($ignoreFundId, fn ($q) => $q->where('id', '!=', $ignoreFundId))
                ->exists()
        ) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createCampaign(
        User $guruPj,
        array $data,
        ?UploadedFile $coverFile,
        string $action = 'draft',
    ): Fund {
        return DB::transaction(function () use ($guruPj, $data, $coverFile, $action): Fund {
            $code = $this->generateUniqueCode((int) now()->format('Y'));
            $slug = $this->generateUniqueSlug((string) $data['name']);
            $coverPath = $coverFile?->store('campaigns', 'public');
            $targetStatus = $action === 'submit' ? 'pending_approval' : 'draft';

            $fund = Fund::create([
                'code' => $code,
                'name' => trim((string) $data['name']),
                'type' => 'campaign',
                'slug' => $slug,
                'description' => trim((string) $data['description']),
                'target_amount' => (int) $data['target_amount'],
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'status' => $targetStatus,
                'cover_path' => $coverPath,
                'created_by' => $guruPj->id,
            ]);

            if ($targetStatus === 'pending_approval') {
                $this->notifyKepalaSekolah($fund);
            }

            return $fund->fresh(['creator', 'approver']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateCampaign(
        Fund $fund,
        User $guruPj,
        array $data,
        ?UploadedFile $coverFile,
        string $action = 'draft',
    ): Fund {
        return DB::transaction(function () use ($fund, $guruPj, $data, $coverFile, $action): Fund {
            $locked = Fund::query()
                ->whereKey($fund->id)
                ->where('type', 'campaign')
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === 'active') {
                $coverPath = $this->replaceCoverIfUploaded($locked->cover_path, $coverFile);

                $locked->update([
                    'description' => trim((string) $data['description']),
                    'cover_path' => $coverPath,
                ]);

                return $locked->fresh(['creator', 'approver']);
            }

            if (! in_array($locked->status, ['draft', 'rejected'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Campaign pada status ini tidak dapat diubah.',
                ]);
            }

            $coverPath = $this->replaceCoverIfUploaded($locked->cover_path, $coverFile);
            $newName = trim((string) $data['name']);
            $slug = $newName !== $locked->name
                ? $this->generateUniqueSlug($newName, $locked->id)
                : $locked->slug;

            $targetStatus = $action === 'submit' ? 'pending_approval' : 'draft';

            $locked->update([
                'name' => $newName,
                'slug' => $slug,
                'description' => trim((string) $data['description']),
                'target_amount' => (int) $data['target_amount'],
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'cover_path' => $coverPath,
                'status' => $targetStatus,
                'rejection_note' => $targetStatus === 'pending_approval' ? null : $locked->rejection_note,
                'created_by' => $locked->created_by ?? $guruPj->id,
            ]);

            if ($targetStatus === 'pending_approval') {
                $this->notifyKepalaSekolah($locked);
            }

            return $locked->fresh(['creator', 'approver']);
        });
    }

    public function submitForApproval(Fund $fund, User $guruPj): Fund
    {
        return DB::transaction(function () use ($fund, $guruPj): Fund {
            $locked = Fund::query()
                ->whereKey($fund->id)
                ->where('type', 'campaign')
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($locked->status, ['draft', 'rejected'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya campaign berstatus draft atau ditolak yang dapat diajukan.',
                ]);
            }

            $locked->update([
                'status' => 'pending_approval',
                'rejection_note' => null,
                'created_by' => $locked->created_by ?? $guruPj->id,
            ]);

            $this->notifyKepalaSekolah($locked);

            return $locked->fresh(['creator', 'approver']);
        });
    }

    public function closeCampaign(Fund $fund): Fund
    {
        return DB::transaction(function () use ($fund): Fund {
            $locked = Fund::query()
                ->whereKey($fund->id)
                ->where('type', 'campaign')
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== 'active') {
                throw ValidationException::withMessages([
                    'status' => 'Hanya campaign berstatus aktif yang dapat ditutup.',
                ]);
            }

            $locked->update([
                'status' => 'completed',
            ]);

            return $locked->fresh(['creator', 'approver']);
        });
    }

    public function cancelCampaign(Fund $fund): Fund
    {
        return DB::transaction(function () use ($fund): Fund {
            $locked = Fund::query()
                ->whereKey($fund->id)
                ->where('type', 'campaign')
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($locked->status, ['draft', 'pending_approval', 'rejected'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Campaign yang sudah aktif atau selesai tidak dapat dibatalkan.',
                ]);
            }

            $locked->update([
                'status' => 'cancelled',
            ]);

            return $locked->fresh(['creator', 'approver']);
        });
    }

    private function replaceCoverIfUploaded(?string $existingCoverPath, ?UploadedFile $coverFile): ?string
    {
        if ($coverFile === null) {
            return $existingCoverPath;
        }

        $newPath = $coverFile->store('campaigns', 'public');
        if ($existingCoverPath && Storage::disk('public')->exists($existingCoverPath)) {
            Storage::disk('public')->delete($existingCoverPath);
        }

        return $newPath;
    }

    private function notifyKepalaSekolah(Fund $fund): void
    {
        $kepalaSekolahs = User::query()
            ->where('role', 'kepala_sekolah')
            ->where('is_active', true)
            ->get();

        $this->notificationDispatcher->dispatchUnique(
            $kepalaSekolahs,
            new CampaignSubmittedNotification($fund),
        );
    }
}
