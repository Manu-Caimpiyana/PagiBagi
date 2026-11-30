<?php

namespace App\Http\Controllers;

use App\Models\Fund;
use App\Models\Rombel;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function siswa(Request $request): View
    {
        $user = $request->user()->load(['rombel', 'rayon']);
        $activeFunds = Fund::query()->where('status', 'active')->orderBy('id')->get();

        return view('siswa.profil.index', [
            'user' => $user,
            'activeFunds' => $activeFunds,
        ]);
    }

    public function sekretaris(Request $request): View
    {
        $user = $request->user()->load(['rombel', 'rayon']);
        $rombelStudentCount = $user->rombel_id
            ? User::query()
                ->where('rombel_id', $user->rombel_id)
                ->whereIn('role', ['siswa', 'sekretaris'])
                ->where('is_active', true)
                ->count()
            : 0;
        $activeFunds = Fund::query()->where('status', 'active')->orderBy('id')->get();

        return view('sekretaris.setoran.index', [
            'user' => $user,
            'rombelStudentCount' => $rombelStudentCount,
            'activeFunds' => $activeFunds,
        ]);
    }

    public function guruPj(Request $request): View
    {
        $user = $request->user();
        $activeRombelCount = Rombel::query()->where('is_active', true)->count();
        $activeStudentCount = User::query()
            ->whereIn('role', ['siswa', 'sekretaris'])
            ->where('is_active', true)
            ->count();
        $activeFunds = Fund::query()->where('status', 'active')->orderBy('id')->get();

        return view('guru-pj.verifikasi.index', [
            'user' => $user,
            'activeRombelCount' => $activeRombelCount,
            'activeStudentCount' => $activeStudentCount,
            'activeFunds' => $activeFunds,
        ]);
    }

    public function kepalaSekolah(Request $request): View
    {
        $user = $request->user();
        $activeRombelCount = Rombel::query()->where('is_active', true)->count();
        $activeFunds = Fund::query()->where('status', 'active')->orderBy('id')->get();

        return view('kepala-sekolah.persetujuan.index', [
            'user' => $user,
            'activeRombelCount' => $activeRombelCount,
            'activeFunds' => $activeFunds,
        ]);
    }
}
