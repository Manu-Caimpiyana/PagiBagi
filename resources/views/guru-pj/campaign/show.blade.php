@extends('layouts.app')

@section('title', $fund->name . ' — Kelola Campaign')

@section('header_hero')
    <div id="guru-campaign-show-hero" class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p id="guru-campaign-show-code" class="tabular-nums font-mono text-xs font-bold uppercase tracking-[0.12em] text-[#E8F2FC]">
                {{ $fund->code }}
            </p>
            <h1 id="guru-campaign-show-heading" class="mt-1 text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                {{ $fund->name }}
            </h1>
            <p id="guru-campaign-show-subtitle" class="mt-1.5 text-sm text-[#E8F2FC]">
                Periode: <span id="guru-campaign-show-period" class="tabular-nums">{{ $fund->start_date?->translatedFormat('d M Y') }} &ndash; {{ $fund->end_date?->translatedFormat('d M Y') }}</span>
            </p>
        </div>

        <a id="guru-campaign-show-btn-back" href="{{ route('guru-pj.campaign.index') }}" class="inline-flex items-center gap-1.5 rounded-full bg-white px-5 py-2.5 text-sm font-bold text-[#1E252B] shadow-xs transition hover:bg-[#FAF5EB]">
            <span aria-hidden="true">&larr;</span>
            <span>Kembali ke Daftar</span>
        </a>
    </div>
@endsection

