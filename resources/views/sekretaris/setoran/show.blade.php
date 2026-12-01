@extends('layouts.app')

@section('title', 'Lembar Setoran ' . ($submission->rombel?->name ?? '') . ' — Pagi Berbagi')

@section('nav_links')
    <a id="sekretaris-setoran-show-nav-dashboard" href="{{ route('sekretaris.setoran.index') }}" class="border-b-2 border-white pb-1 font-semibold text-white">Dashboard Rombel</a>
    <span class="cursor-default text-white/75" title="Hadir di US-23">Profil Saya</span>
    <span class="cursor-default text-white/75" title="Hadir di US-24">Leaderboard</span>
    <span class="cursor-default text-white/75" title="Hadir di US-13">Pengajuan Saya</span>
    <a id="sekretaris-setoran-show-nav-transparansi" href="{{ route('home') }}#transparansi" class="text-white/85 transition hover:text-white">Transparansi</a>
@endsection

@php
    $statusBadges = [
        'draft' => ['label' => 'Draft', 'class' => 'border-[#D6CFC0] bg-[#EFE8D8] text-[#5C584F]'],
        'submitted' => ['label' => 'Terkirim', 'class' => 'border-[#B9D4F1] bg-[#E7F1FC] text-[#346392]'],
        'revision_requested' => ['label' => 'Perlu Revisi', 'class' => 'border-[#F2C2B0] bg-[#FCEAE3] text-[#A84628]'],
        'verified' => ['label' => 'Terverifikasi', 'class' => 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330]'],
    ];
    $badge = $statusBadges[$submission->status] ?? $statusBadges['draft'];
@endphp

@section('hero_eyebrow', 'LEMBAR SETORAN JUMAT')
@section('hero_title', 'Setoran ' . ($submission->rombel?->name ?? 'Rombel'))
@section('hero_subtitle')
    <span class="tabular-nums">Jumat, {{ $submission->collection_date->translatedFormat('d F Y') }}</span>
    &middot; <span class="tabular-nums">{{ $students->count() }} Siswa Aktif</span>
    &middot; Mode: {{ $isEditable ? 'Edit Draft' : 'Baca-Saja (Read-Only)' }}
@endsection

@section('hero_actions')
    <span id="sekretaris-setoran-show-hero-status-badge" class="inline-flex items-center rounded-full border px-3.5 py-1.5 text-xs font-bold {{ $badge['class'] }}">
        {{ $badge['label'] }}
    </span>
    <a id="sekretaris-setoran-show-hero-link-back" href="{{ route('sekretaris.setoran.index') }}" class="inline-flex items-center gap-1.5 rounded-full bg-white px-5 py-2.5 text-sm font-bold text-[#1E252B] shadow-xs transition hover:bg-[#FAF5EB]">
        <span aria-hidden="true">&larr;</span>
        <span>Kembali ke Daftar</span>
    </a>
@endsection

