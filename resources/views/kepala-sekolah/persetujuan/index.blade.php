@extends('layouts.app')

@section('title', 'Pusat Persetujuan & Pantauan Saldo — Pagi Berbagi')

@section('header_hero')
    <div id="kepsek-persetujuan-hero" class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p id="kepsek-persetujuan-eyebrow" class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#E8F2FC]">
                DASHBOARD KEPALA SEKOLAH
            </p>
            <h1 id="kepsek-persetujuan-heading" class="mt-1 text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                Pusat Persetujuan &amp; Pantauan Saldo
            </h1>
            <p id="kepsek-persetujuan-subtitle" class="mt-1.5 text-sm text-[#E8F2FC]">
                Pantau saldo dana terverifikasi dan putuskan pengajuan bantuan yang telah diperiksa oleh Guru PJ.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <span id="kepsek-persetujuan-badge-pending" class="inline-flex items-center gap-1.5 rounded-full border border-[#B9D4F1] bg-[#E7F1FC] px-3.5 py-1.5 text-xs font-extrabold text-[#346392]">
                <span id="kepsek-persetujuan-badge-pending-count" class="tabular-nums">{{ $donationStatusCounts['pending_kepsek'] }}</span>
                <span>Bantuan Menunggu</span>
            </span>
            <a id="kepsek-persetujuan-btn-laporan" href="{{ route('laporan.index') }}" class="inline-flex items-center gap-1.5 rounded-full bg-white px-4 py-2 text-xs font-bold text-[#1E252B] shadow-xs transition hover:bg-[#FAF5EB]">
                Laporan Keuangan &rarr;
            </a>
        </div>
    </div>
@endsection

