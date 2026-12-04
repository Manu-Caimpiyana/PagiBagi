<?php

namespace App\Services\Collections;

use App\Models\CollectionSubmission;
use App\Models\Rombel;
use App\Models\User;
use App\Notifications\SubmissionStatusUpdatedNotification;
use App\Services\Gamification\GamificationService;
use App\Services\Notifications\NotificationDispatcherService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VerificationService
{
    public function __construct(
        private readonly NotificationDispatcherService $notificationDispatcher,
    ) {}

    /**
     * @return array<string, int>
     */
    public function getStatusCounts(): array
    {
        $counts = CollectionSubmission::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $submitted = (int) ($counts['submitted'] ?? 0);
        $revisionRequested = (int) ($counts['revision_requested'] ?? 0);
        $verified = (int) ($counts['verified'] ?? 0);
        $draft = (int) ($counts['draft'] ?? 0);

        return [
            'submitted' => $submitted,
            'revision_requested' => $revisionRequested,
            'verified' => $verified,
            'draft' => $draft,
            'all' => $submitted + $revisionRequested + $verified + $draft,
        ];
    }

    /**
     * @param  array{status?: ?string, rombel_id?: ?int, date_from?: ?string, date_to?: ?string}  $filters
     * @return Builder<CollectionSubmission>
     */
    public function getFilteredSubmissionsQuery(array $filters): Builder
    {
        $status = $filters['status'] ?? 'submitted';

        $query = CollectionSubmission::query()
            ->with(['rombel', 'submitter', 'verifier', 'fundTotals.fund'])
            ->select('collection_submissions.*');

        if ($status !== 'all') {
            $query->where('collection_submissions.status', $status);
        }

        if (! empty($filters['rombel_id'])) {
            $query->where('collection_submissions.rombel_id', (int) $filters['rombel_id']);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('collection_submissions.collection_date', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('collection_submissions.collection_date', '<=', $filters['date_to']);
        }

        return $query;
    }

    /**
     * @param  array{status?: ?string, rombel_id?: ?int, date_from?: ?string, date_to?: ?string}  $filters
     */
    public function getFilteredSubmissions(array $filters): LengthAwarePaginator
    {
        $status = $filters['status'] ?? 'submitted';
        $query = $this->getFilteredSubmissionsQuery($filters);

        if ($status === 'all') {
            $query->orderByRaw("CASE status WHEN 'submitted' THEN 1 WHEN 'revision_requested' THEN 2 WHEN 'draft' THEN 3 WHEN 'verified' THEN 4 ELSE 5 END");
        }

        return $query
            ->orderByDesc('collection_date')
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();
    }

    /**
     * @return Collection<int, array{rombel: Rombel, secretary_name: string, submission_status: string, submission: ?CollectionSubmission}>
     */
    public function getUnsubmittedRombelsForDate(string $fridayDate): Collection
    {
        return Rombel::query()
            ->whereHas('users', function ($query): void {
                $query->whereIn('role', ['siswa', 'sekretaris'])
                    ->where('is_active', true);
            })
            ->with([
                'users' => fn ($query) => $query
                    ->where('role', 'sekretaris')
                    ->where('is_active', true)
                    ->select('id', 'name', 'rombel_id'),
                'collectionSubmissions' => fn ($query) => $query
                    ->whereDate('collection_date', $fridayDate)
                    ->select('id', 'rombel_id', 'collection_date', 'status', 'submitted_at'),
            ])
            ->orderBy('academic_year', 'desc')
            ->orderBy('name')
            ->get()
            ->filter(function (Rombel $rombel): bool {
                $submission = $rombel->collectionSubmissions->first();

                return ! $submission || ! in_array($submission->status, ['submitted', 'verified'], true);
            })
            ->map(function (Rombel $rombel): array {
                $submission = $rombel->collectionSubmissions->first();
                $secretary = $rombel->users->first();

                return [
                    'rombel' => $rombel,
                    'secretary_name' => $secretary?->name ?? 'Belum ada sekretaris',
                    'submission_status' => $submission?->status ?? 'not_started',
                    'submission' => $submission,
                ];
            })
            ->values();
    }

    /**
     * @param  array<int|string, int|string>  $verifiedAmountsByFundId
     */
    public function verifySubmission(
        CollectionSubmission $submission,
        User $guruPj,
        array $verifiedAmountsByFundId,
        ?string $note,
    ): CollectionSubmission {
        return DB::transaction(function () use ($submission, $guruPj, $verifiedAmountsByFundId, $note): CollectionSubmission {
            $locked = CollectionSubmission::query()
                ->whereKey($submission->id)
                ->with(['rombel', 'submitter', 'fundTotals'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== 'submitted') {
                throw ValidationException::withMessages([
                    'status' => 'Hanya setoran berstatus menunggu verifikasi yang dapat disahkan.',
                ]);
            }

            foreach ($locked->fundTotals as $fundTotal) {
                $verifiedAmount = (int) ($verifiedAmountsByFundId[$fundTotal->fund_id] ?? 0);
                $fundTotal->update([
                    'verified_amount' => $verifiedAmount,
                ]);
            }

            $now = now();
            $trimmedNote = $note ? trim($note) : null;
            $history = is_array($locked->status_history) ? $locked->status_history : [];
            $history[] = [
                'status' => 'verified',
                'action' => 'verified',
                'actor_id' => $guruPj->id,
                'actor_name' => $guruPj->name,
                'at' => $now->toIso8601String(),
                'note' => $trimmedNote ?: 'Setoran disahkan oleh Guru PJ.',
            ];

            $locked->update([
                'status' => 'verified',
                'verified_by' => $guruPj->id,
                'verified_at' => $now,
                'verification_note' => $trimmedNote,
                'status_history' => $history,
            ]);

            if ($locked->submitter) {
                $locked->loadMissing(['rombel', 'fundTotals']);
                $this->notificationDispatcher->dispatchUnique(
                    [$locked->submitter],
                    new SubmissionStatusUpdatedNotification($locked),
                );
            }

            app(GamificationService::class)->invalidateCache();

            return $locked->fresh(['fundTotals.fund', 'verifier', 'submitter', 'rombel']);
        });
    }

    public function requestRevision(
        CollectionSubmission $submission,
        User $guruPj,
        string $note,
    ): CollectionSubmission {
        return DB::transaction(function () use ($submission, $guruPj, $note): CollectionSubmission {
            $locked = CollectionSubmission::query()
                ->whereKey($submission->id)
                ->with(['rombel', 'submitter'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== 'submitted') {
                throw ValidationException::withMessages([
                    'status' => 'Hanya setoran berstatus menunggu verifikasi yang dapat diminta revisi.',
                ]);
            }

            $now = now();
            $trimmedNote = trim($note);
            $history = is_array($locked->status_history) ? $locked->status_history : [];
            $history[] = [
                'status' => 'revision_requested',
                'action' => 'revision_requested',
                'actor_id' => $guruPj->id,
                'actor_name' => $guruPj->name,
                'at' => $now->toIso8601String(),
                'note' => $trimmedNote,
            ];

            $locked->update([
                'status' => 'revision_requested',
                'verified_by' => $guruPj->id,
                'verified_at' => null,
                'verification_note' => $trimmedNote,
                'status_history' => $history,
            ]);

            if ($locked->submitter) {
                $locked->loadMissing(['rombel']);
                $this->notificationDispatcher->dispatchUnique(
                    [$locked->submitter],
                    new SubmissionStatusUpdatedNotification($locked),
                );
            }

            app(GamificationService::class)->invalidateCache();

            return $locked->fresh(['fundTotals.fund', 'verifier', 'submitter', 'rombel']);
        });
    }
}
