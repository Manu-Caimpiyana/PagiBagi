<?php

namespace App\Http\Controllers;

use App\Services\Gamification\GamificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class GamificationController extends Controller
{
    public function __construct(
        private readonly GamificationService $gamificationService,
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        $user = $request->user();
        $leaderboards = $this->gamificationService->getLeaderboards();

        if ($request->ajax()) {
            $table = $request->query('table', 'rombel') === 'rayon' ? 'rayon' : 'rombel';
            $isRombel = $table === 'rombel';
            $rows = $isRombel ? ($leaderboards['rombels'] ?? []) : ($leaderboards['rayons'] ?? []);
            $ownId = $isRombel ? $user->rombel_id : $user->rayon_id;
            $ownTag = $isRombel ? 'Rombel Saya' : 'Rayon Saya';
            $badgeKey = $isRombel ? 'is_kompak' : 'is_teraktif';
            $badgeText = $isRombel ? 'Satu Kelas Kompak' : 'Rayon Teraktif';

            $formatted = collect(array_values($rows))->map(function (array $row, int $index) use ($table, $ownId, $ownTag, $badgeKey, $badgeText): array {
                $rankNum = $index + 1;
                $rankText = str_pad((string) $rankNum, 2, '0', STR_PAD_LEFT);
                $isOwn = $ownId !== null && (int) $row['id'] === (int) $ownId;
                $hasAward = (bool) ($row[$badgeKey] ?? false);
                $pct = (int) $row['consistency_pct'];

                $rankBadgeClass = match ($index) {
                    0 => 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330]',
                    1 => 'border-[#B9D4F1] bg-[#E7F1FC] text-[#346392]',
                    2 => 'border-[#F2C2B0] bg-[#FCEAE3] text-[#A84628]',
                    default => 'border-[#DDD5C7] bg-[#FAF5EB] text-[#5C584F]',
                };

                $barColor = match (true) {
                    $pct >= 80 => 'bg-[#8FA36B]',
                    $pct >= 40 => 'bg-[#69A1D4]',
                    $pct > 0 => 'bg-[#E87B5A]',
                    default => 'bg-[#D6CFC0]',
                };

                $ownBadgeHtml = $isOwn
                    ? '<span class="rounded-full border border-[#B9D4F1] bg-[#E7F1FC] px-2 py-0.5 text-[10px] font-extrabold text-[#346392]">'.e($ownTag).'</span>'
                    : '';

                $awardBadgeHtml = $hasAward
                    ? '<span id="folder-leaderboard-'.$table.'-badge-'.$index.'" class="rounded-full border border-[#C5D6B0] bg-[#EDF3E4] px-2.5 py-0.5 text-[10px] font-extrabold text-[#4E6330]">'.e($badgeText).'</span>'
                    : '';

                return [
                    'row_id' => 'folder-leaderboard-'.$table.'-item-'.$index,
                    'is_own' => $isOwn,
                    'rank' => $rankNum,
                    'rank_display' => '<span id="folder-leaderboard-'.$table.'-rank-'.$index.'" class="tabular-nums inline-flex h-8 w-8 items-center justify-center rounded-xl border text-xs font-extrabold '.$rankBadgeClass.'">'.$rankText.'</span>',
                    'name' => $row['name'],
                    'name_display' => '<div class="flex flex-wrap items-center gap-2"><span id="folder-leaderboard-'.$table.'-name-'.$index.'" class="font-bold text-[#1E252B]">'.e($row['name']).'</span>'.$ownBadgeHtml.$awardBadgeHtml.'</div>',
                    'member_count' => (int) $row['member_count'],
                    'member_count_display' => '<span id="folder-leaderboard-'.$table.'-members-'.$index.'" class="tabular-nums whitespace-nowrap text-xs font-semibold text-[#4E565E]">'.(int) $row['member_count'].' siswa</span>',
                    'verified_weeks' => (int) ($row['verified_weeks'] ?? 0),
                    'verified_weeks_display' => '<span class="tabular-nums whitespace-nowrap text-xs font-semibold text-[#4E565E]">'.(int) ($row['verified_weeks'] ?? 0).' Jumat</span>',
                    'consistency_pct' => $pct,
                    'consistency_display' => '<div class="flex items-center gap-3"><div class="h-2 flex-1 overflow-hidden rounded-full bg-[#EFE8D8]"><div class="h-full rounded-full '.$barColor.'" style="width: '.$pct.'%"></div></div><span class="tabular-nums w-10 text-right text-xs font-extrabold text-[#1E252B]">'.$pct.'%</span></div>',
                    'total_points' => (float) $row['total_points'],
                    'total_points_display' => '<span id="folder-leaderboard-'.$table.'-score-'.$index.'" class="tabular-nums whitespace-nowrap"><span class="text-sm font-extrabold text-[#1E252B]">'.number_format((float) $row['total_points'], 1).'</span><span class="ml-0.5 text-[11px] font-semibold text-[#7C7A72]">pts</span></span>',
                ];
            });

            return DataTables::collection($formatted)
                ->setRowId(fn (array $row): string => $row['row_id'])
                ->setRowClass(fn (array $row): string => 'transition-colors '.($row['is_own'] ? 'bg-[#FAF5EB]/90' : 'hover:bg-[#FAF5EB]/55'))
                ->rawColumns(['rank_display', 'name_display', 'member_count_display', 'verified_weeks_display', 'consistency_display', 'total_points_display'])
                ->toJson();
        }

        $isStudentRole = in_array($user->role, ['siswa', 'sekretaris'], true);
        $personalStats = $isStudentRole
            ? $this->gamificationService->calculateStudentPointsAndStreaks($user->id, $user->rombel_id)
            : null;

        $isRombelKompak = $isStudentRole && $user->rombel_id !== null
            && in_array($user->rombel_id, $leaderboards['kompak_rombel_ids'], true);

        $isRayonTeraktif = $isStudentRole && $user->rayon_id !== null
            && $user->rayon_id === $leaderboards['teraktif_rayon_id'];

        return view('gamifikasi.index', compact(
            'user',
            'isStudentRole',
            'personalStats',
            'isRombelKompak',
            'isRayonTeraktif',
            'leaderboards',
        ));
    }

    public function updateLeaderboardPrivacy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'show_on_leaderboard' => ['required', 'boolean'],
        ]);

        $request->user()->update([
            'show_on_leaderboard' => (bool) $validated['show_on_leaderboard'],
        ]);

        $this->gamificationService->invalidateCache();

        return back()->with('success', 'Preferensi privasi papan peringkat berhasil diperbarui.');
    }
}
