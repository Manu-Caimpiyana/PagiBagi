<?php

namespace App\Services\Gamification;

use App\Models\CollectionSubmission;
use App\Models\Contribution;
use App\Models\Rayon;
use App\Models\Rombel;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class GamificationService
{
    public const CACHE_KEY = 'pagibagi.gamification.leaderboards.v2';

    public function invalidateCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @return array{
     *     verified_fridays_count: int,
     *     current_streak: int,
     *     best_streak: int,
     *     base_points: int,
     *     bonus_points: int,
     *     total_points: int,
     *     stamp_slots: array<int, array{slot: int, filled: bool, date_label: ?string}>,
     *     badges: array{infak_pertama: bool, konsisten_4_minggu: bool}
     * }
     */
    public function calculateStudentPointsAndStreaks(int $userId, ?int $rombelId): array
    {
        $participatedDates = Contribution::query()
            ->join('collection_submissions', 'collection_submissions.id', '=', 'contributions.submission_id')
            ->where('contributions.user_id', $userId)
            ->where('collection_submissions.status', 'verified')
            ->where('contributions.amount', '>', 0)
            ->distinct()
            ->orderBy('collection_submissions.collection_date')
            ->pluck('collection_submissions.collection_date')
            ->map(fn ($date): string => Carbon::parse((string) $date)->toDateString())
            ->values()
            ->all();

        $rombelDates = $rombelId
            ? CollectionSubmission::query()
                ->where('rombel_id', $rombelId)
                ->where('status', 'verified')
                ->orderBy('collection_date')
                ->pluck('collection_date')
                ->map(fn ($date): string => Carbon::parse((string) $date)->toDateString())
                ->values()
                ->all()
            : $participatedDates;

        $stats = $this->computePointsFromDates($participatedDates, $rombelDates);

        $recentDates = array_slice($participatedDates, -8);
        $stampSlots = [];
        for ($i = 0; $i < 8; $i++) {
            $date = $recentDates[$i] ?? null;
            $stampSlots[] = [
                'slot' => $i + 1,
                'filled' => $date !== null,
                'date_label' => $date !== null ? Carbon::parse($date)->translatedFormat('d M') : null,
            ];
        }

        return array_merge($stats, [
            'stamp_slots' => $stampSlots,
            'badges' => [
                'infak_pertama' => count($participatedDates) >= 1,
                'konsisten_4_minggu' => $stats['best_streak'] >= 4,
            ],
        ]);
    }

    /**
     * @return array{
     *     rombels: array<int, array<string, mixed>>,
     *     rayons: array<int, array<string, mixed>>,
     *     students: array<int, array<string, mixed>>,
     *     kompak_rombel_ids: array<int, int>,
     *     teraktif_rayon_id: ?int
     * }
     */
    public function getLeaderboards(): array
    {
        return Cache::remember(self::CACHE_KEY, now()->addMinutes(5), function (): array {
            return $this->buildLeaderboards();
        });
    }

    /**
     * @return array{
     *     rombels: array<int, array<string, mixed>>,
     *     rayons: array<int, array<string, mixed>>,
     *     students: array<int, array<string, mixed>>,
     *     kompak_rombel_ids: array<int, int>,
     *     teraktif_rayon_id: ?int
     * }
     */
    private function buildLeaderboards(): array
    {
        $activeMembers = User::query()
            ->whereIn('role', ['siswa', 'sekretaris'])
            ->where('is_active', true)
            ->get(['id', 'name', 'rombel_id', 'rayon_id', 'show_on_leaderboard']);

        $rombels = Rombel::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'academic_year'])
            ->keyBy('id');

        $rayons = Rayon::query()
            ->orderBy('name')
            ->get(['id', 'name', 'code']);

        $verifiedSubmissions = CollectionSubmission::query()
            ->where('status', 'verified')
            ->orderBy('collection_date')
            ->get(['id', 'rombel_id', 'collection_date']);

        $rombelDatesMap = [];
        $rombelSubmissionIds = [];
        foreach ($verifiedSubmissions as $sub) {
            $dateStr = Carbon::parse((string) $sub->collection_date)->toDateString();
            $rombelDatesMap[$sub->rombel_id][$dateStr] = true;
            $rombelSubmissionIds[$sub->rombel_id][] = $sub->id;
        }

        $positiveContributions = Contribution::query()
            ->join('collection_submissions', 'collection_submissions.id', '=', 'contributions.submission_id')
            ->where('collection_submissions.status', 'verified')
            ->where('contributions.amount', '>', 0)
            ->get(['contributions.user_id', 'contributions.submission_id', 'collection_submissions.collection_date']);

        $userDatesMap = [];
        $submissionParticipants = [];
        foreach ($positiveContributions as $row) {
            $dateStr = Carbon::parse((string) $row->collection_date)->toDateString();
            $userDatesMap[$row->user_id][$dateStr] = true;
            $submissionParticipants[$row->submission_id][$row->user_id] = true;
        }

        $memberStats = [];
        foreach ($activeMembers as $member) {
            $participatedDates = array_keys($userDatesMap[$member->id] ?? []);
            sort($participatedDates);

            $rombelDates = $member->rombel_id && isset($rombelDatesMap[$member->rombel_id])
                ? array_keys($rombelDatesMap[$member->rombel_id])
                : $participatedDates;
            sort($rombelDates);

            $stats = $this->computePointsFromDates($participatedDates, $rombelDates);

            $memberStats[$member->id] = [
                'user_id' => $member->id,
                'name' => $member->name,
                'rombel_id' => $member->rombel_id,
                'rombel_name' => $rombels[$member->rombel_id]->name ?? '-',
                'rayon_id' => $member->rayon_id,
                'show_on_leaderboard' => (bool) $member->show_on_leaderboard,
                'verified_fridays_count' => $stats['verified_fridays_count'],
                'current_streak' => $stats['current_streak'],
                'best_streak' => $stats['best_streak'],
                'total_points' => $stats['total_points'],
                'badges' => [
                    'infak_pertama' => $stats['verified_fridays_count'] >= 1,
                    'konsisten_4_minggu' => $stats['best_streak'] >= 4,
                ],
            ];
        }

        // Peringkat Rombel (akumulasi poin per Jumat dari persentase anggota aktif yang berinfak: 100% = +100 pts)
        $rombelRows = [];
        $kompakRombelIds = [];
        foreach ($rombels as $rombel) {
            $members = array_values(array_filter(
                $memberStats,
                fn (array $m): bool => $m['rombel_id'] === $rombel->id,
            ));

            $memberCount = count($members);
            $subIds = $rombelSubmissionIds[$rombel->id] ?? [];
            $verifiedCount = count($subIds);
            $sumPct = 0.0;
            $isKompak = false;

            if ($memberCount > 0 && $verifiedCount > 0) {
                foreach ($subIds as $subId) {
                    $participantsInSub = $submissionParticipants[$subId] ?? [];
                    $participatedCount = 0;
                    foreach ($members as $member) {
                        if (isset($participantsInSub[$member['user_id']])) {
                            $participatedCount++;
                        }
                    }

                    $fridayPct = ($participatedCount / $memberCount) * 100;
                    $sumPct += $fridayPct;

                    if ($participatedCount === $memberCount) {
                        $isKompak = true;
                    }
                }
            }

            $totalPoints = round($sumPct, 1);
            $consistencyPct = ($memberCount > 0 && $verifiedCount > 0)
                ? min(100, (int) round($sumPct / $verifiedCount))
                : 0;

            if ($isKompak) {
                $kompakRombelIds[] = $rombel->id;
            }

            $rombelRows[] = [
                'id' => $rombel->id,
                'name' => $rombel->name,
                'member_count' => $memberCount,
                'verified_weeks' => $verifiedCount,
                'total_points' => $totalPoints,
                'consistency_pct' => $consistencyPct,
                'satu_kelas_kompak' => $isKompak,
            ];
        }

        usort($rombelRows, function (array $a, array $b): int {
            return [$b['total_points'], $b['consistency_pct'], $a['name']]
                <=> [$a['total_points'], $a['consistency_pct'], $b['name']];
        });

        // Peringkat Rayon (akumulasi poin per tanggal Jumat yang ada setoran terverifikasi dari rombel anggota rayon)
        $rayonRows = [];
        foreach ($rayons as $rayon) {
            $members = array_values(array_filter(
                $memberStats,
                fn (array $m): bool => $m['rayon_id'] === $rayon->id,
            ));

            $memberCount = count($members);
            $rayonDatesSet = [];
            foreach ($members as $m) {
                if ($m['rombel_id'] && isset($rombelDatesMap[$m['rombel_id']])) {
                    foreach (array_keys($rombelDatesMap[$m['rombel_id']]) as $dateStr) {
                        $rayonDatesSet[$dateStr] = true;
                    }
                }
            }
            $rayonDates = array_keys($rayonDatesSet);
            sort($rayonDates);

            $sumPct = 0.0;
            $hasVerified = false;

            if ($memberCount > 0 && ! empty($rayonDates)) {
                foreach ($rayonDates as $dateStr) {
                    $participatedCount = 0;
                    foreach ($members as $m) {
                        if (isset($userDatesMap[$m['user_id']][$dateStr])) {
                            $participatedCount++;
                        }
                    }

                    if ($participatedCount > 0) {
                        $hasVerified = true;
                    }

                    $sumPct += ($participatedCount / $memberCount) * 100;
                }
            }

            $totalPoints = round($sumPct, 1);
            $consistencyPct = ($memberCount > 0 && ! empty($rayonDates))
                ? min(100, (int) round($sumPct / count($rayonDates)))
                : 0;

            $rayonRows[] = [
                'id' => $rayon->id,
                'name' => $rayon->name,
                'member_count' => $memberCount,
                'verified_weeks' => count($rayonDates),
                'total_points' => $totalPoints,
                'consistency_pct' => $consistencyPct,
                'has_verified' => $hasVerified,
                'rayon_teraktif' => false,
            ];
        }

        usort($rayonRows, function (array $a, array $b): int {
            return [$b['total_points'], $b['consistency_pct'], $a['name']]
                <=> [$a['total_points'], $a['consistency_pct'], $b['name']];
        });

        $teraktifRayonId = null;
        if (! empty($rayonRows) && $rayonRows[0]['has_verified'] && $rayonRows[0]['total_points'] > 0) {
            $rayonRows[0]['rayon_teraktif'] = true;
            $teraktifRayonId = $rayonRows[0]['id'];
        }

        return [
            'rombels' => $rombelRows,
            'rayons' => $rayonRows,
            'students' => [],
            'kompak_rombel_ids' => $kompakRombelIds,
            'teraktif_rayon_id' => $teraktifRayonId,
        ];
    }

    /**
     * @param  array<int, string>  $participatedDates
     * @param  array<int, string>  $rombelDates
     * @return array{
     *     verified_fridays_count: int,
     *     current_streak: int,
     *     best_streak: int,
     *     base_points: int,
     *     bonus_points: int,
     *     total_points: int
     * }
     */
    private function computePointsFromDates(array $participatedDates, array $rombelDates): array
    {
        $participatedSet = array_flip($participatedDates);
        $currentStreak = 0;
        $bestStreak = 0;
        $bonusPoints = 0;

        foreach ($rombelDates as $date) {
            if (isset($participatedSet[$date])) {
                $currentStreak++;
                $bestStreak = max($bestStreak, $currentStreak);

                if ($currentStreak % 4 === 0) {
                    $bonusPoints += 5;
                }
            } else {
                $currentStreak = 0;
            }
        }

        $basePoints = count($participatedDates) * 10;

        return [
            'verified_fridays_count' => count($participatedDates),
            'current_streak' => $currentStreak,
            'best_streak' => $bestStreak,
            'base_points' => $basePoints,
            'bonus_points' => $bonusPoints,
            'total_points' => $basePoints + $bonusPoints,
        ];
    }
}