@section('content')
    @php
        $bantuanFilters = [
            'pending_kepsek' => ['label' => 'Menunggu Keputusan', 'count' => $donationStatusCounts['pending_kepsek']],
            'approved' => ['label' => 'Disetujui', 'count' => $donationStatusCounts['approved']],
            'disbursed' => ['label' => 'Dicairkan', 'count' => $donationStatusCounts['disbursed']],
            'rejected' => ['label' => 'Ditolak', 'count' => $donationStatusCounts['rejected']],
            'all' => ['label' => 'Semua', 'count' => $donationStatusCounts['all']],
        ];

        $expenseFilters = [
            'pending_approval' => ['label' => 'Menunggu Persetujuan', 'count' => $expenseStatusCounts['pending_approval']],
            'approved' => ['label' => 'Disetujui', 'count' => $expenseStatusCounts['approved']],
            'rejected' => ['label' => 'Ditolak', 'count' => $expenseStatusCounts['rejected']],
            'all' => ['label' => 'Semua', 'count' => $expenseStatusCounts['all']],
        ];

        $campaignFilters = [
            'pending_approval' => ['label' => 'Menunggu Persetujuan', 'count' => $campaignStatusCounts['pending_approval']],
            'active' => ['label' => 'Aktif', 'count' => $campaignStatusCounts['active']],
            'rejected' => ['label' => 'Ditolak', 'count' => $campaignStatusCounts['rejected']],
            'completed' => ['label' => 'Selesai', 'count' => $campaignStatusCounts['completed']],
            'all' => ['label' => 'Semua', 'count' => $campaignStatusCounts['all']],
        ];

        $statusBadges = [
            'pending_kepsek' => ['label' => 'Menunggu Kepsek', 'class' => 'border-[#B9D4F1] bg-[#E7F1FC] text-[#346392]'],
            'pending_approval' => ['label' => 'Menunggu Kepsek', 'class' => 'border-[#B9D4F1] bg-[#E7F1FC] text-[#346392]'],
            'approved' => ['label' => 'Disetujui', 'class' => 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330]'],
            'active' => ['label' => 'Aktif', 'class' => 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330]'],
            'completed' => ['label' => 'Selesai', 'class' => 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330]'],
            'disbursed' => ['label' => 'Dicairkan', 'class' => 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330]'],
            'rejected' => ['label' => 'Ditolak', 'class' => 'border-[#F2C2B0] bg-[#FCEAE3] text-[#A84628]'],
        ];

        $typeLabels = [
            'siswa' => 'Siswa',
            'warga_sekolah' => 'Warga Sekolah',
            'warga_sekitar' => 'Warga Sekitar',
        ];
    @endphp

    <div id="kepsek-persetujuan-content" class="space-y-6">
        {{-- Baris Ringkasan Saldo Dana Terverifikasi & Antrean Persetujuan --}}
        <section id="kepsek-persetujuan-summary-section" class="grid gap-4 lg:grid-cols-12">
            <div id="kepsek-persetujuan-balance-card" class="pb-notebook-card p-5 lg:col-span-7">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-[#EFE8D8] pb-4">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-[#6E824C]">
                            SALDO DANA TERVERIFIKASI
                        </p>
                        <p id="kepsek-persetujuan-total-balance" class="tabular-nums mt-1 text-2xl font-extrabold text-[#1E252B] sm:text-3xl">
                            Rp {{ number_format($totalBalance, 0, ',', '.') }}
                        </p>
                    </div>
                    <span id="kepsek-persetujuan-active-funds-count" class="rounded-full border border-[#DDD5C7] bg-[#FAF5EB] px-3 py-1 text-[11px] font-bold text-[#4E565E]">
                        {{ $fundBalances->count() }} Dana Aktif
                    </span>
                </div>

                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    @forelse ($fundBalances as $item)
                        <div id="kepsek-persetujuan-fund-card-{{ $item['fund']->id }}" class="rounded-xl border border-[#EFE8D8] bg-[#FAF5EB]/70 px-3.5 py-3">
                            <div class="flex items-center justify-between gap-2">
                                <p id="kepsek-persetujuan-fund-name-{{ $item['fund']->id }}" class="text-xs font-bold text-[#1E252B]">{{ $item['fund']->name }}</p>
                                <span id="kepsek-persetujuan-fund-type-{{ $item['fund']->id }}" class="text-[10px] font-bold uppercase tracking-wider text-[#7C7A72]">
                                    {{ $item['fund']->type === 'campaign' ? 'Campaign' : 'Utama' }}
                                </span>
                            </div>
                            <p id="kepsek-persetujuan-fund-balance-{{ $item['fund']->id }}" class="tabular-nums mt-1 text-base font-extrabold text-[#4E6330]">
                                Rp {{ number_format($item['balance'], 0, ',', '.') }}
                            </p>
                        </div>
                    @empty
                        <p id="kepsek-persetujuan-fund-empty" class="text-xs text-[#7C7A72]">Belum ada dana aktif.</p>
                    @endforelse
                </div>
            </div>

            <div id="kepsek-persetujuan-queue-card" class="pb-notebook-card p-5 lg:col-span-5">
                <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-[#E87B5A]">
                    ANTREAN PERSETUJUAN
                </p>
                <div class="mt-3 space-y-2.5">
                    <div id="kepsek-persetujuan-queue-bantuan" class="flex items-center justify-between rounded-xl border border-[#B9D4F1] bg-[#E7F1FC]/60 px-3.5 py-2.5">
                        <div>
                            <p class="text-xs font-extrabold text-[#1E252B]">Pengajuan Bantuan</p>
                            <p class="text-[11px] text-[#346392]">Menunggu keputusan nominal &amp; dana</p>
                        </div>
                        <span id="kepsek-persetujuan-queue-bantuan-count" class="tabular-nums rounded-full border border-[#B9D4F1] bg-white px-2.5 py-0.5 text-xs font-extrabold text-[#346392]">
                            {{ $donationStatusCounts['pending_kepsek'] }}
                        </span>
                    </div>
                    <div id="kepsek-persetujuan-queue-pengeluaran" class="flex items-center justify-between rounded-xl border border-[#B9D4F1] bg-[#E7F1FC]/60 px-3.5 py-2.5">
                        <div>
                            <p class="text-xs font-extrabold text-[#1E252B]">Laporan Pengeluaran</p>
                            <p class="text-[11px] text-[#346392]">Menunggu persetujuan nota &amp; pencairan</p>
                        </div>
                        <span id="kepsek-persetujuan-queue-pengeluaran-count" class="tabular-nums rounded-full border border-[#B9D4F1] bg-white px-2.5 py-0.5 text-xs font-extrabold text-[#346392]">
                            {{ $expensesPendingCount }}
                        </span>
                    </div>
                    <div id="kepsek-persetujuan-queue-campaign" class="flex items-center justify-between rounded-xl border border-[#B9D4F1] bg-[#E7F1FC]/60 px-3.5 py-2.5">
                        <div>
                            <p class="text-xs font-extrabold text-[#1E252B]">Usulan Campaign</p>
                            <p class="text-[11px] text-[#346392]">Menunggu aktivasi program</p>
                        </div>
                        <span id="kepsek-persetujuan-queue-campaign-count" class="tabular-nums rounded-full border border-[#B9D4F1] bg-white px-2.5 py-0.5 text-xs font-extrabold text-[#346392]">
                            {{ $campaignsPendingCount }}
                        </span>
                    </div>
                </div>
            </div>
        </section>

        {{-- Navigasi Tab Persetujuan & Tabel Editorial --}}
        <section id="kepsek-persetujuan-main-section" class="pb-notebook-card overflow-hidden">
            <div id="kepsek-persetujuan-tabs" class="flex flex-wrap items-center justify-between gap-4 border-b border-[#EFE8D8] bg-[#FAF3E5] px-5 pt-4 sm:px-6">
                <div class="flex flex-wrap items-center gap-6 text-xs font-bold">
                    <a
                        id="kepsek-persetujuan-tab-bantuan"
                        href="{{ route('kepala-sekolah.persetujuan.index', ['tab' => 'bantuan']) }}"
                        class="inline-flex items-center gap-2 border-b-2 pb-3 transition {{ $activeTab === 'bantuan' ? 'border-[#1E252B] text-[#1E252B]' : 'border-transparent text-[#7C7A72] hover:text-[#1E252B]' }}"
                    >
                        <span>Pengajuan Bantuan</span>
                        <span id="kepsek-persetujuan-tab-bantuan-count" class="tabular-nums rounded-full border border-[#B9D4F1] bg-[#E7F1FC] px-2 py-0.5 text-[10px] text-[#346392]">
                            {{ $donationStatusCounts['pending_kepsek'] }}
                        </span>
                    </a>
                    <a
                        id="kepsek-persetujuan-tab-pengeluaran"
                        href="{{ route('kepala-sekolah.persetujuan.index', ['tab' => 'pengeluaran']) }}"
                        class="inline-flex items-center gap-2 border-b-2 pb-3 transition {{ $activeTab === 'pengeluaran' ? 'border-[#1E252B] text-[#1E252B]' : 'border-transparent text-[#7C7A72] hover:text-[#1E252B]' }}"
                    >
                        <span>Laporan Pengeluaran</span>
                        <span id="kepsek-persetujuan-tab-pengeluaran-count" class="tabular-nums rounded-full border border-[#B9D4F1] bg-[#E7F1FC] px-2 py-0.5 text-[10px] text-[#346392]">
                            {{ $expensesPendingCount }}
                        </span>
                    </a>
                    <a
                        id="kepsek-persetujuan-tab-campaign"
                        href="{{ route('kepala-sekolah.persetujuan.index', ['tab' => 'campaign']) }}"
                        class="inline-flex items-center gap-2 border-b-2 pb-3 transition {{ $activeTab === 'campaign' ? 'border-[#1E252B] text-[#1E252B]' : 'border-transparent text-[#7C7A72] hover:text-[#1E252B]' }}"
                    >
                        <span>Campaign</span>
                        <span id="kepsek-persetujuan-tab-campaign-count" class="tabular-nums rounded-full border border-[#B9D4F1] bg-[#E7F1FC] px-2 py-0.5 text-[10px] text-[#346392]">
                            {{ $campaignsPendingCount }}
                        </span>
                    </a>
                </div>
            </div>

            @if ($activeTab === 'campaign')
                {{-- Filter Status & Pencarian Campaign --}}
                <div id="kepsek-persetujuan-campaign-toolbar" class="flex flex-wrap items-center justify-between gap-3 border-b border-[#DDD5C7] bg-white px-5 py-3.5 sm:px-6">
                    <div class="flex flex-wrap items-center gap-2">
                        @foreach ($campaignFilters as $key => $filter)
                            <a
                                id="kepsek-persetujuan-campaign-filter-{{ $key }}"
                                href="{{ route('kepala-sekolah.persetujuan.index', ['tab' => 'campaign', 'status' => $key, 'search' => $search]) }}"
                                class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-bold transition {{ $activeStatus === $key ? 'border-[#2C343C] bg-[#232F3A] text-white' : 'border-[#DDD5C7] bg-[#FAF5EB] text-[#4E565E] hover:border-[#2C343C]' }}"
                            >
                                <span>{{ $filter['label'] }}</span>
                                <span id="kepsek-persetujuan-campaign-filter-count-{{ $key }}" class="tabular-nums text-[10px] opacity-80">({{ $filter['count'] }})</span>
                            </a>
                        @endforeach
                    </div>

                    <form id="kepsek-persetujuan-campaign-search-form" method="GET" action="{{ route('kepala-sekolah.persetujuan.index') }}" class="flex w-full max-w-sm items-center gap-2">
                        <input id="kepsek-persetujuan-campaign-input-tab" type="hidden" name="tab" value="campaign">
                        <input id="kepsek-persetujuan-campaign-input-status" type="hidden" name="status" value="{{ $activeStatus }}">
                        <input
                            id="kepsek-persetujuan-campaign-input-search"
                            type="text"
                            name="search"
                            value="{{ $search }}"
                            placeholder="Cari judul atau kode campaign..."
                            class="w-full rounded-full border border-[#D5CEC0] bg-[#FAF5EB]/60 px-4 py-1.5 text-xs font-semibold text-[#1E252B] outline-none focus:border-[#69A1D4] focus:bg-white"
                        >
                        <button id="kepsek-persetujuan-campaign-btn-search" type="submit" class="cursor-pointer rounded-full bg-[#232F3A] px-4 py-1.5 text-xs font-bold text-white hover:bg-[#161F27]">
                            Cari
                        </button>
                    </form>
                </div>

                <div class="overflow-x-auto">
                    <table id="kepsek-persetujuan-campaign-table" class="w-full min-w-[820px] border-collapse text-left text-xs">
                        <thead id="kepsek-persetujuan-campaign-thead">
                            <tr id="kepsek-persetujuan-campaign-thead-row" class="border-b border-[#DDD5C7] bg-white text-[11px] font-semibold uppercase tracking-[0.06em] text-[#7C7A72]">
                                <th class="py-3 pl-5 pr-3 sm:pl-6">Judul Campaign</th>
                                <th class="px-3 py-3">Periode</th>
                                <th class="px-3 py-3 text-right">Target Nominal</th>
                                <th class="px-3 py-3">Diajukan Oleh</th>
                                <th class="px-3 py-3">Status</th>
                                <th class="py-3 pl-3 pr-5 text-right sm:pr-6">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="kepsek-persetujuan-campaign-tbody" class="divide-y divide-[#DDD5C7]">
                            @forelse ($campaigns as $item)
                                @php
                                    $badge = $statusBadges[$item->status] ?? $statusBadges['pending_approval'];
                                @endphp
                                <tr id="kepsek-persetujuan-campaign-row-{{ $item->id }}" class="transition hover:bg-[#FAF5EB]/55">
                                    <td class="py-3.5 pl-5 pr-3 sm:pl-6">
                                        <p id="kepsek-persetujuan-campaign-name-{{ $item->id }}" class="font-bold text-[#1E252B]">{{ $item->name }}</p>
                                        <p id="kepsek-persetujuan-campaign-code-{{ $item->id }}" class="tabular-nums font-mono text-[11px] font-semibold text-[#7C7A72]">{{ $item->code }}</p>
                                    </td>
                                    <td class="tabular-nums whitespace-nowrap px-3 py-3.5 text-[#4E565E]">
                                        {{ $item->start_date?->translatedFormat('d M Y') }} &ndash; {{ $item->end_date?->translatedFormat('d M Y') }}
                                    </td>
                                    <td class="tabular-nums whitespace-nowrap px-3 py-3.5 text-right font-extrabold text-[#1E252B]">
                                        Rp {{ number_format((int) $item->target_amount, 0, ',', '.') }}
                                    </td>
                                    <td class="px-3 py-3.5 font-semibold text-[#4E565E]">
                                        {{ $item->creator?->name ?? 'Guru PJ' }}
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3.5">
                                        <span id="kepsek-persetujuan-campaign-status-{{ $item->id }}" class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-bold {{ $badge['class'] }}">
                                            {{ $badge['label'] }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap py-3.5 pl-3 pr-5 text-right sm:pr-6">
                                        <a
                                            id="kepsek-persetujuan-campaign-btn-show-{{ $item->id }}"
                                            href="{{ route('kepala-sekolah.persetujuan.campaign.show', $item) }}"
                                            class="inline-flex items-center rounded-full border border-[#2C343C] bg-white px-3.5 py-1.5 text-[11px] font-extrabold text-[#1E252B] transition hover:bg-[#232F3A] hover:text-white"
                                        >
                                            Tinjau &rarr;
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr id="kepsek-persetujuan-campaign-empty-row">
                                    <td colspan="6" class="px-6 py-10 text-center text-sm text-[#7C7A72]">
                                        Tidak ada usulan campaign pada filter ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($campaigns->hasPages())
                    <div id="kepsek-persetujuan-campaign-pagination" class="border-t border-[#EFE8D8] bg-white px-5 py-4 sm:px-6">
                        {{ $campaigns->links() }}
                    </div>
                @endif
            @elseif ($activeTab === 'pengeluaran')
                {{-- Filter Status & Pencarian Pengeluaran --}}
                <div id="kepsek-persetujuan-pengeluaran-toolbar" class="flex flex-wrap items-center justify-between gap-3 border-b border-[#DDD5C7] bg-white px-5 py-3.5 sm:px-6">
                    <div class="flex flex-wrap items-center gap-2">
                        @foreach ($expenseFilters as $key => $filter)
                            <a
                                id="kepsek-persetujuan-pengeluaran-filter-{{ $key }}"
                                href="{{ route('kepala-sekolah.persetujuan.index', ['tab' => 'pengeluaran', 'status' => $key, 'search' => $search]) }}"
                                class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-bold transition {{ $activeStatus === $key ? 'border-[#2C343C] bg-[#232F3A] text-white' : 'border-[#DDD5C7] bg-[#FAF5EB] text-[#4E565E] hover:border-[#2C343C]' }}"
                            >
                                <span>{{ $filter['label'] }}</span>
                                <span id="kepsek-persetujuan-pengeluaran-filter-count-{{ $key }}" class="tabular-nums text-[10px] opacity-80">({{ $filter['count'] }})</span>
                            </a>
                        @endforeach
                    </div>

                    <form id="kepsek-persetujuan-pengeluaran-search-form" method="GET" action="{{ route('kepala-sekolah.persetujuan.index') }}" class="flex w-full max-w-sm items-center gap-2">
                        <input id="kepsek-persetujuan-pengeluaran-input-tab" type="hidden" name="tab" value="pengeluaran">
                        <input id="kepsek-persetujuan-pengeluaran-input-status" type="hidden" name="status" value="{{ $activeStatus }}">
                        <input
                            id="kepsek-persetujuan-pengeluaran-input-search"
                            type="text"
                            name="search"
                            value="{{ $search }}"
                            placeholder="Cari judul, penerima, atau no. nota..."
                            class="w-full rounded-full border border-[#D5CEC0] bg-[#FAF5EB]/60 px-4 py-1.5 text-xs font-semibold text-[#1E252B] outline-none focus:border-[#69A1D4] focus:bg-white"
                        >
                        <button id="kepsek-persetujuan-pengeluaran-btn-search" type="submit" class="cursor-pointer rounded-full bg-[#232F3A] px-4 py-1.5 text-xs font-bold text-white hover:bg-[#161F27]">
                            Cari
                        </button>
                    </form>
                </div>

                <div class="overflow-x-auto">
                    <table id="kepsek-persetujuan-pengeluaran-table" class="w-full min-w-[820px] border-collapse text-left text-xs">
                        <thead id="kepsek-persetujuan-pengeluaran-thead">
                            <tr id="kepsek-persetujuan-pengeluaran-thead-row" class="border-b border-[#DDD5C7] bg-white text-[11px] font-semibold uppercase tracking-[0.06em] text-[#7C7A72]">
                                <th class="py-3 pl-5 pr-3 sm:pl-6">Judul Laporan</th>
                                <th class="px-3 py-3">Dana Sumber</th>
                                <th class="px-3 py-3">Penerima Manfaat</th>
                                <th class="px-3 py-3">Tanggal</th>
                                <th class="px-3 py-3 text-right">Total</th>
                                <th class="px-3 py-3">Status</th>
                                <th class="px-3 py-3">No. Nota</th>
                                <th class="py-3 pl-3 pr-5 text-right sm:pr-6">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="kepsek-persetujuan-pengeluaran-tbody" class="divide-y divide-[#DDD5C7]">
                            @forelse ($expenses as $item)
                                @php
                                    $badge = $statusBadges[$item->status] ?? $statusBadges['pending_approval'];
                                @endphp
                                <tr id="kepsek-persetujuan-pengeluaran-row-{{ $item->id }}" class="transition hover:bg-[#FAF5EB]/55">
                                    <td class="py-3.5 pl-5 pr-3 font-bold text-[#1E252B] sm:pl-6">
                                        {{ $item->title }}
                                    </td>
                                    <td class="px-3 py-3.5 font-semibold text-[#4E565E]">
                                        {{ $item->fund?->name ?? '-' }}
                                    </td>
                                    <td class="px-3 py-3.5 text-[#4E565E]">
                                        {{ $item->beneficiary_name }}
                                    </td>
                                    <td class="tabular-nums whitespace-nowrap px-3 py-3.5 text-[#4E565E]">
                                        {{ $item->expense_date?->translatedFormat('d M Y') }}
                                    </td>
                                    <td class="tabular-nums whitespace-nowrap px-3 py-3.5 text-right font-extrabold text-[#1E252B]">
                                        Rp {{ number_format($item->total_amount, 0, ',', '.') }}
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3.5">
                                        <span id="kepsek-persetujuan-pengeluaran-status-{{ $item->id }}" class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-bold {{ $badge['class'] }}">
                                            {{ $badge['label'] }}
                                        </span>
                                    </td>
                                    <td class="tabular-nums whitespace-nowrap px-3 py-3.5 font-mono text-[11px] font-bold text-[#4E565E]">
                                        {{ $item->receipt_number ?? '-' }}
                                    </td>
                                    <td class="whitespace-nowrap py-3.5 pl-3 pr-5 text-right sm:pr-6">
                                        <a
                                            id="kepsek-persetujuan-pengeluaran-btn-show-{{ $item->id }}"
                                            href="{{ route('kepala-sekolah.persetujuan.pengeluaran.show', $item) }}"
                                            class="inline-flex items-center rounded-full border border-[#2C343C] bg-white px-3.5 py-1.5 text-[11px] font-extrabold text-[#1E252B] transition hover:bg-[#232F3A] hover:text-white"
                                        >
                                            Tinjau &rarr;
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr id="kepsek-persetujuan-pengeluaran-empty-row">
                                    <td colspan="8" class="px-6 py-10 text-center text-sm text-[#7C7A72]">
                                        Tidak ada laporan pengeluaran pada filter ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($expenses->hasPages())
                    <div id="kepsek-persetujuan-pengeluaran-pagination" class="border-t border-[#EFE8D8] bg-white px-5 py-4 sm:px-6">
                        {{ $expenses->links() }}
                    </div>
                @endif
            @else
                {{-- Filter Status & Pencarian Pengajuan Bantuan --}}
                <div id="kepsek-persetujuan-bantuan-toolbar" class="flex flex-wrap items-center justify-between gap-3 border-b border-[#DDD5C7] bg-white px-5 py-3.5 sm:px-6">
                    <div class="flex flex-wrap items-center gap-2">
                        @foreach ($bantuanFilters as $key => $filter)
                            <a
                                id="kepsek-persetujuan-bantuan-filter-{{ $key }}"
                                href="{{ route('kepala-sekolah.persetujuan.index', ['tab' => 'bantuan', 'status' => $key, 'search' => $search]) }}"
                                class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-bold transition {{ $activeStatus === $key ? 'border-[#2C343C] bg-[#232F3A] text-white' : 'border-[#DDD5C7] bg-[#FAF5EB] text-[#4E565E] hover:border-[#2C343C]' }}"
                            >
                                <span>{{ $filter['label'] }}</span>
                                <span id="kepsek-persetujuan-bantuan-filter-count-{{ $key }}" class="tabular-nums text-[10px] opacity-80">({{ $filter['count'] }})</span>
                            </a>
                        @endforeach
                    </div>

                    <form id="kepsek-persetujuan-bantuan-search-form" method="GET" action="{{ route('kepala-sekolah.persetujuan.index') }}" class="flex w-full max-w-sm items-center gap-2">
                        <input id="kepsek-persetujuan-bantuan-input-tab" type="hidden" name="tab" value="bantuan">
                        <input id="kepsek-persetujuan-bantuan-input-status" type="hidden" name="status" value="{{ $activeStatus }}">
                        <input
                            id="kepsek-persetujuan-bantuan-input-search"
                            type="text"
                            name="search"
                            value="{{ $search }}"
                            placeholder="Cari tiket, pengaju, atau judul..."
                            class="w-full rounded-full border border-[#D5CEC0] bg-[#FAF5EB]/60 px-4 py-1.5 text-xs font-semibold text-[#1E252B] outline-none focus:border-[#69A1D4] focus:bg-white"
                        >
                        <button id="kepsek-persetujuan-bantuan-btn-search" type="submit" class="cursor-pointer rounded-full bg-[#232F3A] px-4 py-1.5 text-xs font-bold text-white hover:bg-[#161F27]">
                            Cari
                        </button>
                    </form>
                </div>

            <div class="overflow-x-auto">
                <table id="kepsek-persetujuan-bantuan-table" class="w-full min-w-[820px] border-collapse text-left text-xs">
                    <thead id="kepsek-persetujuan-bantuan-thead">
                        <tr id="kepsek-persetujuan-bantuan-thead-row" class="border-b border-[#DDD5C7] bg-white text-[11px] font-semibold uppercase tracking-[0.06em] text-[#7C7A72]">
                            <th class="py-3 pl-5 pr-3 sm:pl-6">Kode Tiket</th>
                            <th class="px-3 py-3">Pengaju</th>
                            <th class="px-3 py-3">Judul Permohonan</th>
                            <th class="px-3 py-3 text-right">Nominal Diminta</th>
                            <th class="px-3 py-3">Diperiksa Guru PJ</th>
                            <th class="px-3 py-3">Status</th>
                            <th class="py-3 pl-3 pr-5 text-right sm:pr-6">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="kepsek-persetujuan-bantuan-tbody" class="divide-y divide-[#DDD5C7]">
                        @forelse ($donationRequests as $item)
                            @php
                                $badge = $statusBadges[$item->status] ?? $statusBadges['pending_kepsek'];
                            @endphp
                            <tr id="kepsek-persetujuan-bantuan-row-{{ $item->id }}" class="transition hover:bg-[#FAF5EB]/55">
                                <td class="tabular-nums whitespace-nowrap py-3.5 pl-5 pr-3 font-mono font-bold text-[#1E252B] sm:pl-6">
                                    {{ $item->ticket_code }}
                                </td>
                                <td class="px-3 py-3.5">
                                    <p id="kepsek-persetujuan-bantuan-requester-name-{{ $item->id }}" class="font-bold text-[#1E252B]">{{ $item->requester_name }}</p>
                                    <p id="kepsek-persetujuan-bantuan-requester-type-{{ $item->id }}" class="text-[11px] text-[#7C7A72]">{{ $typeLabels[$item->requester_type] ?? $item->requester_type }}</p>
                                </td>
                                <td class="px-3 py-3.5">
                                    <p id="kepsek-persetujuan-bantuan-title-{{ $item->id }}" class="font-semibold text-[#1E252B]">{{ $item->title }}</p>
                                    @if ($item->amount_approved)
                                        <p id="kepsek-persetujuan-bantuan-approved-{{ $item->id }}" class="tabular-nums text-[11px] font-semibold text-[#4E6330]">
                                            Disetujui: Rp {{ number_format($item->amount_approved, 0, ',', '.') }}
                                            @if ($item->fund)
                                                &middot; {{ $item->fund->name }}
                                            @endif
                                        </p>
                                    @endif
                                </td>
                                <td class="tabular-nums whitespace-nowrap px-3 py-3.5 text-right font-bold text-[#1E252B]">
                                    Rp {{ number_format($item->amount_requested, 0, ',', '.') }}
                                </td>
                                <td class="px-3 py-3.5 text-[#4E565E]">
                                    <p class="font-semibold text-[#1E252B]">{{ $item->reviewer?->name ?? '-' }}</p>
                                    <p class="tabular-nums text-[11px] text-[#7C7A72]">
                                        {{ $item->reviewed_at?->translatedFormat('d M Y, H:i') ?? '-' }}
                                    </p>
                                </td>
                                <td class="whitespace-nowrap px-3 py-3.5">
                                    <span id="kepsek-persetujuan-bantuan-status-{{ $item->id }}" class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-bold {{ $badge['class'] }}">
                                        {{ $badge['label'] }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap py-3.5 pl-3 pr-5 text-right sm:pr-6">
                                    <a
                                        id="kepsek-persetujuan-bantuan-btn-show-{{ $item->id }}"
                                        href="{{ route('kepala-sekolah.persetujuan.bantuan.show', $item) }}"
                                        class="inline-flex items-center rounded-full border border-[#2C343C] bg-white px-3.5 py-1.5 text-[11px] font-extrabold text-[#1E252B] transition hover:bg-[#232F3A] hover:text-white"
                                    >
                                        Tinjau &rarr;
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr id="kepsek-persetujuan-bantuan-empty-row">
                                <td colspan="7" class="px-6 py-10 text-center text-sm text-[#7C7A72]">
                                    Tidak ada pengajuan bantuan pada filter ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($donationRequests->hasPages())
                <div id="kepsek-persetujuan-bantuan-pagination" class="border-t border-[#EFE8D8] bg-white px-5 py-4 sm:px-6">
                    {{ $donationRequests->links() }}
                </div>
            @endif
            @endif
        </section>
    </div>
@endsection