@section('content')
    @php
        $statusBadges = [
            'draft' => ['label' => 'Draft', 'class' => 'border-[#D6CFC0] bg-[#EFE8D8] text-[#5C584F]'],
            'pending_approval' => ['label' => 'Menunggu Persetujuan Kepala Sekolah', 'class' => 'border-[#B9D4F1] bg-[#E7F1FC] text-[#346392]'],
            'active' => ['label' => 'Aktif & Terbuka', 'class' => 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330]'],
            'rejected' => ['label' => 'Ditolak Kepala Sekolah', 'class' => 'border-[#F2C2B0] bg-[#FCEAE3] text-[#A84628]'],
            'completed' => ['label' => 'Selesai (Ditutup)', 'class' => 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330]'],
            'cancelled' => ['label' => 'Dibatalkan', 'class' => 'border-[#D6CFC0] bg-[#EFE8D8] text-[#5C584F]'],
        ];
        $badge = $statusBadges[$fund->status] ?? $statusBadges['draft'];
        $target = max(1, (int) $fund->target_amount);
        $percent = min(100, (int) round(($stats['verified_in'] / $target) * 100));
    @endphp

    <div id="guru-campaign-show-content" class="space-y-6">
        @if ($fund->status === 'rejected' && $fund->rejection_note)
            <section id="guru-campaign-show-rejection-alert" class="rounded-xl border border-[#F2C2B0] bg-[#FCEAE3] px-5 py-4 text-xs text-[#A84628]">
                <p class="font-extrabold uppercase tracking-wider">Alasan Penolakan Kepala Sekolah</p>
                <p id="guru-campaign-show-rejection-note" class="mt-1 whitespace-pre-line text-sm">{{ $fund->rejection_note }}</p>
            </section>
        @endif

        @if ($errors->any())
            <section id="guru-campaign-show-errors" class="rounded-xl border border-[#F2C2B0] bg-[#FCEAE3] px-5 py-4 text-xs text-[#A84628]" role="alert">
                <ul class="list-disc space-y-1 pl-4">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </section>
        @endif

        <div class="grid gap-6 lg:grid-cols-12">
            {{-- Kiri: Sampul & Deskripsi --}}
            <div class="space-y-6 lg:col-span-7">
                <section id="guru-campaign-show-detail-section" class="pb-notebook-card overflow-hidden">
                    @if ($fund->cover_path)
                        <img src="{{ asset('storage/'.$fund->cover_path) }}" alt="{{ $fund->name }}" class="h-60 w-full object-cover">
                    @else
                        <div class="flex h-52 flex-col items-center justify-center bg-gradient-to-br from-[#FAF3E5] via-[#EFE8D8] to-[#E7F1FC] px-6 text-center">
                            <span class="rounded-full border border-[#2C343C] bg-white px-3 py-1 text-[11px] font-extrabold text-[#1E252B]">
                                PROGRAM KEBAIKAN PAGI BERBAGI
                            </span>
                            <p class="mt-2 text-lg font-extrabold text-[#1E252B]">{{ $fund->name }}</p>
                        </div>
                    @endif

                    <div class="space-y-4 p-6 text-xs">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#EFE8D8] pb-3">
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Slug Publik</p>
                                <p id="guru-campaign-show-slug" class="font-mono font-semibold text-[#4E565E]">/campaign/{{ $fund->slug }}</p>
                            </div>
                            <span id="guru-campaign-show-status-badge" class="inline-flex rounded-full border px-3 py-1 text-xs font-bold {{ $badge['class'] }}">
                                {{ $badge['label'] }}
                            </span>
                        </div>

                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Deskripsi Campaign</p>
                            <p id="guru-campaign-show-description" class="mt-2 whitespace-pre-line text-sm leading-relaxed text-[#4E565E]">{{ $fund->description }}</p>
                        </div>
                    </div>
                </section>
            </div>

            {{-- Kanan: Progres Dana & Aksi --}}
            <div class="space-y-6 lg:col-span-5">
                <section id="guru-campaign-show-summary-section" class="pb-notebook-card overflow-hidden">
                    <div class="border-b border-[#EFE8D8] bg-[#FAF3E5] px-5 py-4">
                        <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-[#6E824C]">
                            PROGRES &amp; SALDO CAMPAIGN
                        </p>
                        <h2 id="guru-campaign-show-summary-heading" class="text-base font-extrabold text-[#1E252B]">Ringkasan Dana</h2>
                    </div>

                    <div class="space-y-4 p-5 text-xs">
                        <div>
                            <div class="flex items-baseline justify-between gap-2">
                                <span id="guru-campaign-show-verified-in" class="tabular-nums text-xl font-extrabold text-[#4E6330]">
                                    Rp {{ number_format($stats['verified_in'], 0, ',', '.') }}
                                </span>
                                <span id="guru-campaign-show-target-amount" class="tabular-nums text-[11px] font-bold text-[#7C7A72]">
                                    Target Rp {{ number_format((int) $fund->target_amount, 0, ',', '.') }}
                                </span>
                            </div>
                            <div class="mt-2 h-2.5 w-full overflow-hidden rounded-full bg-[#EFE8D8]">
                                <div class="h-full rounded-full {{ $percent >= 100 ? 'bg-[#6E824C]' : 'bg-[#E87B5A]' }}" style="width: {{ $percent }}%"></div>
                            </div>
                            <p id="guru-campaign-show-percent" class="tabular-nums mt-1.5 text-right text-[11px] font-bold text-[#4E565E]">{{ $percent }}% tercapai</p>
                        </div>

                        <div class="space-y-2 rounded-xl border border-[#EFE8D8] bg-[#FAF5EB]/70 p-4">
                            <div class="flex items-center justify-between">
                                <span class="text-[#7C7A72]">Sudah Disalurkan</span>
                                <span id="guru-campaign-show-approved-out" class="tabular-nums font-bold text-[#1E252B]">Rp {{ number_format($stats['approved_out'], 0, ',', '.') }}</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-[#1E252B]">Sisa Saldo Siap Salur</span>
                                <span id="guru-campaign-show-balance" class="tabular-nums font-extrabold text-[#E87B5A]">Rp {{ number_format($stats['balance'], 0, ',', '.') }}</span>
                            </div>
                        </div>

                        <div class="space-y-2.5 border-t border-[#EFE8D8] pt-4">
                            @if (in_array($fund->status, ['draft', 'rejected'], true))
                                <form id="guru-campaign-show-form-submit" method="POST" action="{{ route('guru-pj.campaign.submit', $fund) }}">
                                    @csrf
                                    <button id="guru-campaign-show-btn-submit" type="submit" class="w-full cursor-pointer rounded-full bg-[#E87B5A] px-5 py-2.5 text-xs font-extrabold text-white transition hover:bg-[#D66A4A]">
                                        Ajukan ke Kepala Sekolah
                                    </button>
                                </form>
                                <a id="guru-campaign-show-btn-edit" href="{{ route('guru-pj.campaign.edit', $fund) }}" class="block w-full rounded-full border border-[#2C343C] bg-white px-5 py-2.5 text-center text-xs font-extrabold text-[#1E252B] transition hover:bg-[#FAF5EB]">
                                    Edit Campaign
                                </a>
                            @elseif ($fund->status === 'active')
                                <a id="guru-campaign-show-btn-edit-active" href="{{ route('guru-pj.campaign.edit', $fund) }}" class="block w-full rounded-full border border-[#2C343C] bg-white px-5 py-2.5 text-center text-xs font-extrabold text-[#1E252B] transition hover:bg-[#FAF5EB]">
                                    Edit Deskripsi &amp; Sampul
                                </a>
                                <form id="guru-campaign-show-form-close" method="POST" action="{{ route('guru-pj.campaign.close', $fund) }}">
                                    @csrf
                                    <button id="guru-campaign-show-btn-close" type="submit" class="w-full cursor-pointer rounded-full bg-[#232F3A] px-5 py-2.5 text-xs font-extrabold text-white transition hover:bg-[#161F27]">
                                        Tutup Campaign (Selesai)
                                    </button>
                                </form>
                            @endif

                            @if (in_array($fund->status, ['active', 'completed'], true) && $stats['balance'] > 0)
                                <a id="guru-campaign-show-btn-disburse" href="{{ route('guru-pj.pengeluaran.create') }}" class="block w-full rounded-full bg-[#6E824C] px-5 py-2.5 text-center text-xs font-extrabold text-white transition hover:bg-[#5A6B3E]">
                                    Salurkan Sisa Saldo via Pengeluaran &rarr;
                                </a>
                            @endif

                            @if (in_array($fund->status, ['draft', 'pending_approval', 'rejected'], true))
                                <form id="guru-campaign-show-form-cancel" method="POST" action="{{ route('guru-pj.campaign.cancel', $fund) }}">
                                    @csrf
                                    <button id="guru-campaign-show-btn-cancel" type="submit" class="w-full cursor-pointer rounded-full border border-[#F2C2B0] bg-[#FCEAE3] px-5 py-2.5 text-xs font-extrabold text-[#A84628] transition hover:bg-[#F8D8CC]">
                                        Batalkan Campaign
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>
@endsection
