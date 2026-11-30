@extends('layouts.app')

@section('title', 'Gamifikasi & Jejak Konsistensi — Pagi Berbagi')

@section('header_hero')
    <div id="gamifikasi-hero" class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p id="gamifikasi-hero-eyebrow" class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#E8F2FC]">
                APRESIASI PARTISIPASI KONSISTEN
            </p>
            <h1 id="gamifikasi-heading" class="mt-1 font-['Fraunces',serif] text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                Kartu Cap Jumat &amp; Jejak Konsistensi
            </h1>
            <p id="gamifikasi-hero-description" class="mt-1.5 text-sm text-[#E8F2FC]">
                Poin Rombel dan Rayon bertambah setiap Jumat terverifikasi sesuai persentase anggota aktif yang berinfak (100% = +100 poin), bukan nominal rupiah.
            </p>
        </div>

        @if ($isStudentRole)
            <a id="gamifikasi-btn-profil" href="{{ route('siswa.profil.index') }}" class="inline-flex items-center gap-1.5 rounded-full bg-white px-5 py-2.5 text-xs font-extrabold text-[#1E252B] shadow-xs transition hover:bg-[#FAF5EB]">
                <span>Profil &amp; Rekap Saya</span>
                <span aria-hidden="true">&rarr;</span>
            </a>
        @endif
    </div>
@endsection

@section('content')
    <div id="gamifikasi-content" class="space-y-6">
        <div id="gamifikasi-grid" class="grid gap-6 {{ $isStudentRole ? 'lg:grid-cols-12' : '' }}">
            @if ($isStudentRole && $personalStats)
                <div id="gamifikasi-kartu-col" class="lg:col-span-5">
                    @include('gamifikasi.partials.kartu-cap-jumat', [
                        'personalStats' => $personalStats,
                        'isRombelKompak' => $isRombelKompak,
                        'isRayonTeraktif' => $isRayonTeraktif,
                    ])
                </div>
            @endif

            <div id="gamifikasi-leaderboard-col" class="{{ $isStudentRole ? 'lg:col-span-7' : '' }}">
                @include('gamifikasi.partials.folder-leaderboard', [
                    'leaderboards' => $leaderboards,
                ])
            </div>
        </div>
    </div>
@endsection
