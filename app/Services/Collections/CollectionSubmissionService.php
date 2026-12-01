<?php

namespace App\Services\Collections;

use App\Models\CollectionSubmission;
use App\Models\Contribution;
use App\Models\Fund;
use App\Models\SubmissionFundTotal;
use App\Models\User;
use App\Notifications\SubmissionSubmittedNotification;
use App\Services\Notifications\NotificationDispatcherService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CollectionSubmissionService
{
    public const CASH_DENOMINATIONS = [100000, 50000, 20000, 10000, 5000, 2000, 1000, 500];

    public function __construct(
        private readonly NotificationDispatcherService $notificationDispatcher,
    ) {}

    public function openTodayDraftForSecretary(User $secretary): CollectionSubmission
    {
        $today = Carbon::today()->toDateString();

        return DB::transaction(function () use ($secretary, $today): CollectionSubmission {
            $submission = CollectionSubmission::query()
                ->where('rombel_id', $secretary->rombel_id)
                ->whereDate('collection_date', $today)
                ->lockForUpdate()
                ->first();

            if (! $submission) {
                $submission = CollectionSubmission::create([
                    'rombel_id' => $secretary->rombel_id,
                    'collection_date' => $today,
                    'submitted_by' => $secretary->id,
                    'status' => 'draft',
                    'physical_form_handed_over' => false,
                    'physical_amount' => 0,
                    'cash_breakdown' => null,
                ]);
            }

            if ($submission->status === 'draft') {
                $this->syncActiveFundsForDraft($submission);
            }

            return $submission;
        });
    }

    public function syncActiveFundsForDraft(CollectionSubmission $submission): void
    {
        if ($submission->status !== 'draft') {
            return;
        }

        $activeFundIds = Fund::query()
            ->where('status', 'active')
            ->orderBy('id')
            ->pluck('id');

        foreach ($activeFundIds as $fundId) {
            SubmissionFundTotal::firstOrCreate(
                [
                    'submission_id' => $submission->id,
                    'fund_id' => $fundId,
                ],
                [
                    'digital_amount' => 0,
                ]
            );
        }
    }

    /**
     * @return Collection<int, User>
     */
    public function getActiveStudentsForRombel(int $rombelId): Collection
    {
        return User::query()
            ->where('rombel_id', $rombelId)
            ->whereIn('role', ['siswa', 'sekretaris'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    /**
     * @return array<int, array<int, int>>
     */
    public function getContributionsMap(CollectionSubmission $submission): array
    {
        $contributions = Contribution::query()
            ->where('submission_id', $submission->id)
            ->get(['user_id', 'fund_id', 'amount']);

        $map = [];
        foreach ($contributions as $item) {
            $map[$item->user_id][$item->fund_id] = (int) $item->amount;
        }

        return $map;
    }

    /**
     * @param  array<int, array{user_id: int|string, fund_id: int|string, amount?: int|string|null}>  $items
     * @return array{fund_totals: array<string, array{digital_amount: int}>, grand_digital_total: int, physical_amount: int, discrepancy: int}
     */
    public function upsertContributions(CollectionSubmission $submission, array $items): array
    {
        return DB::transaction(function () use ($submission, $items): array {
            $affectedFundIds = [];

            foreach ($items as $item) {
                $userId = (int) $item['user_id'];
                $fundId = (int) $item['fund_id'];
                $amount = (int) ($item['amount'] ?? 0);

                if ($amount <= 0) {
                    Contribution::query()
                        ->where('submission_id', $submission->id)
                        ->where('user_id', $userId)
                        ->where('fund_id', $fundId)
                        ->delete();
                } else {
                    Contribution::updateOrCreate(
                        [
                            'submission_id' => $submission->id,
                            'user_id' => $userId,
                            'fund_id' => $fundId,
                        ],
                        [
                            'amount' => $amount,
                        ]
                    );
                }

                $affectedFundIds[$fundId] = true;
            }

            foreach (array_keys($affectedFundIds) as $fundId) {
                $this->recalculateDigitalTotal($submission, (int) $fundId);
            }

            return $this->buildFundSummaryPayload($submission->fresh());
        });
    }

    public function recalculateDigitalTotal(CollectionSubmission $submission, int $fundId): int
    {
        $digitalTotal = (int) Contribution::query()
            ->where('submission_id', $submission->id)
            ->where('fund_id', $fundId)
            ->sum('amount');

        $fundTotal = SubmissionFundTotal::firstOrCreate(
            [
                'submission_id' => $submission->id,
                'fund_id' => $fundId,
            ],
            [
                'digital_amount' => 0,
            ]
        );

        $fundTotal->update([
            'digital_amount' => $digitalTotal,
        ]);

        return $digitalTotal;
    }

    /**
     * @return array{fund_totals: array<string, array{digital_amount: int}>, grand_digital_total: int, physical_amount: int, discrepancy: int}
     */
    public function buildFundSummaryPayload(CollectionSubmission $submission): array
    {
        $rows = SubmissionFundTotal::query()
            ->with('fund')
            ->where('submission_id', $submission->id)
            ->orderBy('fund_id')
            ->get();

        $fundTotals = [];
        $grandDigitalTotal = 0;

        foreach ($rows as $row) {
            if ($submission->status === 'draft' && $row->fund?->status !== 'active') {
                continue;
            }

            $digital = (int) $row->digital_amount;

            $fundTotals[(string) $row->fund_id] = [
                'digital_amount' => $digital,
            ];
            $grandDigitalTotal += $digital;
        }

        $physicalAmount = (int) $submission->physical_amount;

        return [
            'fund_totals' => $fundTotals,
            'grand_digital_total' => $grandDigitalTotal,
            'physical_amount' => $physicalAmount,
            'discrepancy' => $physicalAmount - $grandDigitalTotal,
        ];
    }

    /**
     * @param  array<string|int, mixed>  $rawBreakdown
     * @return array{digital_amount: int, physical_amount: int, discrepancy: int, cash_breakdown: array<string, int>}
     */
    public function updateCashCounter(CollectionSubmission $submission, array $rawBreakdown): array
    {
        $normalized = [];
        $physicalTotal = 0;

        foreach (self::CASH_DENOMINATIONS as $denomination) {
            $key = (string) $denomination;
            $count = max(0, (int) ($rawBreakdown[$key] ?? 0));
            $normalized[$key] = $count;
            $physicalTotal += $denomination * $count;
        }

        return DB::transaction(function () use ($submission, $normalized, $physicalTotal): array {
            $locked = CollectionSubmission::query()
                ->with(['fundTotals.fund'])
                ->whereKey($submission->id)
                ->lockForUpdate()
                ->firstOrFail();

            $locked->update([
                'physical_amount' => $physicalTotal,
                'cash_breakdown' => $normalized,
            ]);

            $digitalTotal = (int) $locked->fundTotals
                ->filter(fn (SubmissionFundTotal $row): bool => $locked->status !== 'draft' || $row->fund?->status === 'active')
                ->sum('digital_amount');

            return [
                'digital_amount' => $digitalTotal,
                'physical_amount' => $physicalTotal,
                'discrepancy' => $physicalTotal - $digitalTotal,
                'cash_breakdown' => $normalized,
            ];
        });
    }

    public function submitToGuruPj(
        CollectionSubmission $submission,
        User $sekretaris,
        bool $physicalFormHandedOver = false,
    ): CollectionSubmission {
        return DB::transaction(function () use ($submission, $sekretaris, $physicalFormHandedOver): CollectionSubmission {
            $locked = CollectionSubmission::query()
                ->with(['rombel', 'fundTotals.fund'])
                ->whereKey($submission->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== 'draft') {
                throw ValidationException::withMessages([
                    'status' => 'Hanya setoran berstatus draft yang dapat dikirim ke Guru PJ.',
                ]);
            }

            $activeFundTotals = $locked->fundTotals->filter(
                fn (SubmissionFundTotal $fundTotal): bool => $fundTotal->fund?->status === 'active'
            );

            $totalDigital = (int) $activeFundTotals->sum('digital_amount');
            if ($totalDigital <= 0) {
                throw ValidationException::withMessages([
                    'submission' => 'Setoran kosong (total Rp 0) tidak dapat dikirim ke Guru PJ.',
                ]);
            }

            if ((int) $locked->physical_amount !== $totalDigital) {
                throw ValidationException::withMessages([
                    'cash_counter' => 'Hitungan uang fisik rombel belum cocok dengan total catatan digital.',
                ]);
            }

            if (empty($locked->cash_breakdown)) {
                throw ValidationException::withMessages([
                    'cash_counter' => 'Rincian pecahan Smart Cash Counter wajib diisi sebelum mengirim setoran.',
                ]);
            }

            $now = now();
            $history = is_array($locked->status_history) ? $locked->status_history : [];
            $actionLabel = count($history) > 0 ? 'resubmitted' : 'submitted';
            $history[] = [
                'status' => 'submitted',
                'action' => $actionLabel,
                'actor_id' => $sekretaris->id,
                'actor_name' => $sekretaris->name,
                'at' => $now->toIso8601String(),
                'physical_form_handed_over' => $physicalFormHandedOver,
                'note' => $physicalFormHandedOver ? 'Map fisik diserahkan bersamaan' : 'Menunggu penyerahan map fisik',
            ];

            $locked->update([
                'status' => 'submitted',
                'submitted_by' => $sekretaris->id,
                'submitted_at' => $now,
                'physical_form_handed_over' => $physicalFormHandedOver,
                'status_history' => $history,
            ]);

            $guruPjs = User::query()
                ->where('role', 'guru_pj')
                ->where('is_active', true)
                ->get();

            $locked->loadMissing(['rombel', 'fundTotals']);

            $this->notificationDispatcher->dispatchUnique(
                $guruPjs,
                new SubmissionSubmittedNotification($locked, $actionLabel === 'resubmitted'),
            );

            return $locked->fresh(['rombel', 'submitter', 'verifier', 'fundTotals.fund']);
        });
    }

    public function markPhysicalHandover(
        CollectionSubmission $submission,
        bool $handedOver,
    ): CollectionSubmission {
        return DB::transaction(function () use ($submission, $handedOver): CollectionSubmission {
            $locked = CollectionSubmission::query()
                ->whereKey($submission->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($locked->status, ['draft', 'submitted'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Status serah terima map fisik tidak dapat diubah setelah setoran diverifikasi atau diminta revisi.',
                ]);
            }

            $locked->update([
                'physical_form_handed_over' => $handedOver,
            ]);

            return $locked->fresh();
        });
    }

    public function reopenForRevision(CollectionSubmission $submission, User $sekretaris): CollectionSubmission
    {
        return DB::transaction(function () use ($submission, $sekretaris): CollectionSubmission {
            $locked = CollectionSubmission::query()
                ->whereKey($submission->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== 'revision_requested') {
                throw ValidationException::withMessages([
                    'status' => 'Hanya setoran berstatus diminta revisi yang dapat dibuka kembali.',
                ]);
            }

            $history = is_array($locked->status_history) ? $locked->status_history : [];
            $history[] = [
                'status' => 'draft',
                'action' => 'revision_started',
                'actor_id' => $sekretaris->id,
                'actor_name' => $sekretaris->name,
                'at' => now()->toIso8601String(),
                'note' => 'Membuka kembali setoran untuk diperbaiki.',
            ];

            $locked->update([
                'status' => 'draft',
                'status_history' => $history,
            ]);

            return $locked->fresh();
        });
    }
}