@section('header_hero')
    <div id="sekretaris-setoran-show-hero" class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p id="sekretaris-setoran-show-eyebrow" class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#E8F2FC]">
                LEMBAR SETORAN JUMAT
            </p>
            <h1 id="sekretaris-setoran-show-heading" class="mt-1 text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                Setoran {{ $submission->rombel?->name ?? 'Rombel' }}
            </h1>
            <p id="sekretaris-setoran-show-subtitle" class="mt-1.5 text-sm text-[#E8F2FC]">
                <span class="tabular-nums">Jumat, {{ $submission->collection_date->translatedFormat('d F Y') }}</span>
                &middot; <span class="tabular-nums">{{ $students->count() }} Siswa Aktif</span>
                &middot; Mode: {{ $isEditable ? 'Edit Draft' : 'Baca-Saja (Read-Only)' }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <span id="sekretaris-setoran-show-status-badge" class="inline-flex items-center rounded-full border px-3.5 py-1.5 text-xs font-bold {{ $badge['class'] }}">
                {{ $badge['label'] }}
            </span>
            <a id="sekretaris-setoran-show-link-back" href="{{ route('sekretaris.setoran.index') }}" class="inline-flex items-center gap-1.5 rounded-full bg-white px-5 py-2.5 text-sm font-bold text-[#1E252B] shadow-xs transition hover:bg-[#FAF5EB]">
                <span aria-hidden="true">&larr;</span>
                <span>Kembali ke Daftar</span>
            </a>
        </div>
    </div>
@endsection

@section('content')
    <div id="sekretaris-setoran-show-container" class="space-y-6">
        {{-- Banner Permintaan Revisi Guru PJ (tampil saat revision_requested atau draft pasca-revisi) --}}
        @if ($submission->status === 'revision_requested' || ($submission->status === 'draft' && ! empty($submission->verification_note)))
            <section id="sekretaris-setoran-show-revision-banner" class="rounded-xl border-[1.5px] border-[#A84628] bg-[#FCEAE3] px-5 py-4 text-[#A84628]" role="alert">
                <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div class="space-y-1">
                        <p id="sekretaris-setoran-show-revision-title" class="text-sm font-extrabold">
                            {{ $submission->status === 'revision_requested' ? 'Perlu Revisi dari Guru PJ' : 'Catatan Revisi Guru PJ (Sedang Diperbaiki)' }}
                        </p>
                        <p id="sekretaris-setoran-show-revision-note" class="text-xs leading-relaxed">
                            @if ($submission->verifier)
                                Pemeriksa: <strong>{{ $submission->verifier->name }}</strong> &middot;
                            @endif
                            Alasan revisi: <strong>{{ $submission->verification_note ?: 'Tidak ada catatan tambahan.' }}</strong>
                        </p>
                        @if ($submission->status === 'revision_requested')
                            <p id="sekretaris-setoran-show-revision-hint" class="text-[11px] font-medium">
                                Lembar setoran masih terkunci (Mode Baca-Saja). Klik tombol di samping untuk membuka kembali draft dan memperbaiki data.
                            </p>
                        @endif
                    </div>

                    @if ($submission->status === 'revision_requested')
                        <form id="sekretaris-setoran-show-form-start-revision" method="POST" action="{{ route('sekretaris.setoran.start-revision', $submission) }}" class="shrink-0">
                            @csrf
                            <button
                                id="sekretaris-setoran-show-btn-start-revision"
                                type="submit"
                                class="inline-flex cursor-pointer items-center gap-2 rounded-full bg-[#E87B5A] px-5 py-2.5 text-xs font-bold text-white shadow-xs transition hover:bg-[#D66A4A]"
                            >
                                <span>Mulai Perbaiki Setoran</span>
                                <span aria-hidden="true">&rarr;</span>
                            </button>
                        </form>
                    @endif
                </div>
            </section>
        @endif

        {{-- Banner Status Read-Only untuk submitted / verified --}}
        @if (in_array($submission->status, ['submitted', 'verified'], true))
            <section id="sekretaris-setoran-show-readonly-banner" class="rounded-2xl border {{ $submission->status === 'verified' ? 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330]' : 'border-[#B9D4F1] bg-[#E7F1FC] text-[#346392]' }} px-5 py-4">
                <p id="sekretaris-setoran-show-readonly-title" class="text-sm font-extrabold">
                    {{ $submission->status === 'verified' ? 'Setoran Telah Terverifikasi' : 'Setoran Sudah Dikirim ke Guru PJ' }} (Mode Baca-Saja)
                </p>
                <p id="sekretaris-setoran-show-readonly-note" class="mt-1 text-xs leading-relaxed">
                    Data setoran ini terkunci dan tidak dapat diubah lagi oleh sekretaris.
                </p>
            </section>
        @endif

        {{-- Ringkasan Kartu Mini Per Dana & Total Setoran Rombel --}}
        @php
            $grandDigitalSummary = (int) $displayFundTotals->sum('digital_amount');
            $physicalTotalSummary = (int) $submission->physical_amount;
            $discrepancySummary = $physicalTotalSummary - $grandDigitalSummary;
        @endphp
        <section id="sekretaris-setoran-show-fund-summary" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($displayFundTotals as $fundTotal)
                <div
                    id="sekretaris-setoran-show-fund-card-{{ $fundTotal->fund_id }}"
                    class="pb-notebook-card p-5"
                    data-fund-card="{{ $fundTotal->fund_id }}"
                >
                    <p id="sekretaris-setoran-show-fund-name-{{ $fundTotal->fund_id }}" class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">
                        {{ $fundTotal->fund?->name ?? 'Dana' }}
                    </p>
                    <p
                        id="sekretaris-setoran-show-fund-digital-{{ $fundTotal->fund_id }}"
                        data-fund-card-digital="{{ $fundTotal->fund_id }}"
                        class="tabular-nums mt-1.5 text-2xl font-extrabold text-[#1E252B]"
                    >
                        Rp {{ number_format($fundTotal->digital_amount, 0, ',', '.') }}
                    </p>
                    <div class="tabular-nums mt-2 flex items-center justify-between border-t border-[#EFE8D8] pt-2 text-xs text-[#4E565E]">
                        <span>Catatan Digital</span>
                        @if ($submission->status === 'verified' && $fundTotal->verified_amount !== null)
                            <span id="sekretaris-setoran-show-fund-verified-{{ $fundTotal->fund_id }}" class="font-bold text-[#4E6330]">Sah: Rp {{ number_format($fundTotal->verified_amount, 0, ',', '.') }}</span>
                        @else
                            <span class="font-semibold text-[#7C7A72]">Per Dana</span>
                        @endif
                    </div>
                </div>
            @endforeach

            {{-- Kartu Ke-3: Total Setoran Rombel (Digital vs Fisik & Selisih) --}}
            <div
                id="sekretaris-setoran-show-total-card"
                class="pb-notebook-card p-5"
                data-total-summary-card
                data-digital-amount="{{ $grandDigitalSummary }}"
                data-physical-amount="{{ $physicalTotalSummary }}"
            >
                <p id="sekretaris-setoran-show-total-name" class="text-[11px] font-bold uppercase tracking-wider text-[#E87B5A]">
                    Total Setoran Rombel
                </p>
                <p
                    id="sekretaris-setoran-show-total-digital"
                    data-total-card-digital
                    class="tabular-nums mt-1.5 text-2xl font-extrabold text-[#1E252B]"
                >
                    Rp {{ number_format($grandDigitalSummary, 0, ',', '.') }}
                </p>
                <div class="tabular-nums mt-2 flex items-center justify-between border-t border-[#EFE8D8] pt-2 text-xs text-[#4E565E]">
                    <span id="sekretaris-setoran-show-total-physical" data-total-card-physical>Fisik: Rp {{ number_format($physicalTotalSummary, 0, ',', '.') }}</span>
                    <span
                        id="sekretaris-setoran-show-total-discrepancy"
                        data-total-card-discrepancy
                        class="font-bold {{ $discrepancySummary === 0 ? 'text-[#4E6330]' : 'text-[#A84628]' }}"
                    >
                        Selisih: {{ $discrepancySummary > 0 ? '+' : ($discrepancySummary < 0 ? '-' : '') }}Rp {{ number_format(abs($discrepancySummary), 0, ',', '.') }}
                    </span>
                </div>
            </div>
        </section>

        {{-- Tabel Matriks Input Nominal per Siswa (US-05) --}}
        @include('sekretaris.setoran.partials.contribution-table', [
            'submission' => $submission,
            'displayFundTotals' => $displayFundTotals,
            'students' => $students,
            'contributionsMap' => $contributionsMap,
            'isEditable' => $isEditable,
        ])

        {{-- Panel Smart Cash Counter (US-07) --}}
        @include('sekretaris.setoran.partials.smart-cash-counter', [
            'submission' => $submission,
            'displayFundTotals' => $displayFundTotals,
            'isEditable' => $isEditable,
        ])

        {{-- Panel Pra-Kirim & Serah Terima Map Fisik (US-08) --}}
        @include('sekretaris.setoran.partials.submit-panel', [
            'submission' => $submission,
            'displayFundTotals' => $displayFundTotals,
            'isEditable' => $isEditable,
        ])

        {{-- Timeline Riwayat Status Setoran (US-09) --}}
        @include('sekretaris.setoran.partials.status-timeline', [
            'submission' => $submission,
        ])
    </div>
@endsection
