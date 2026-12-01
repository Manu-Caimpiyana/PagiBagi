@extends('layouts.app')

@section('title', 'Papan Peringkat & Jejak Konsistensi — Pagi Berbagi')

@section('header_hero')
    <div id="gamifikasi-hero" class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div class="max-w-2xl">
            <p id="gamifikasi-hero-eyebrow" class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#E8F2FC]">
                APRESIASI PARTISIPASI KONSISTEN
            </p>
            <h1 id="gamifikasi-heading" class="mt-1 font-['Fraunces',serif] text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                Papan Peringkat &amp; Jejak Konsistensi
            </h1>
            <p id="gamifikasi-hero-description" class="mt-1.5 text-sm leading-relaxed text-[#E8F2FC]">
                Poin Rombel dan Rayon bertambah setiap Jumat terverifikasi sesuai persentase anggota aktif yang berinfak (100% = +100 poin), bukan nominal rupiah.
            </p>
        </div>

        @if ($isStudentRole)
            <a
                id="gamifikasi-hero-btn-profil"
                href="{{ route('siswa.profil.index') }}"
                class="inline-flex shrink-0 items-center gap-2 self-start rounded-full bg-white px-5 py-2.5 text-xs font-bold text-[#1E252B] shadow-xs transition hover:bg-[#FAF5EB] sm:self-auto"
            >
                <span>Lihat Kartu Cap Jumat</span>
                <span aria-hidden="true">&rarr;</span>
            </a>
        @endif
    </div>
@endsection

@section('content')
    <div id="gamifikasi-content" class="space-y-6">
        @include('gamifikasi.partials.folder-leaderboard', [
            'leaderboards' => $leaderboards,
            'user' => $user,
        ])
    </div>
@endsection
