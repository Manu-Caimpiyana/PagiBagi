@extends('layouts.app')

@section('title', 'Lacak Status Tiket Bantuan — Pagi Berbagi')

@section('public_layout')
    <div id="bantuan-track-page" class="flex min-h-screen flex-col bg-[#FAF5EB]">
        <header id="bantuan-track-header" class="pb-sky-gradient relative pb-14 sm:pb-16">
            <x-navbar mode="public" />

            <div id="bantuan-track-hero-content" class="relative z-10 mx-auto max-w-3xl px-5 pt-4 sm:px-8 sm:pt-6">
                <p id="bantuan-track-hero-eyebrow" class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#E8F2FC]">
                    PELACAKAN TRANSPARAN
                </p>
                <h1 id="bantuan-track-heading" class="mt-1.5 text-2xl font-extrabold tracking-tight text-white sm:text-4xl">
                    Lacak Status Pengajuan Bantuan
                </h1>
                <form id="bantuan-track-form" method="GET" action="{{ route('bantuan.track') }}" class="mt-5 flex flex-col gap-2.5 sm:flex-row">
                    <input
                        id="bantuan-track-input-ticket"
                        type="text"
                        name="ticket_code"
                        value="{{ $ticketCode }}"
                        placeholder="Masukkan kode tiket (contoh: PB-TIKET-2026-AB3K9M)"
                        class="tabular-nums w-full rounded-full border border-white/40 bg-white px-5 py-3 text-sm font-semibold text-[#1E252B] placeholder-[#7C7A72] outline-none"
                    >
                    <button id="bantuan-track-btn-submit" type="submit" class="shrink-0 cursor-pointer rounded-full bg-[#232F3A] px-6 py-3 text-sm font-bold text-white transition hover:bg-[#161F27]">
                        Lacak Tiket
                    </button>
                </form>
            </div>

            <svg class="pointer-events-none absolute -bottom-px left-0 h-14 w-full text-[#FAF5EB]" viewBox="0 0 1440 90" preserveAspectRatio="none" fill="currentColor" aria-hidden="true">
                <path d="M0,40 C260,-10 520,18 760,26 C1030,36 1250,4 1440,24 L1440,90 L0,90 Z"/>
            </svg>
        </header>

        <main id="bantuan-track-main" class="relative z-10 mx-auto -mt-8 w-full max-w-3xl flex-1 px-5 pb-8 sm:px-8">
            @if ($ticketCode !== '' && ! $donationRequest)
                <section id="bantuan-track-not-found" class="pb-notebook-card p-6 text-center">
                    <p id="bantuan-track-not-found-title" class="text-sm font-extrabold text-[#1E252B]">Tiket tidak ditemukan</p>
                    <p id="bantuan-track-not-found-message" class="mt-1.5 text-xs text-[#4E565E]">
                        Kode <span class="tabular-nums font-mono font-bold">{{ strtoupper($ticketCode) }}</span> tidak terdaftar. Periksa kembali huruf dan angka pada kode tiket Anda.
                    </p>
                </section>
            @elseif ($donationRequest)
                @php
                    $statusBadges = [
                        'pending_guru' => ['label' => 'Menunggu Pemeriksaan Guru PJ', 'class' => 'border-[#B9D4F1] bg-[#E7F1FC] text-[#346392]'],
                        'pending_kepsek' => ['label' => 'Menunggu Keputusan Kepala Sekolah', 'class' => 'border-[#B9D4F1] bg-[#E7F1FC] text-[#346392]'],
                        'approved' => ['label' => 'Disetujui — Menunggu Penyaluran', 'class' => 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330]'],
                        'disbursed' => ['label' => 'Dana Disalurkan & Nota Terbit', 'class' => 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330]'],
                        'rejected' => ['label' => 'Ditolak', 'class' => 'border-[#F2C2B0] bg-[#FCEAE3] text-[#A84628]'],
                        'cancelled' => ['label' => 'Dibatalkan Pemohon', 'class' => 'border-[#D6CFC0] bg-[#EFE8D8] text-[#5C584F]'],
                    ];
                    $badge = $statusBadges[$donationRequest->status] ?? $statusBadges['pending_guru'];

                    $step1Done = true;
                    $step2Done = in_array($donationRequest->status, ['pending_kepsek', 'approved', 'disbursed'], true);
                    $step3Done = in_array($donationRequest->status, ['approved', 'disbursed'], true);
                    $step4Done = $donationRequest->status === 'disbursed';
                @endphp

                <section id="bantuan-track-result" class="pb-notebook-card overflow-hidden">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#EFE8D8] bg-[#FAF3E5] px-6 py-4">
                        <div>
                            <p id="bantuan-track-ticket-code" class="tabular-nums font-mono text-xs font-extrabold text-[#E87B5A]">{{ $donationRequest->ticket_code }}</p>
                            <h2 id="bantuan-track-result-title" class="mt-0.5 text-lg font-extrabold text-[#1E252B]">{{ $donationRequest->title }}</h2>
                            <p id="bantuan-track-result-meta" class="text-xs text-[#7C7A72]">
                                Pemohon: <strong class="text-[#1E252B]">{{ $maskedName }}</strong>
                                &middot; <span class="tabular-nums">{{ $donationRequest->created_at?->translatedFormat('d M Y') }}</span>
                            </p>
                        </div>

                        <span id="bantuan-track-status-badge" class="inline-flex items-center rounded-full border px-3 py-1 text-xs font-bold {{ $badge['class'] }}">
                            {{ $badge['label'] }}
                        </span>
                    </div>

                    <div class="space-y-5 p-6">
                        @if ($donationRequest->status === 'rejected' && $donationRequest->rejection_note)
                            <div id="bantuan-track-rejection-alert" class="rounded-xl border border-[#F2C2B0] bg-[#FCEAE3] px-4 py-3 text-xs text-[#A84628]">
                                <strong>Alasan Penolakan:</strong> {{ $donationRequest->rejection_note }}
                            </div>
                        @endif

                        @php
                            $approvedExpense = $donationRequest->expenses?->firstWhere('status', 'approved');
                        @endphp
                        @if (in_array($donationRequest->status, ['approved', 'disbursed'], true) && $donationRequest->amount_approved)
                            <div id="bantuan-track-approved-alert" class="flex flex-col justify-between gap-3 rounded-xl border border-[#C5D6B0] bg-[#EDF3E4] px-4 py-3 text-xs text-[#4E6330] sm:flex-row sm:items-center">
                                <div>
                                    Nominal Disetujui: <strong id="bantuan-track-approved-amount" class="tabular-nums">Rp {{ number_format($donationRequest->amount_approved, 0, ',', '.') }}</strong>
                                    @if ($donationRequest->fund)
                                        &middot; Sumber Dana: <strong>{{ $donationRequest->fund->name }}</strong>
                                    @endif
                                    @if ($approvedExpense?->receipt_number)
                                        &middot; No. Nota: <strong id="bantuan-track-receipt-number" class="tabular-nums font-mono text-[#1E252B]">{{ $approvedExpense->receipt_number }}</strong>
                                    @endif
                                </div>

                                @if ($approvedExpense?->receipt_number)
                                    <div class="flex shrink-0 flex-wrap items-center gap-2">
                                        <a
                                            id="bantuan-track-btn-download-nota"
                                            href="{{ route('bantuan.nota-pdf', $donationRequest->ticket_code) }}"
                                            class="inline-flex items-center rounded-full bg-[#E87B5A] px-4 py-1.5 text-[11px] font-bold text-white transition hover:bg-[#D66A4A]"
                                        >
                                            Unduh Nota PDF
                                        </a>
                                        <a
                                            id="bantuan-track-btn-preview-nota"
                                            href="{{ route('bantuan.nota-pdf', [$donationRequest->ticket_code, 'mode' => 'preview']) }}"
                                            target="_blank"
                                            class="inline-flex items-center rounded-full border border-[#2C343C] bg-white px-3.5 py-1.5 text-[11px] font-bold text-[#1E252B] transition hover:bg-[#FAF5EB]"
                                        >
                                            Pratinjau
                                        </a>
                                    </div>
                                @endif
                            </div>
                        @endif

                        {{-- 4-Stage Vertical Status Stepper --}}
                        <ol id="bantuan-track-stepper" class="space-y-4">
                            <li id="bantuan-track-step-1" class="flex items-start gap-3">
                                <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#8FA36B] text-xs font-bold text-white">&#10003;</span>
                                <div>
                                    <p class="text-xs font-extrabold text-[#1E252B]">1. Pengajuan Diterima Sistem</p>
                                    <p class="text-[11px] text-[#7C7A72]">Kode tiket terbit otomatis dan dokumen pendukung tersimpan aman.</p>
                                </div>
                            </li>
                            <li id="bantuan-track-step-2" class="flex items-start gap-3">
                                <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-bold {{ $step2Done ? 'bg-[#8FA36B] text-white' : ($donationRequest->status === 'pending_guru' ? 'bg-[#E87B5A] text-white' : 'border border-[#C5BEB0] bg-white text-[#7C7A72]') }}">
                                    {{ $step2Done ? '✓' : '2' }}
                                </span>
                                <div>
                                    <p class="text-xs font-extrabold text-[#1E252B]">2. Pemeriksaan Kelayakan oleh Guru PJ</p>
                                    <p class="text-[11px] text-[#7C7A72]">Verifikasi dokumen dan alasan permohonan bantuan.</p>
                                </div>
                            </li>
                            <li id="bantuan-track-step-3" class="flex items-start gap-3">
                                <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-bold {{ $step3Done ? 'bg-[#8FA36B] text-white' : ($donationRequest->status === 'pending_kepsek' ? 'bg-[#E87B5A] text-white' : 'border border-[#C5BEB0] bg-white text-[#7C7A72]') }}">
                                    {{ $step3Done ? '✓' : '3' }}
                                </span>
                                <div>
                                    <p class="text-xs font-extrabold text-[#1E252B]">3. Keputusan Kepala Sekolah</p>
                                    <p class="text-[11px] text-[#7C7A72]">Persetujuan nominal dan penetapan sumber dana bantuan.</p>
                                </div>
                            </li>
                            <li id="bantuan-track-step-4" class="flex items-start gap-3">
                                <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-bold {{ $step4Done ? 'bg-[#8FA36B] text-white' : 'border border-[#C5BEB0] bg-white text-[#7C7A72]' }}">
                                    {{ $step4Done ? '✓' : '4' }}
                                </span>
                                <div>
                                    <p class="text-xs font-extrabold text-[#1E252B]">4. Dana Disalurkan &amp; Nota Terbit</p>
                                    <p class="text-[11px] text-[#7C7A72]">Penyaluran resmi tercatat pada laporan pengeluaran dan transparansi.</p>
                                </div>
                            </li>
                        </ol>
                    </div>
                </section>
            @else
                <section id="bantuan-track-prompt" class="pb-dashboard-card p-6 text-center text-xs text-[#4E565E]">
                    Masukkan kode tiket Anda pada kolom di atas (format <span class="tabular-nums font-mono font-bold">PB-TIKET-YYYY-XXXXXX</span>) untuk melihat perkembangan pengajuan.
                </section>
            @endif
        </main>

        <x-footer :compact="true" />
    </div>
@endsection
