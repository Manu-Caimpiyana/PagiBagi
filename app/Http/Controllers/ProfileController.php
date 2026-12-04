<?php

namespace App\Http\Controllers;

use App\Models\Contribution;
use App\Services\Gamification\GamificationService;
use App\Services\Students\StudentContributionSummaryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class ProfileController extends Controller
{
    public function __construct(
        private readonly StudentContributionSummaryService $summaryService,
        private readonly GamificationService $gamificationService,
    ) {}

    public function index(Request $request): View|JsonResponse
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

        if ($request->ajax()) {
            $query = $this->summaryService->getContributionHistoryQuery($user, $filters);

            return DataTables::eloquent($query)
                ->setRowId(fn (Contribution $item): string => 'siswa-profil-history-row-'.$item->id)
                ->setRowClass('transition hover:bg-[#FAF5EB]/55')
                ->addColumn('collection_date_display', fn (Contribution $item): string => '<span class="tabular-nums whitespace-nowrap font-semibold text-[#1E252B]">'.e($item->submission?->collection_date?->translatedFormat('d F Y') ?? '-').'</span>')
                ->orderColumn('collection_date_display', 'collection_submissions.collection_date $1')
                ->addColumn('fund_name', fn (Contribution $item): string => '<span class="font-semibold text-[#4E565E]">'.e($item->fund?->name ?? '-').'</span>')
                ->filterColumn('fund_name', fn ($q, $keyword) => $q->whereHas('fund', fn ($f) => $f->where('name', 'like', '%'.$keyword.'%')))
                ->editColumn('amount', fn (Contribution $item): string => '<span class="tabular-nums whitespace-nowrap font-extrabold text-[#1E252B]">Rp '.number_format((int) $item->amount, 0, ',', '.').'</span>')
                ->addColumn('status_badge', function (Contribution $item): string {
                    if ($item->submission?->status === 'verified') {
                        return '<span id="siswa-profil-status-badge-'.$item->id.'" class="inline-flex rounded-full border border-[#C5D6B0] bg-[#EDF3E4] px-2.5 py-0.5 text-[11px] font-bold text-[#4E6330]">Terverifikasi</span>';
                    }

                    return '<span id="siswa-profil-status-badge-'.$item->id.'" class="inline-flex rounded-full border border-[#B9D4F1] bg-[#E7F1FC] px-2.5 py-0.5 text-[11px] font-bold text-[#346392]">Menunggu Verifikasi</span>';
                })
                ->orderColumn('status_badge', 'collection_submissions.status $1')
                ->rawColumns(['collection_date_display', 'fund_name', 'amount', 'status_badge'])
                ->toJson();
        }

        $gamification = $this->gamificationService->calculateStudentPointsAndStreaks($user->id, $user->rombel_id);
        $leaderboards = $this->gamificationService->getLeaderboards();

        $metrics = $this->summaryService->getMetricsForStudent($user);
        $isRombelKompak = $user->rombel_id !== null && in_array($user->rombel_id, $leaderboards['kompak_rombel_ids'], true);
        $isRayonTeraktif = $user->rayon_id !== null && $user->rayon_id === $leaderboards['teraktif_rayon_id'];
        $selectableFunds = $this->summaryService->getSelectableFunds();

        return view('siswa.profil.index', compact(
            'user',
            'metrics',
            'gamification',
            'isRombelKompak',
            'isRayonTeraktif',
            'selectableFunds',
            'filters',
        ));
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
