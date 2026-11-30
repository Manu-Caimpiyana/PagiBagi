<?php

namespace App\Http\Controllers;

use App\Services\Gamification\GamificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GamificationController extends Controller
{
    public function __construct(
        private readonly GamificationService $gamificationService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $leaderboards = $this->gamificationService->getLeaderboards();

        $isStudentRole = in_array($user->role, ['siswa', 'sekretaris'], true);
        $personalStats = $isStudentRole
            ? $this->gamificationService->calculateStudentPointsAndStreaks($user->id, $user->rombel_id)
            : null;

        $isRombelKompak = $isStudentRole && $user->rombel_id !== null
            && in_array($user->rombel_id, $leaderboards['kompak_rombel_ids'], true);

        $isRayonTeraktif = $isStudentRole && $user->rayon_id !== null
            && $user->rayon_id === $leaderboards['teraktif_rayon_id'];

        return view('gamifikasi.index', [
            'user' => $user,
            'isStudentRole' => $isStudentRole,
            'personalStats' => $personalStats,
            'isRombelKompak' => $isRombelKompak,
            'isRayonTeraktif' => $isRayonTeraktif,
            'leaderboards' => $leaderboards,
        ]);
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
