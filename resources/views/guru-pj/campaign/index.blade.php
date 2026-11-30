@extends('layouts.app')

@section('title', 'Kelola Fundraising Campaign — Pagi Berbagi')

@section('header_hero')
    <div id="guru-campaign-hero" class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p id="guru-campaign-eyebrow" class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#E8F2FC]">
                GALANG DANA KHUSUS
            </p>
            <h1 id="guru-campaign-heading" class="mt-1 text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                Kelola Fundraising Campaign
            </h1>
            <p id="guru-campaign-subtitle" class="mt-1.5 text-sm text-[#E8F2FC]">
                Rancang program penggalangan dana khusus, ajukan persetujuan Kepala Sekolah, dan pantau capaian targetnya.
            </p>
        </div>

        <a id="guru-campaign-btn-create" href="{{ route('guru-pj.campaign.create') }}" class="inline-flex items-center gap-2 rounded-full bg-[#E87B5A] px-5 py-2.5 text-xs font-extrabold text-white shadow-xs transition hover:bg-[#D66A4A]">
            <span>+ Buat Campaign</span>
        </a>
    </div>
@endsection

@section('content')
    @php
        $tabs = [
            'all' => ['label' => 'Semua', 'count' => $statusCounts['all']],
            'draft' => ['label' => 'Draft', 'count' => $statusCounts['draft']],
            'pending_approval' => ['label' => 'Menunggu Kepsek', 'count' => $statusCounts['pending_approval']],
            'active' => ['label' => 'Aktif', 'count' => $statusCounts['active']],
            'rejected' => ['label' => 'Ditolak', 'count' => $statusCounts['rejected']],
            'completed' => ['label' => 'Selesai', 'count' => $statusCounts['completed']],
            'cancelled' => ['label' => 'Dibatalkan', 'count' => $statusCounts['cancelled']],
        ];

        $statusBadges = [
            'draft' => ['label' => 'Draft', 'class' => 'border-[#D6CFC0] bg-[#EFE8D8] text-[#5C584F]'],
            'pending_approval' => ['label' => 'Menunggu Kepsek', 'class' => 'border-[#B9D4F1] bg-[#E7F1FC] text-[#346392]'],
            'active' => ['label' => 'Aktif', 'class' => 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330]'],
            'rejected' => ['label' => 'Ditolak', 'class' => 'border-[#F2C2B0] bg-[#FCEAE3] text-[#A84628]'],
            'completed' => ['label' => 'Selesai', 'class' => 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330]'],
            'cancelled' => ['label' => 'Dibatalkan', 'class' => 'border-[#D6CFC0] bg-[#EFE8D8] text-[#5C584F]'],
        ];
    @endphp

    <div id="guru-campaign-content" class="space-y-6">
        <section id="guru-campaign-list-section" class="pb-notebook-card overflow-hidden">
            <div id="guru-campaign-tabs" class="flex flex-wrap items-center gap-5 border-b border-[#EFE8D8] bg-[#FAF3E5] px-5 pt-4 text-xs font-bold sm:px-6">
                @foreach ($tabs as $key => $tab)
                    <a
                        id="guru-campaign-tab-{{ $key }}"
                        href="{{ route('guru-pj.campaign.index', ['status' => $key, 'search' => $search]) }}"
                        class="inline-flex items-center gap-1.5 border-b-2 pb-3 transition {{ $activeStatus === $key ? 'border-[#1E252B] text-[#1E252B]' : 'border-transparent text-[#7C7A72] hover:text-[#1E252B]' }}"
                    >
                        <span>{{ $tab['label'] }}</span>
                        <span id="guru-campaign-tab-count-{{ $key }}" class="tabular-nums rounded-full border border-[#DDD5C7] bg-white px-2 py-0.5 text-[10px]">{{ $tab['count'] }}</span>
                    </a>
                @endforeach
            </div>

            <form id="guru-campaign-filter-form" method="GET" action="{{ route('guru-pj.campaign.index') }}" class="flex flex-wrap items-center justify-between gap-3 border-b border-[#DDD5C7] bg-white px-5 py-3.5 sm:px-6">
                <input id="guru-campaign-input-status" type="hidden" name="status" value="{{ $activeStatus }}">
                <div class="flex w-full max-w-md items-center gap-2">
                    <input
                        id="guru-campaign-input-search"
                        type="text"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Cari judul atau kode campaign..."
                        class="w-full rounded-full border border-[#D5CEC0] bg-[#FAF5EB]/60 px-4 py-2 text-xs font-semibold text-[#1E252B] outline-none focus:border-[#69A1D4] focus:bg-white"
                    >
                    <button id="guru-campaign-btn-search" type="submit" class="cursor-pointer rounded-full bg-[#232F3A] px-4 py-2 text-xs font-bold text-white hover:bg-[#161F27]">
                        Cari
                    </button>
                </div>
            </form>

            <div class="overflow-x-auto">
                <table id="guru-campaign-table" class="w-full min-w-[820px] border-collapse text-left text-xs">
                    <thead id="guru-campaign-thead">
                        <tr id="guru-campaign-thead-row" class="border-b border-[#DDD5C7] bg-white text-[11px] font-semibold uppercase tracking-[0.06em] text-[#7C7A72]">
                            <th class="py-3 pl-5 pr-3 sm:pl-6">Nama &amp; Kode</th>
                            <th class="px-3 py-3">Periode</th>
                            <th class="px-3 py-3">Terkumpul / Target</th>
                            <th class="px-3 py-3">Status</th>
                            <th class="py-3 pl-3 pr-5 text-right sm:pr-6">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="guru-campaign-tbody" class="divide-y divide-[#DDD5C7]">
                        @forelse ($campaigns as $item)
                            @php
                                $badge = $statusBadges[$item->status] ?? $statusBadges['draft'];
                                $stat = $fundStats[$item->id] ?? ['verified_in' => 0, 'approved_out' => 0, 'balance' => 0];
                                $target = max(1, (int) $item->target_amount);
                                $percent = min(100, (int) round(($stat['verified_in'] / $target) * 100));
                            @endphp
                            <tr id="guru-campaign-row-{{ $item->id }}" class="transition hover:bg-[#FAF5EB]/55">
                                <td class="py-3.5 pl-5 pr-3 sm:pl-6">
                                    <p id="guru-campaign-name-{{ $item->id }}" class="font-bold text-[#1E252B]">{{ $item->name }}</p>
                                    <p id="guru-campaign-code-{{ $item->id }}" class="tabular-nums font-mono text-[11px] font-semibold text-[#7C7A72]">{{ $item->code }}</p>
                                </td>
                                <td class="tabular-nums whitespace-nowrap px-3 py-3.5 text-[#4E565E]">
                                    {{ $item->start_date?->translatedFormat('d M Y') }} &ndash; {{ $item->end_date?->translatedFormat('d M Y') }}
                                </td>
                                <td class="px-3 py-3.5">
                                    <div class="flex items-center justify-between gap-2 text-[11px]">
                                        <span id="guru-campaign-collected-{{ $item->id }}" class="tabular-nums font-extrabold text-[#4E6330]">Rp {{ number_format($stat['verified_in'], 0, ',', '.') }}</span>
                                        <span id="guru-campaign-target-{{ $item->id }}" class="tabular-nums text-[#7C7A72]">/ Rp {{ number_format((int) $item->target_amount, 0, ',', '.') }} ({{ $percent }}%)</span>
                                    </div>
                                    <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-[#EFE8D8]">
                                        <div class="h-full rounded-full {{ $percent >= 100 ? 'bg-[#6E824C]' : 'bg-[#E87B5A]' }}" style="width: {{ $percent }}%"></div>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-3 py-3.5">
                                    <span id="guru-campaign-status-{{ $item->id }}" class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-bold {{ $badge['class'] }}">
                                        {{ $badge['label'] }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap py-3.5 pl-3 pr-5 text-right sm:pr-6">
                                    <a
                                        id="guru-campaign-btn-show-{{ $item->id }}"
                                        href="{{ route('guru-pj.campaign.show', $item) }}"
                                        class="inline-flex items-center rounded-full border border-[#2C343C] bg-white px-3.5 py-1.5 text-[11px] font-extrabold text-[#1E252B] transition hover:bg-[#232F3A] hover:text-white"
                                    >
                                        Detail &rarr;
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr id="guru-campaign-empty-row">
                                <td colspan="5" class="px-6 py-10 text-center text-sm text-[#7C7A72]">
                                    Belum ada campaign pada filter ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($campaigns->hasPages())
                <div id="guru-campaign-pagination" class="border-t border-[#EFE8D8] bg-white px-5 py-4 sm:px-6">
                    {{ $campaigns->links() }}
                </div>
            @endif
        </section>
    </div>
@endsection
