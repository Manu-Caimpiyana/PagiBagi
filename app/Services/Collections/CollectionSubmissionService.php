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
                    'physical_amount' => 0,
                    'cash_breakdown' => null,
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
     * @return array{fund_totals: array<string, array{digital_amount: int, physical_amount: int, discrepancy: int}>, grand_digital_total: int}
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

            return $this->buildFundSummaryPayload($submission);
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
                'physical_amount' => 0,
                'cash_breakdown' => null,
            ]
        );

        $fundTotal->update([
            'digital_amount' => $digitalTotal,
        ]);

        return $digitalTotal;
    }

    /**
     * @return array{fund_totals: array<string, array{digital_amount: int, physical_amount: int, discrepancy: int}>, grand_digital_total: int}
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
            $physical = (int) $row->physical_amount;

            $fundTotals[(string) $row->fund_id] = [
                'digital_amount' => $digital,
                'physical_amount' => $physical,
                'discrepancy' => $physical - $digital,
            ];
            $grandDigitalTotal += $digital;
        }

        return [
            'fund_totals' => $fundTotals,
            'grand_digital_total' => $grandDigitalTotal,
        ];
    }

    /**
     * @param  array<int, int|string>  $excludedUserIds
     * @return array<int, int>
     */
    public function resolveQuickFillTargets(
        CollectionSubmission $submission,
        int $fundId,
        int $amount,
        array $excludedUserIds,
        bool $overwrite,
    ): array {
        $students = $this->getActiveStudentsForRombel((int) $submission->rombel_id);
        $existingAmounts = Contribution::query()
            ->where('submission_id', $submission->id)
            ->where('fund_id', $fundId)
            ->pluck('amount', 'user_id')
            ->all();

        $excludedSet = array_flip(array_map('intval', $excludedUserIds));
        $targets = [];

        foreach ($students as $student) {
            $existing = (int) ($existingAmounts[$student->id] ?? 0);

            if (isset($excludedSet[$student->id])) {
                if ($overwrite && $existing > 0) {
                    $targets[$student->id] = 0;
                }

                continue;
            }

            if (! $overwrite && $existing > 0) {
                continue;
            }

            if ($existing !== $amount) {
                $targets[$student->id] = $amount;
            }
        }

        return $targets;
    }

    /**
     * @param  array<int, int>  $requestedAmountsByUserId
     * @return array<int, int>
     */
    public function resolveBulkTargetsWithOverwrite(
        CollectionSubmission $submission,
        int $fundId,
        array $requestedAmountsByUserId,
        bool $overwrite,
    ): array {
        $existingAmounts = Contribution::query()
            ->where('submission_id', $submission->id)
            ->where('fund_id', $fundId)
            ->whereIn('user_id', array_keys($requestedAmountsByUserId))
            ->pluck('amount', 'user_id')
            ->all();

        $targets = [];

        foreach ($requestedAmountsByUserId as $userId => $newAmount) {
            $userId = (int) $userId;
            $newAmount = (int) $newAmount;
            $existing = (int) ($existingAmounts[$userId] ?? 0);

            if (! $overwrite && $existing > 0) {
                continue;
            }

            if ($existing !== $newAmount) {
                $targets[$userId] = $newAmount;
            }
        }

        return $targets;
    }

    /**
     * @return array{
     *     valid: bool,
     *     errors: array<int, string>,
     *     affected_count?: int,
     *     current_fund_total?: int,
     *     new_fund_total?: int,
     *     resolved_items?: array<int, array{user_id: int, nis: ?string, name: string, current_amount: int, new_amount: int, will_apply: bool}>
     * }
     */
    public function previewPaste(
        CollectionSubmission $submission,
        int $fundId,
        string $rawText,
        bool $overwrite,
    ): array {
        $students = $this->getActiveStudentsForRombel((int) $submission->rombel_id);

        $byNis = [];
        $byName = [];
        foreach ($students as $student) {
            $nisKey = mb_strtolower(trim((string) ($student->nis ?? '')));
            if ($nisKey !== '') {
                $byNis[$nisKey] = $student;
            }

            $nameKey = mb_strtolower(trim($student->name));
            $byName[$nameKey][] = $student;
        }

        $lines = preg_split('/\r\n|\n|\r/', $rawText) ?: [];
        $errors = [];
        $parsedRows = [];
        $seenUserIds = [];

        foreach ($lines as $index => $line) {
            $lineNumber = $index + 1;
            if (trim($line) === '') {
                continue;
            }

            $columns = $this->splitPasteColumns($line);
            if ($columns === null || trim($columns[0]) === '' || trim($columns[1]) === '') {
                $errors[] = "Baris {$lineNumber}: Format harus 2 kolom (NIS/Nama dan Nominal).";

                continue;
            }

            $identifier = trim($columns[0]);
            $amount = $this->parseSpreadsheetAmount($columns[1]);

            if ($amount === null) {
                $errors[] = "Baris {$lineNumber}: Nominal '{$columns[1]}' harus berupa bilangan bulat rupiah >= 0.";
            }

            $lookupKey = mb_strtolower($identifier);
            $matchedStudent = null;

            if (isset($byNis[$lookupKey])) {
                $matchedStudent = $byNis[$lookupKey];
            } elseif (isset($byName[$lookupKey])) {
                if (count($byName[$lookupKey]) > 1) {
                    $errors[] = "Baris {$lineNumber}: Nama '{$identifier}' ditemukan lebih dari satu siswa, gunakan NIS.";
                } else {
                    $matchedStudent = $byName[$lookupKey][0];
                }
            } else {
                $errors[] = "Baris {$lineNumber}: NIS atau nama siswa '{$identifier}' tidak dikenal di rombel ini.";
            }

            if ($matchedStudent !== null) {
                if (isset($seenUserIds[$matchedStudent->id])) {
                    $errors[] = "Baris {$lineNumber}: Siswa '{$matchedStudent->name}' duplikat pada baris tempelan.";

                    continue;
                }
                $seenUserIds[$matchedStudent->id] = true;
            }

            if ($matchedStudent !== null && $amount !== null) {
                $parsedRows[] = [
                    'student' => $matchedStudent,
                    'amount' => $amount,
                ];
            }
        }

        if ($errors !== []) {
            return [
                'valid' => false,
                'errors' => $errors,
            ];
        }

        if ($parsedRows === []) {
            return [
                'valid' => false,
                'errors' => ['Tidak ada baris data yang valid pada teks tempelan.'],
            ];
        }

        $existingAmounts = Contribution::query()
            ->where('submission_id', $submission->id)
            ->where('fund_id', $fundId)
            ->pluck('amount', 'user_id')
            ->all();

        $currentFundTotal = (int) array_sum(array_map('intval', $existingAmounts));
        $newFundTotal = $currentFundTotal;
        $affectedCount = 0;
        $resolvedItems = [];

        foreach ($parsedRows as $row) {
            /** @var User $student */
            $student = $row['student'];
            $requestedAmount = (int) $row['amount'];
            $currentAmount = (int) ($existingAmounts[$student->id] ?? 0);

            $willApply = ($overwrite || $currentAmount === 0) && $currentAmount !== $requestedAmount;
            $finalAmount = $willApply ? $requestedAmount : $currentAmount;

            if ($willApply) {
                $affectedCount++;
                $newFundTotal += ($finalAmount - $currentAmount);
            }

            $resolvedItems[] = [
                'user_id' => $student->id,
                'nis' => $student->nis,
                'name' => $student->name,
                'current_amount' => $currentAmount,
                'new_amount' => $requestedAmount,
                'will_apply' => $overwrite || $currentAmount === 0,
            ];
        }

        return [
            'valid' => true,
            'errors' => [],
            'affected_count' => $affectedCount,
            'current_fund_total' => $currentFundTotal,
            'new_fund_total' => $newFundTotal,
            'resolved_items' => $resolvedItems,
        ];
    }

    /**
     * @param  array<int, int>  $targetAmountsByUserId
     * @return array{fund_totals: array<string, array{digital_amount: int, physical_amount: int, discrepancy: int}>, grand_digital_total: int}
     */
    public function applyBulkAmounts(
        CollectionSubmission $submission,
        int $fundId,
        array $targetAmountsByUserId,
        string $actionLabel,
    ): array {
        return DB::transaction(function () use ($submission, $fundId, $targetAmountsByUserId, $actionLabel): array {
            if ($targetAmountsByUserId !== []) {
                $existingAmounts = Contribution::query()
                    ->where('submission_id', $submission->id)
                    ->where('fund_id', $fundId)
                    ->whereIn('user_id', array_keys($targetAmountsByUserId))
                    ->pluck('amount', 'user_id')
                    ->all();

                $undoSnapshot = [];
                foreach ($targetAmountsByUserId as $userId => $newAmount) {
                    $undoSnapshot[(int) $userId] = (int) ($existingAmounts[$userId] ?? 0);
                }

                session()->put("secretary_bulk_undo.{$submission->id}", [
                    'fund_id' => $fundId,
                    'label' => $actionLabel,
                    'previous_amounts' => $undoSnapshot,
                    'created_at' => now()->toIso8601String(),
                ]);

                foreach ($targetAmountsByUserId as $userId => $newAmount) {
                    $amount = (int) $newAmount;
                    if ($amount <= 0) {
                        Contribution::query()
                            ->where('submission_id', $submission->id)
                            ->where('user_id', (int) $userId)
                            ->where('fund_id', $fundId)
                            ->delete();
                    } else {
                        Contribution::updateOrCreate(
                            [
                                'submission_id' => $submission->id,
                                'user_id' => (int) $userId,
                                'fund_id' => $fundId,
                            ],
                            ['amount' => $amount]
                        );
                    }
                }

                $this->recalculateDigitalTotal($submission, $fundId);
            }

            return $this->buildFundSummaryPayload($submission);
        });
    }

    public function undoLastBulkAction(CollectionSubmission $submission): bool
    {
        $snapshot = session()->pull("secretary_bulk_undo.{$submission->id}");
        if (! is_array($snapshot) || empty($snapshot['previous_amounts'])) {
            return false;
        }

        DB::transaction(function () use ($submission, $snapshot): void {
            $fundId = (int) $snapshot['fund_id'];

            foreach ($snapshot['previous_amounts'] as $userId => $previousAmount) {
                if ((int) $previousAmount <= 0) {
                    Contribution::query()
                        ->where('submission_id', $submission->id)
                        ->where('user_id', (int) $userId)
                        ->where('fund_id', $fundId)
                        ->delete();
                } else {
                    Contribution::updateOrCreate(
                        [
                            'submission_id' => $submission->id,
                            'user_id' => (int) $userId,
                            'fund_id' => $fundId,
                        ],
                        ['amount' => (int) $previousAmount]
                    );
                }
            }

            $this->recalculateDigitalTotal($submission, $fundId);
        });

        return true;
    }

    /**
     * @param  array<string|int, mixed>  $rawBreakdown
     * @return array{fund_id: int, digital_amount: int, physical_amount: int, discrepancy: int, cash_breakdown: array<string, int>}
     */
    public function updateCashCounter(CollectionSubmission $submission, int $fundId, array $rawBreakdown): array
    {
        $normalized = [];
        $physicalTotal = 0;

        foreach (self::CASH_DENOMINATIONS as $denomination) {
            $key = (string) $denomination;
            $count = max(0, (int) ($rawBreakdown[$key] ?? 0));
            $normalized[$key] = $count;
            $physicalTotal += $denomination * $count;
        }

        return DB::transaction(function () use ($submission, $fundId, $normalized, $physicalTotal): array {
            $fundTotal = SubmissionFundTotal::query()
                ->where('submission_id', $submission->id)
                ->where('fund_id', $fundId)
                ->lockForUpdate()
                ->first();

            if (! $fundTotal) {
                $fundTotal = SubmissionFundTotal::create([
                    'submission_id' => $submission->id,
                    'fund_id' => $fundId,
                    'digital_amount' => 0,
                    'physical_amount' => $physicalTotal,
                    'cash_breakdown' => $normalized,
                ]);
            } else {
                $fundTotal->update([
                    'physical_amount' => $physicalTotal,
                    'cash_breakdown' => $normalized,
                ]);
            }

            return [
                'fund_id' => $fundId,
                'digital_amount' => (int) $fundTotal->digital_amount,
                'physical_amount' => (int) $fundTotal->physical_amount,
                'discrepancy' => (int) $fundTotal->physical_amount - (int) $fundTotal->digital_amount,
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

            foreach ($activeFundTotals as $fundTotal) {
                if ((int) $fundTotal->physical_amount !== (int) $fundTotal->digital_amount) {
                    $fundName = $fundTotal->fund?->name ?? 'Dana';
                    throw ValidationException::withMessages([
                        'cash_counter' => "Hitungan uang fisik {$fundName} belum cocok dengan catatan digital.",
                    ]);
                }

                if ((int) $fundTotal->digital_amount > 0 && empty($fundTotal->cash_breakdown)) {
                    throw ValidationException::withMessages([
                        'cash_counter' => 'Rincian pecahan Smart Cash Counter wajib diisi untuk dana yang bernominal.',
                    ]);
                }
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

            session()->forget("secretary_bulk_undo.{$locked->id}");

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

    /**
     * @return array{0: string, 1: string}|null
     */
    private function splitPasteColumns(string $line): ?array
    {
        if (str_contains($line, "\t")) {
            $parts = explode("\t", $line);

            return count($parts) === 2 ? [$parts[0], $parts[1]] : null;
        }

        if (substr_count($line, ';') === 1 && ! str_contains($line, ',')) {
            $parts = explode(';', $line);

            return [$parts[0], $parts[1]];
        }

        if (substr_count($line, ',') === 1 && ! str_contains($line, ';')) {
            $parts = explode(',', $line);

            return [$parts[0], $parts[1]];
        }

        return null;
    }

    private function parseSpreadsheetAmount(string $rawAmount): ?int
    {
        $cleaned = trim($rawAmount);
        $cleaned = preg_replace('/^rp\.?\s*/i', '', $cleaned) ?? $cleaned;
        $cleaned = trim($cleaned);

        if ($cleaned === '' || str_contains($cleaned, '-')) {
            return null;
        }

        if (preg_match('/^\d+$/', $cleaned) === 1) {
            $value = (int) $cleaned;

            return $value <= 100000000 ? $value : null;
        }

        if (preg_match('/^\d{1,3}(\.\d{3})+$/', $cleaned) === 1) {
            $value = (int) str_replace('.', '', $cleaned);

            return $value <= 100000000 ? $value : null;
        }

        if (preg_match('/^\d{1,3}(,\d{3})+$/', $cleaned) === 1) {
            $value = (int) str_replace(',', '', $cleaned);

            return $value <= 100000000 ? $value : null;
        }

        return null;
    }
}
