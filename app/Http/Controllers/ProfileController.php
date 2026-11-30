<?php

namespace App\Http\Controllers;

use App\Services\Gamification\GamificationService;
use App\Services\Students\StudentContributionSummaryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(
        private readonly StudentContributionSummaryService $summaryService,
        private readonly GamificationService $gamificationService,
    ) {}

    public function index(Request $request): View
    {
        $validated = $request->validate([
            'fund_id' => ['nullable', 'integer', 'exists:funds,id'],
            'month' => ['nullable', 'date_format:Y-m'],
        ]);

        $filters = [
            'fund_id' => $validated['fund_id'] ?? null,
            'month' => $validated['month'] ?? null,
        ];

        $user = $request->user()->load(['rombel', 'rayon']);
        $gamification = $this->gamificationService->calculateStudentPointsAndStreaks($user->id, $user->rombel_id);
        $leaderboards = $this->gamificationService->getLeaderboards();

        return view('siswa.profil.index', [
            'user' => $user,
            'metrics' => $this->summaryService->getMetricsForStudent($user),
            'gamification' => $gamification,
            'isRombelKompak' => $user->rombel_id !== null && in_array($user->rombel_id, $leaderboards['kompak_rombel_ids'], true),
            'isRayonTeraktif' => $user->rayon_id !== null && $user->rayon_id === $leaderboards['teraktif_rayon_id'],
            'history' => $this->summaryService->getContributionHistory($user, $filters),
            'selectableFunds' => $this->summaryService->getSelectableFunds(),
            'filters' => $filters,
        ]);
    }

    public function updateAvatar(Request $request): RedirectResponse
    {
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'avatar.required' => 'Pilih file foto profil terlebih dahulu.',
            'avatar.image' => 'File foto profil harus berupa gambar.',
            'avatar.mimes' => 'Format foto profil harus JPG, JPEG, PNG, atau WEBP.',
            'avatar.max' => 'Ukuran foto profil maksimal 2 MB.',
        ]);

        $user = $request->user();
        $oldPath = $user->avatar_path;
        $newPath = $request->file('avatar')->store('avatars', 'public');

        $user->update(['avatar_path' => $newPath]);

        if ($oldPath && Storage::disk('public')->exists($oldPath)) {
            Storage::disk('public')->delete($oldPath);
        }

        return redirect()
            ->route('siswa.profil.index')
            ->with('success', 'Foto profil berhasil diperbarui.');
    }

    public function removeAvatar(Request $request): RedirectResponse
    {
        $user = $request->user();
        $oldPath = $user->avatar_path;

        $user->update(['avatar_path' => null]);

        if ($oldPath && Storage::disk('public')->exists($oldPath)) {
            Storage::disk('public')->delete($oldPath);
        }

        return redirect()
            ->route('siswa.profil.index')
            ->with('success', 'Foto profil berhasil dihapus.');
    }
}
