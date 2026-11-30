@extends('layouts.app')

@section('title', 'Pengajuan Bantuan Terkirim — Pagi Berbagi')

@section('public_layout')
    <div id="bantuan-submitted-page" class="flex min-h-screen flex-col bg-[#FAF5EB]">
        <header id="bantuan-submitted-header" class="pb-sky-gradient relative pb-20 sm:pb-24">
            <x-navbar mode="public" />

            <div id="bantuan-submitted-hero-content" class="relative z-10 mx-auto max-w-3xl px-5 pt-8 text-center sm:px-8">
                <span id="bantuan-submitted-badge" class="inline-flex items-center rounded-full border border-[#C5D6B0] bg-[#EDF3E4] px-3.5 py-1 text-xs font-extrabold text-[#4E6330]">
                    &#10003; Pengajuan Diterima Sistem
                </span>
                <h1 id="bantuan-submitted-heading" class="mt-3 text-2xl font-extrabold tracking-tight text-white sm:text-4xl">
                    Pengajuan Anda Berhasil Dikirim
                </h1>
                <p id="bantuan-submitted-description" class="mt-2 text-sm text-[#E8F2FC]">
                    Simpan kode tiket di bawah ini untuk memantau status pemeriksaan oleh Guru PJ dan Kepala Sekolah.
                </p>
            </div>

            <svg class="pointer-events-none absolute -bottom-px left-0 h-14 w-full text-[#FAF5EB]" viewBox="0 0 1440 90" preserveAspectRatio="none" fill="currentColor" aria-hidden="true">
                <path d="M0,40 C260,-10 520,18 760,26 C1030,36 1250,4 1440,24 L1440,90 L0,90 Z"/>
            </svg>
        </header>

        <main id="bantuan-submitted-main" class="relative z-10 mx-auto -mt-10 w-full max-w-2xl flex-1 px-5 pb-20 sm:px-8">
            <section id="bantuan-submitted-card" class="pb-notebook-card p-6 text-center sm:p-8">
                @if ($submittedTitle)
                    <p id="bantuan-submitted-title" class="text-xs font-semibold text-[#7C7A72]">{{ $submittedTitle }}</p>
                @endif

                <p id="bantuan-submitted-ticket-label" class="mt-2 text-[11px] font-bold uppercase tracking-[0.1em] text-[#7C7A72]">
                    KODE TIKET PELACAKAN ANDA
                </p>

                <div id="bantuan-submitted-ticket-box" class="mt-3 inline-flex flex-wrap items-center justify-center gap-3 rounded-2xl border border-[#DDD5C7] bg-[#FAF5EB] px-6 py-4">
                    <span id="ticket-code-text" class="tabular-nums font-mono text-2xl font-extrabold tracking-wider text-[#1E252B] sm:text-3xl">
                        {{ $ticketCode }}
                    </span>
                    <button
                        type="button"
                        id="copy-ticket-btn"
                        class="cursor-pointer rounded-full border border-[#2C343C] bg-white px-4 py-1.5 text-xs font-bold text-[#1E252B] transition hover:bg-[#EFE8D8]"
                    >
                        Salin Kode Tiket
                    </button>
                </div>

                <p id="bantuan-submitted-note" class="mt-4 text-xs leading-relaxed text-[#4E565E]">
                    Harap simpan atau catat kode tiket ini dengan baik. Guru PJ akan memeriksa kelengkapan dokumen Anda sebelum diteruskan ke Kepala Sekolah.
                </p>

                <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
                    <a id="bantuan-submitted-btn-track" href="{{ route('bantuan.track', ['ticket_code' => $ticketCode]) }}" class="inline-flex items-center gap-2 rounded-full bg-[#E87B5A] px-6 py-2.5 text-xs font-bold text-white transition hover:bg-[#D66A4A]">
                        <span>Lacak Status Tiket</span>
                        <span aria-hidden="true">&rarr;</span>
                    </a>
                    <a id="bantuan-submitted-btn-home" href="{{ route('home') }}" class="rounded-full border border-[#DDD5C7] bg-white px-5 py-2.5 text-xs font-bold text-[#4E565E] transition hover:bg-[#FAF5EB]">
                        Kembali ke Beranda
                    </a>
                </div>
            </section>
        </main>

        <x-footer />
    </div>
@endsection

@push('scripts')
<script>
document.getElementById('copy-ticket-btn')?.addEventListener('click', async function () {
    const code = document.getElementById('ticket-code-text')?.textContent?.trim();
    if (!code) return;
    try {
        await navigator.clipboard.writeText(code);
        this.textContent = 'Tersalin!';
        setTimeout(() => { this.textContent = 'Salin Kode Tiket'; }, 2000);
    } catch {
        this.textContent = code;
    }
});
</script>
@endpush
