@extends('layouts.app')

@section('title', 'Campaign Fundraising — Pagi Berbagi')

@section('public_layout')
    <div id="campaign-index-page" class="flex min-h-screen flex-col bg-[#FAF5EB]">
        <header id="campaign-index-header" class="pb-sky-gradient relative pb-20 sm:pb-24">
            <x-navbar mode="public" />

            <div id="campaign-index-hero-content" class="relative z-10 mx-auto max-w-6xl px-5 pt-8 sm:px-8">
                <p id="campaign-index-hero-eyebrow" class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#E8F2FC]">
                    GALANG DANA KEBAIKAN SEKOLAH
                </p>
                <h1 id="campaign-index-heading" class="mt-1.5 text-2xl font-extrabold tracking-tight text-white sm:text-4xl">
                    Program Campaign Pagi Berbagi
                </h1>
                <p id="campaign-index-description" class="mt-2 max-w-2xl text-sm text-[#E8F2FC]">
                    Pantau program penggalangan dana khusus yang sedang berjalan maupun arsip program yang telah selesai secara transparan.
                </p>
            </div>

            <svg class="pointer-events-none absolute -bottom-px left-0 h-14 w-full text-[#FAF5EB]" viewBox="0 0 1440 90" preserveAspectRatio="none" fill="currentColor" aria-hidden="true">
                <path d="M0,40 C260,-10 520,18 760,26 C1030,36 1250,4 1440,24 L1440,90 L0,90 Z"/>
            </svg>
        </header>

        <main id="campaign-index-main" class="relative z-10 mx-auto -mt-6 w-full max-w-6xl flex-1 px-5 pb-16 sm:px-8">
            {{-- Tab Navigasi Editorial --}}
            <nav id="campaign-index-tabs" class="mb-6 flex flex-wrap items-center gap-3" aria-label="Filter Status Campaign">
                <a
                    id="campaign-index-tab-active"
                    href="{{ route('campaign.index', ['status' => 'active']) }}"
                    class="inline-flex items-center gap-2 rounded-full border px-5 py-2 text-xs font-extrabold transition {{ $activeStatus === 'active' ? 'border-[#2C343C] bg-[#232F3A] text-white' : 'border-[#2C343C] bg-white text-[#1E252B] hover:bg-[#FAF3E5]' }}"
                >
                    <span>Sedang Berjalan</span>
                    <span id="campaign-index-count-active" class="tabular-nums rounded-full bg-white/20 px-2 py-0.5 text-[10px]">{{ $statusCounts['active'] }}</span>
                </a>
                <a
                    id="campaign-index-tab-completed"
                    href="{{ route('campaign.index', ['status' => 'completed']) }}"
                    class="inline-flex items-center gap-2 rounded-full border px-5 py-2 text-xs font-extrabold transition {{ $activeStatus === 'completed' ? 'border-[#2C343C] bg-[#232F3A] text-white' : 'border-[#2C343C] bg-white text-[#1E252B] hover:bg-[#FAF3E5]' }}"
                >
                    <span>Arsip Selesai</span>
                    <span id="campaign-index-count-completed" class="tabular-nums rounded-full bg-[#EFE8D8] px-2 py-0.5 text-[10px] text-[#4E565E]">{{ $statusCounts['completed'] }}</span>
                </a>
            </nav>

            {{-- Grid Kartu Campaign --}}
            @if ($campaigns->isEmpty())
                <div id="campaign-index-empty" class="pb-notebook-card px-6 py-12 text-center text-sm text-[#7C7A72]">
                    Belum ada campaign {{ $activeStatus === 'active' ? 'yang sedang berjalan' : 'pada arsip selesai' }} saat ini.
                </div>
            @else
                <div id="campaign-index-grid" class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($campaigns as $item)
                        @php
                            $m = $metrics[$item->id] ?? [
                                'collected_amount' => 0,
                                'target_amount' => (int) $item->target_amount,
                                'percentage' => 0,
                                'bar_width' => 0,
                                'days_remaining' => 0,
                                'is_period_ended' => false,
                            ];
                        @endphp
                        <article id="campaign-card-{{ $item->id }}" class="pb-dashboard-card flex flex-col overflow-hidden">
                            @if ($item->cover_path)
                                <img src="{{ asset('storage/'.$item->cover_path) }}" alt="{{ $item->name }}" class="h-44 w-full object-cover">
                            @else
                                <div class="flex h-44 flex-col items-center justify-center bg-gradient-to-br from-[#FAF3E5] via-[#EFE8D8] to-[#E7F1FC] px-4 text-center">
                                    <span class="rounded-full border border-[#2C343C] bg-white px-2.5 py-0.5 text-[10px] font-extrabold text-[#1E252B]">
                                        PAGI BERBAGI CAMPAIGN
                                    </span>
                                    <p class="mt-2 line-clamp-2 text-sm font-extrabold text-[#1E252B]">{{ $item->name }}</p>
                                </div>
                            @endif

                            <div class="flex flex-1 flex-col justify-between p-5">
                                <div>
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        @if ($item->status === 'active')
                                            <span id="campaign-card-status-{{ $item->id }}" class="inline-flex rounded-full border border-[#C5D6B0] bg-[#EDF3E4] px-2.5 py-0.5 text-[10px] font-bold text-[#4E6330]">
                                                @if ($m['is_period_ended'])
                                                    Periode berakhir
                                                @else
                                                    Sisa {{ $m['days_remaining'] }} hari
                                                @endif
                                            </span>
                                        @else
                                            <span id="campaign-card-status-{{ $item->id }}" class="inline-flex rounded-full border border-[#D6CFC0] bg-[#EFE8D8] px-2.5 py-0.5 text-[10px] font-bold text-[#5C584F]">
                                                Selesai
                                            </span>
                                        @endif

                                        @if ($m['percentage'] >= 100)
                                            <span id="campaign-card-achieved-{{ $item->id }}" class="inline-flex rounded-full border border-[#C5D6B0] bg-[#EDF3E4] px-2.5 py-0.5 text-[10px] font-extrabold text-[#4E6330]">
                                                Target Tercapai!
                                            </span>
                                        @endif
                                    </div>

                                    <h2 id="campaign-card-title-{{ $item->id }}" class="mt-3 text-base font-extrabold leading-snug text-[#1E252B]">
                                        {{ $item->name }}
                                    </h2>
                                    <p id="campaign-card-desc-{{ $item->id }}" class="mt-1.5 line-clamp-2 text-xs leading-relaxed text-[#4E565E]">
                                        {{ $item->description }}
                                    </p>
                                </div>

                                <div class="mt-5 space-y-3 border-t border-[#EFE8D8] pt-4">
                                    <div>
                                        <div class="flex items-baseline justify-between gap-2 text-xs">
                                            <span id="campaign-card-collected-{{ $item->id }}" class="tabular-nums font-extrabold text-[#4E6330]">
                                                Rp {{ number_format($m['collected_amount'], 0, ',', '.') }}
                                            </span>
                                            <span id="campaign-card-percent-{{ $item->id }}" class="tabular-nums text-[11px] font-bold text-[#7C7A72]">
                                                {{ $m['percentage'] }}%
                                            </span>
                                        </div>
                                        <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-[#EFE8D8]">
                                            <div class="h-full rounded-full {{ $m['percentage'] >= 100 ? 'bg-[#6E824C]' : 'bg-[#E87B5A]' }}" style="width: {{ $m['bar_width'] }}%"></div>
                                        </div>
                                        <p id="campaign-card-target-{{ $item->id }}" class="tabular-nums mt-1 text-[11px] text-[#7C7A72]">
                                            Target: Rp {{ number_format($m['target_amount'], 0, ',', '.') }}
                                        </p>
                                    </div>

                                    <a
                                        id="campaign-card-detail-{{ $item->id }}"
                                        href="{{ route('campaign.show', $item) }}"
                                        class="block w-full rounded-full border border-[#2C343C] bg-[#FAF5EB] px-4 py-2 text-center text-xs font-extrabold text-[#1E252B] transition hover:bg-[#232F3A] hover:text-white"
                                    >
                                        Lihat Detail &rarr;
                                    </a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                @if ($campaigns->hasPages())
                    <div id="campaign-index-pagination" class="mt-8">
                        {{ $campaigns->links() }}
                    </div>
                @endif
            @endif
        </main>
    </div>
@endsection
