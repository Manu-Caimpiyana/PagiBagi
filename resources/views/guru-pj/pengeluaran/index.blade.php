@extends('layouts.app')

@section('title', 'Laporan Pengeluaran Dana — Pagi Berbagi')

@section('header_hero')
    <div id="guru-pengeluaran-hero" class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p id="guru-pengeluaran-eyebrow" class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#E8F2FC]">
                PENGELOLAAN DANA
            </p>
            <h1 id="guru-pengeluaran-heading" class="mt-1 text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                Laporan Pengeluaran Dana
            </h1>
            <p id="guru-pengeluaran-subtitle" class="mt-1.5 text-sm text-[#E8F2FC]">
                Catat rincian penggunaan dana, unggah foto bukti, dan ajukan persetujuan pencairan ke Kepala Sekolah.
            </p>
        </div>

        <a id="guru-pengeluaran-btn-create" href="{{ route('guru-pj.pengeluaran.create') }}" class="inline-flex items-center gap-2 rounded-full bg-[#E87B5A] px-5 py-2.5 text-xs font-extrabold text-white shadow-xs transition hover:bg-[#D66A4A]">
            <span>+ Buat Laporan Pengeluaran</span>
        </a>
    </div>
@endsection

@section('content')
    @php
        $tabs = [
            'all' => ['label' => 'Semua', 'count' => $statusCounts['all']],
            'draft' => ['label' => 'Draft', 'count' => $statusCounts['draft']],
            'pending_approval' => ['label' => 'Menunggu Kepsek', 'count' => $statusCounts['pending_approval']],
            'approved' => ['label' => 'Disetujui', 'count' => $statusCounts['approved']],
            'rejected' => ['label' => 'Ditolak', 'count' => $statusCounts['rejected']],
            'cancelled' => ['label' => 'Dibatalkan', 'count' => $statusCounts['cancelled']],
        ];

        $statusBadges = [
            'draft' => ['label' => 'Draft', 'class' => 'border-[#D6CFC0] bg-[#EFE8D8] text-[#5C584F]'],
            'pending_approval' => ['label' => 'Menunggu Kepsek', 'class' => 'border-[#B9D4F1] bg-[#E7F1FC] text-[#346392]'],
            'approved' => ['label' => 'Disetujui', 'class' => 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330]'],
            'rejected' => ['label' => 'Ditolak', 'class' => 'border-[#F2C2B0] bg-[#FCEAE3] text-[#A84628]'],
            'cancelled' => ['label' => 'Dibatalkan', 'class' => 'border-[#D6CFC0] bg-[#EFE8D8] text-[#5C584F]'],
        ];

        $purposeLabels = [
            'bantuan_siswa' => 'Bantuan Siswa',
            'bantuan_warga' => 'Bantuan Warga',
            'kegiatan' => 'Kegiatan Sekolah',
            'pembangunan_masjid' => 'Pembangunan Masjid',
            'operasional' => 'Operasional',
            'lainnya' => 'Lainnya',
        ];
    @endphp

    <div id="guru-pengeluaran-content" class="space-y-6">
        {{-- Ringkasan Saldo Tersedia per Dana --}}
        <section id="guru-pengeluaran-balances-section" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($fundBalances as $item)
                <div id="guru-pengeluaran-balance-card-{{ $item['fund']->id }}" class="pb-notebook-card p-5">
                    <div class="flex items-center justify-between gap-2">
                        <p id="guru-pengeluaran-balance-name-{{ $item['fund']->id }}" class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">{{ $item['fund']->name }}</p>
                        <span id="guru-pengeluaran-balance-badge-{{ $item['fund']->id }}" class="rounded-full border border-[#DDD5C7] bg-[#FAF5EB] px-2.5 py-0.5 text-[10px] font-bold text-[#4E565E]">
                            Saldo Tersedia
                        </span>
                    </div>
                    <p id="guru-pengeluaran-balance-amount-{{ $item['fund']->id }}" class="tabular-nums mt-2 text-2xl font-extrabold text-[#4E6330]">
                        Rp {{ number_format($item['balance'], 0, ',', '.') }}
                    </p>
                </div>
            @empty
                <div id="guru-pengeluaran-balance-empty" class="pb-notebook-card p-5 sm:col-span-3">
                    <p class="text-xs text-[#7C7A72]">Belum ada dana aktif yang tercatat.</p>
                </div>
            @endforelse
        </section>

        {{-- Daftar Laporan Pengeluaran --}}
        <section id="guru-pengeluaran-list-section" class="pb-notebook-card overflow-hidden">
            <div id="guru-pengeluaran-tabs" class="flex flex-wrap items-center gap-5 border-b border-[#EFE8D8] bg-[#FAF3E5] px-5 pt-4 text-xs font-bold sm:px-6">
                @foreach ($tabs as $key => $tab)
                    <a
                        id="guru-pengeluaran-tab-{{ $key }}"
                        href="{{ route('guru-pj.pengeluaran.index', array_merge(request()->except('page'), ['status' => $key])) }}"
                        class="inline-flex items-center gap-1.5 border-b-2 pb-3 transition {{ $activeStatus === $key ? 'border-[#1E252B] text-[#1E252B]' : 'border-transparent text-[#7C7A72] hover:text-[#1E252B]' }}"
                    >
                        <span>{{ $tab['label'] }}</span>
                        <span id="guru-pengeluaran-tab-count-{{ $key }}" class="tabular-nums rounded-full border border-[#DDD5C7] bg-white px-2 py-0.5 text-[10px]">{{ $tab['count'] }}</span>
                    </a>
                @endforeach
            </div>

            <form id="guru-pengeluaran-filter-form" method="GET" action="{{ route('guru-pj.pengeluaran.index') }}" class="grid gap-3 border-b border-[#DDD5C7] bg-white px-5 py-4 sm:grid-cols-12 sm:px-6">
                <input id="guru-pengeluaran-input-status" type="hidden" name="status" value="{{ $activeStatus }}">
                <div class="sm:col-span-3">
                    <select id="guru-pengeluaran-select-fund" name="fund_id" class="w-full rounded-full border border-[#D5CEC0] bg-[#FAF5EB]/60 px-3.5 py-2 text-xs font-semibold text-[#1E252B] outline-none focus:border-[#69A1D4]">
                        <option value="">Semua Dana</option>
                        @foreach ($selectableFunds as $fund)
                            <option value="{{ $fund->id }}" @selected((int) ($filters['fund_id'] ?? 0) === $fund->id)>{{ $fund->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <input id="guru-pengeluaran-input-date-from" type="date" name="date_from" value="{{ $filters['date_from'] }}" class="w-full rounded-full border border-[#D5CEC0] bg-[#FAF5EB]/60 px-3.5 py-2 text-xs font-semibold text-[#1E252B] outline-none focus:border-[#69A1D4]">
                </div>
                <div class="sm:col-span-2">
                    <input id="guru-pengeluaran-input-date-to" type="date" name="date_to" value="{{ $filters['date_to'] }}" class="w-full rounded-full border border-[#D5CEC0] bg-[#FAF5EB]/60 px-3.5 py-2 text-xs font-semibold text-[#1E252B] outline-none focus:border-[#69A1D4]">
                </div>
                <div class="flex items-center gap-2 sm:col-span-5">
                    <input
                        id="guru-pengeluaran-input-search"
                        type="text"
                        name="search"
                        value="{{ $filters['search'] }}"
                        placeholder="Cari judul, penerima, atau nomor nota..."
                        class="w-full rounded-full border border-[#D5CEC0] bg-[#FAF5EB]/60 px-4 py-2 text-xs font-semibold text-[#1E252B] outline-none focus:border-[#69A1D4]"
                    >
                    <button id="guru-pengeluaran-btn-filter" type="submit" class="cursor-pointer rounded-full bg-[#232F3A] px-4 py-2 text-xs font-bold text-white hover:bg-[#161F27]">
                        Filter
                    </button>
                </div>
            </form>

            <div class="overflow-x-auto">
                <table id="guru-pengeluaran-table" class="w-full min-w-[820px] border-collapse text-left text-xs">
                    <thead id="guru-pengeluaran-thead">
                        <tr id="guru-pengeluaran-thead-row" class="border-b border-[#DDD5C7] bg-white text-[11px] font-semibold uppercase tracking-[0.06em] text-[#7C7A72]">
                            <th class="py-3 pl-5 pr-3 sm:pl-6">Tanggal</th>
                            <th class="px-3 py-3">Judul &amp; Penerima</th>
                            <th class="px-3 py-3">Dana &amp; Tujuan</th>
                            <th class="px-3 py-3 text-right">Total</th>
                            <th class="px-3 py-3">Status</th>
                            <th class="px-3 py-3">No. Nota</th>
                            <th class="py-3 pl-3 pr-5 text-right sm:pr-6">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="guru-pengeluaran-tbody" class="divide-y divide-[#DDD5C7]">
                        @forelse ($expenses as $item)
                            @php
                                $badge = $statusBadges[$item->status] ?? $statusBadges['draft'];
                            @endphp
                            <tr id="guru-pengeluaran-row-{{ $item->id }}" class="transition hover:bg-[#FAF5EB]/55">
                                <td class="tabular-nums whitespace-nowrap py-3.5 pl-5 pr-3 font-semibold text-[#4E565E] sm:pl-6">
                                    {{ $item->expense_date?->translatedFormat('d M Y') }}
                                </td>
                                <td class="px-3 py-3.5">
                                    <p id="guru-pengeluaran-title-{{ $item->id }}" class="font-bold text-[#1E252B]">{{ $item->title }}</p>
                                    <p id="guru-pengeluaran-beneficiary-{{ $item->id }}" class="text-[11px] text-[#7C7A72]">Penerima: {{ $item->beneficiary_name }}</p>
                                </td>
                                <td class="px-3 py-3.5">
                                    <p class="font-semibold text-[#1E252B]">{{ $item->fund?->name ?? '-' }}</p>
                                    <p class="text-[11px] text-[#7C7A72]">{{ $purposeLabels[$item->purpose_type] ?? $item->purpose_type }}</p>
                                </td>
                                <td class="tabular-nums whitespace-nowrap px-3 py-3.5 text-right font-extrabold text-[#1E252B]">
                                    Rp {{ number_format($item->total_amount, 0, ',', '.') }}
                                </td>
                                <td class="whitespace-nowrap px-3 py-3.5">
                                    <span id="guru-pengeluaran-status-{{ $item->id }}" class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-bold {{ $badge['class'] }}">
                                        {{ $badge['label'] }}
                                    </span>
                                </td>
                                <td class="tabular-nums whitespace-nowrap px-3 py-3.5 font-mono text-[11px] font-bold text-[#4E565E]">
                                    {{ $item->receipt_number ?? '-' }}
                                </td>
                                <td class="whitespace-nowrap py-3.5 pl-3 pr-5 text-right sm:pr-6">
                                    <a
                                        id="guru-pengeluaran-btn-show-{{ $item->id }}"
                                        href="{{ route('guru-pj.pengeluaran.show', $item) }}"
                                        class="inline-flex items-center rounded-full border border-[#2C343C] bg-white px-3.5 py-1.5 text-[11px] font-extrabold text-[#1E252B] transition hover:bg-[#232F3A] hover:text-white"
                                    >
                                        Detail &rarr;
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr id="guru-pengeluaran-empty-row">
                                <td colspan="7" class="px-6 py-10 text-center text-sm text-[#7C7A72]">
                                    Belum ada laporan pengeluaran pada filter ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($expenses->hasPages())
                <div id="guru-pengeluaran-pagination" class="border-t border-[#EFE8D8] bg-white px-5 py-4 sm:px-6">
                    {{ $expenses->links() }}
                </div>
            @endif
        </section>
    </div>
@endsection
