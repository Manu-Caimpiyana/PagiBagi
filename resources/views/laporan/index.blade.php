@extends('layouts.app')

@section('title', 'Rekap Keuangan & Ekspor Excel — Pagi Berbagi')

@section('header_hero')
    <div id="laporan-hero" class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p id="laporan-eyebrow" class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#E8F2FC]">
                LAPORAN &amp; ARSIP RESMI
            </p>
            <h1 id="laporan-heading" class="mt-1 text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                Rekap Keuangan &amp; Ekspor Excel
            </h1>
            <p id="laporan-subtitle" class="mt-1.5 text-sm text-[#E8F2FC]">
                Menampilkan hanya setoran terverifikasi dan pengeluaran yang disetujui Kepala Sekolah.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a
                id="laporan-btn-export-tab"
                href="{{ route('laporan.export', array_merge($filters, ['type' => $activeType])) }}"
                class="inline-flex items-center gap-1.5 rounded-full bg-[#E87B5A] px-5 py-2.5 text-xs font-bold text-white shadow-xs transition hover:bg-[#D66A4A]"
            >
                <span>Unduh Excel Tab Ini (.xlsx)</span>
            </a>
            <a
                id="laporan-btn-export-all"
                href="{{ route('laporan.export', array_merge($filters, ['type' => 'semua'])) }}"
                class="inline-flex items-center gap-1.5 rounded-full bg-[#232F3A] px-5 py-2.5 text-xs font-bold text-white shadow-xs transition hover:bg-[#161F27]"
            >
                <span>Unduh Paket Lengkap 4 Sheet (.xlsx)</span>
            </a>
        </div>
    </div>
@endsection

@section('content')
    @php
        $tabs = [
            'setoran' => 'Rekap Setoran',
            'siswa' => 'Rekap per Siswa',
            'pengeluaran' => 'Rekap Pengeluaran',
            'saldo' => 'Saldo Dana',
        ];
    @endphp

    <div id="laporan-content" class="space-y-6">
        {{-- Kartu Ringkasan Total (Tactile Notebook) --}}
        <section id="laporan-summary-section" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @if ($activeType === 'setoran')
                <div id="laporan-card-setoran-count" class="pb-notebook-card p-5">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Setoran Terverifikasi</p>
                    <p id="laporan-card-setoran-count-value" class="tabular-nums mt-1.5 text-2xl font-extrabold text-[#1E252B]">{{ $report['totals']['count'] }}</p>
                </div>
                <div id="laporan-card-setoran-total" class="pb-notebook-card p-5 sm:col-span-2 lg:col-span-3">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Total Dana Masuk Terverifikasi</p>
                    <p id="laporan-card-setoran-total-value" class="tabular-nums mt-1.5 text-2xl font-extrabold text-[#4E6330]">
                        Rp {{ number_format($report['totals']['verified_total'], 0, ',', '.') }}
                    </p>
                </div>
            @elseif ($activeType === 'siswa')
                <div id="laporan-card-siswa-count" class="pb-notebook-card p-5">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Siswa Tercatat</p>
                    <p id="laporan-card-siswa-count-value" class="tabular-nums mt-1.5 text-2xl font-extrabold text-[#1E252B]">{{ $report['totals']['student_count'] }}</p>
                </div>
                <div id="laporan-card-siswa-contributing" class="pb-notebook-card p-5">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Siswa Berinfak (&gt; 0)</p>
                    <p id="laporan-card-siswa-contributing-value" class="tabular-nums mt-1.5 text-2xl font-extrabold text-[#1E252B]">{{ $report['totals']['contributing_count'] }}</p>
                </div>
                <div id="laporan-card-siswa-total" class="pb-notebook-card p-5 sm:col-span-2">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Total Kontribusi Siswa</p>
                    <p id="laporan-card-siswa-total-value" class="tabular-nums mt-1.5 text-2xl font-extrabold text-[#4E6330]">
                        Rp {{ number_format($report['totals']['total_amount'], 0, ',', '.') }}
                    </p>
                </div>
            @elseif ($activeType === 'pengeluaran')
                <div id="laporan-card-pengeluaran-count" class="pb-notebook-card p-5">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Pengeluaran Disetujui</p>
                    <p id="laporan-card-pengeluaran-count-value" class="tabular-nums mt-1.5 text-2xl font-extrabold text-[#1E252B]">{{ $report['totals']['count'] }}</p>
                </div>
                <div id="laporan-card-pengeluaran-total" class="pb-notebook-card p-5 sm:col-span-2 lg:col-span-3">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Total Pengeluaran Resmi</p>
                    <p id="laporan-card-pengeluaran-total-value" class="tabular-nums mt-1.5 text-2xl font-extrabold text-[#A84628]">
                        Rp {{ number_format($report['totals']['total_amount'], 0, ',', '.') }}
                    </p>
                </div>
            @else
                <div id="laporan-card-saldo-opening" class="pb-notebook-card p-5">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Saldo Awal</p>
                    <p id="laporan-card-saldo-opening-value" class="tabular-nums mt-1.5 text-xl font-extrabold text-[#1E252B]">Rp {{ number_format($report['totals']['opening_balance'], 0, ',', '.') }}</p>
                </div>
                <div id="laporan-card-saldo-in" class="pb-notebook-card p-5">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Masuk Periode</p>
                    <p id="laporan-card-saldo-in-value" class="tabular-nums mt-1.5 text-xl font-extrabold text-[#4E6330]">+Rp {{ number_format($report['totals']['period_in'], 0, ',', '.') }}</p>
                </div>
                <div id="laporan-card-saldo-out" class="pb-notebook-card p-5">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Keluar Periode</p>
                    <p id="laporan-card-saldo-out-value" class="tabular-nums mt-1.5 text-xl font-extrabold text-[#A84628]">-Rp {{ number_format($report['totals']['period_out'], 0, ',', '.') }}</p>
                </div>
                <div id="laporan-card-saldo-closing" class="pb-notebook-card p-5">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Saldo Akhir</p>
                    <p id="laporan-card-saldo-closing-value" class="tabular-nums mt-1.5 text-xl font-extrabold text-[#1E252B]">Rp {{ number_format($report['totals']['closing_balance'], 0, ',', '.') }}</p>
                </div>
            @endif
        </section>

        {{-- Panel Utama: Tabs, Filter Dinamis, & Tabel Editorial --}}
        <section id="laporan-main-section" class="pb-notebook-card overflow-hidden">
            {{-- Tab 4 Jenis Laporan --}}
            <div id="laporan-tabs" class="flex flex-wrap items-center gap-6 border-b border-[#EFE8D8] bg-[#FAF3E5] px-5 pt-4 text-xs font-bold sm:px-6">
                @foreach ($tabs as $tabKey => $tabLabel)
                    <a
                        id="laporan-tab-{{ $tabKey }}"
                        href="{{ route('laporan.index', array_merge($filters, ['type' => $tabKey])) }}"
                        class="border-b-2 pb-3 transition {{ $activeType === $tabKey ? 'border-[#1E252B] text-[#1E252B]' : 'border-transparent text-[#7C7A72] hover:text-[#1E252B]' }}"
                    >
                        {{ $tabLabel }}
                    </a>
                @endforeach
            </div>

            {{-- Filter Dinamis --}}
            <form id="laporan-filter-form" method="GET" action="{{ route('laporan.index') }}" class="grid gap-3 border-b border-[#DDD5C7] bg-white px-5 py-4 sm:grid-cols-2 lg:grid-cols-5 lg:items-end sm:px-6">
                <input id="laporan-input-type" type="hidden" name="type" value="{{ $activeType }}">

                <div>
                    <label for="date-from" class="block text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Dari Tanggal</label>
                    <input id="date-from" type="date" name="date_from" value="{{ $filters['date_from'] }}" class="tabular-nums mt-1 w-full rounded-xl border border-[#D5CEC0] bg-[#FAF5EB]/60 px-3 py-2 text-xs font-semibold text-[#1E252B]">
                </div>

                <div>
                    <label for="date-to" class="block text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Sampai Tanggal</label>
                    <input id="date-to" type="date" name="date_to" value="{{ $filters['date_to'] }}" class="tabular-nums mt-1 w-full rounded-xl border border-[#D5CEC0] bg-[#FAF5EB]/60 px-3 py-2 text-xs font-semibold text-[#1E252B]">
                </div>

                @if (in_array($activeType, ['setoran', 'siswa'], true))
                    <div>
                        <label for="rombel-id" class="block text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Rombel</label>
                        <select id="rombel-id" name="rombel_id" class="mt-1 w-full rounded-xl border border-[#D5CEC0] bg-[#FAF5EB]/60 px-3 py-2 text-xs font-semibold text-[#1E252B]">
                            <option value="">Semua Rombel</option>
                            @foreach ($rombels as $rombel)
                                <option value="{{ $rombel->id }}" @selected($filters['rombel_id'] === $rombel->id)>{{ $rombel->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                @if ($activeType === 'siswa')
                    <div>
                        <label for="rayon-id" class="block text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Rayon</label>
                        <select id="rayon-id" name="rayon_id" class="mt-1 w-full rounded-xl border border-[#D5CEC0] bg-[#FAF5EB]/60 px-3 py-2 text-xs font-semibold text-[#1E252B]">
                            <option value="">Semua Rayon</option>
                            @foreach ($rayons as $rayon)
                                <option value="{{ $rayon->id }}" @selected($filters['rayon_id'] === $rayon->id)>{{ $rayon->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                @if (in_array($activeType, ['setoran', 'siswa', 'pengeluaran'], true))
                    <div>
                        <label for="fund-id" class="block text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Dana</label>
                        <select id="fund-id" name="fund_id" class="mt-1 w-full rounded-xl border border-[#D5CEC0] bg-[#FAF5EB]/60 px-3 py-2 text-xs font-semibold text-[#1E252B]">
                            <option value="">Semua Dana</option>
                            @foreach ($funds as $fund)
                                <option value="{{ $fund->id }}" @selected($filters['fund_id'] === $fund->id)>{{ $fund->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                @if ($activeType === 'pengeluaran')
                    <div>
                        <label for="purpose-type" class="block text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Tujuan Pengeluaran</label>
                        <select id="purpose-type" name="purpose_type" class="mt-1 w-full rounded-xl border border-[#D5CEC0] bg-[#FAF5EB]/60 px-3 py-2 text-xs font-semibold text-[#1E252B]">
                            <option value="">Semua Tujuan</option>
                            @foreach (['bantuan_siswa' => 'Bantuan Siswa', 'bantuan_warga' => 'Bantuan Warga', 'kegiatan' => 'Kegiatan', 'pembangunan_masjid' => 'Pembangunan Masjid', 'operasional' => 'Operasional', 'lainnya' => 'Lainnya'] as $pKey => $pLabel)
                                <option value="{{ $pKey }}" @selected($filters['purpose_type'] === $pKey)>{{ $pLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="flex items-center gap-2">
                    <button id="laporan-btn-apply" type="submit" class="cursor-pointer rounded-full bg-[#232F3A] px-4 py-2 text-xs font-bold text-white transition hover:bg-[#161F27]">
                        Terapkan
                    </button>
                    <a id="laporan-btn-reset" href="{{ route('laporan.index', ['type' => $activeType]) }}" class="rounded-full border border-[#DDD5C7] bg-white px-4 py-2 text-xs font-bold text-[#4E565E] transition hover:bg-[#FAF5EB]">
                        Reset
                    </a>
                </div>
            </form>

            {{-- Tabel Pratinjau Sesuai Tab Aktif (Yajra DataTables) --}}
            @include("laporan.partials.table-{$activeType}", ['report' => $report])
        </section>
    </div>
@endsection

@push('scripts')
<script>
    window.pbOnDtReady(function () {
        const activeType = @json($activeType);
        const ajaxUrl = @json(route('laporan.index'));
        const baseFilters = @json($filters);

        const ajaxConfig = {
            url: ajaxUrl,
            data: function (d) {
                d.type = activeType;
                d.date_from = baseFilters.date_from || '';
                d.date_to = baseFilters.date_to || '';
                if (baseFilters.rombel_id) d.rombel_id = baseFilters.rombel_id;
                if (baseFilters.rayon_id) d.rayon_id = baseFilters.rayon_id;
                if (baseFilters.fund_id) d.fund_id = baseFilters.fund_id;
                if (baseFilters.purpose_type) d.purpose_type = baseFilters.purpose_type;
            },
        };

        if (activeType === 'setoran') {
            window.initPagiBagiDataTable('#laporan-setoran-table', {
                ajax: ajaxConfig,
                pageLength: 15,
                order: [[1, 'asc']],
                columns: [
                    { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false, className: 'tabular-nums py-3 pl-5 pr-3 font-semibold text-[#7C7A72] sm:pl-6' },
                    { data: 'collection_date_display', name: 'collection_date', className: 'px-3 py-3 whitespace-nowrap' },
                    { data: 'rombel_display', name: 'rombel_name', className: 'px-3 py-3' },
                    { data: 'verifier_name', name: 'verifier_name', className: 'px-3 py-3' },
                    { data: 'breakdown_summary', name: 'breakdown_summary', orderable: false, className: 'px-3 py-3' },
                    { data: 'digital_total_display', name: 'digital_total', className: 'px-3 py-3 text-right whitespace-nowrap' },
                    { data: 'verified_total_display', name: 'verified_total', className: 'py-3 pl-3 pr-5 text-right whitespace-nowrap sm:pr-6' },
                ],
                language: {
                    emptyTable: 'Tidak ada setoran terverifikasi pada periode dan filter ini.',
                    zeroRecords: 'Tidak ada setoran terverifikasi pada periode dan filter ini.',
                    searchPlaceholder: 'Cari rombel atau verifikator...',
                },
            });
        } else if (activeType === 'siswa') {
            window.initPagiBagiDataTable('#laporan-siswa-table', {
                ajax: ajaxConfig,
                pageLength: 25,
                order: [[2, 'asc']],
                columns: [
                    { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false, className: 'tabular-nums py-3 pl-5 pr-3 font-semibold text-[#7C7A72] sm:pl-6' },
                    { data: 'nis', name: 'nis', className: 'px-3 py-3 whitespace-nowrap' },
                    { data: 'name', name: 'name', className: 'px-3 py-3' },
                    { data: 'rombel_rayon', name: 'rombel_name', className: 'px-3 py-3' },
                    { data: 'account_status', name: 'account_status', className: 'px-3 py-3 whitespace-nowrap' },
                    { data: 'submission_count_display', name: 'submission_count', className: 'px-3 py-3 text-right whitespace-nowrap' },
                    { data: 'total_amount_display', name: 'total_amount', className: 'py-3 pl-3 pr-5 text-right whitespace-nowrap sm:pr-6' },
                ],
                language: {
                    emptyTable: 'Tidak ada data siswa pada filter ini.',
                    zeroRecords: 'Tidak ada data siswa pada filter ini.',
                    searchPlaceholder: 'Cari NIS, nama siswa, rombel...',
                },
            });
        } else if (activeType === 'pengeluaran') {
            window.initPagiBagiDataTable('#laporan-pengeluaran-table', {
                ajax: ajaxConfig,
                pageLength: 15,
                order: [[1, 'asc']],
                columns: [
                    { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false, className: 'tabular-nums py-3 pl-5 pr-3 font-semibold text-[#7C7A72] sm:pl-6' },
                    { data: 'expense_date_display', name: 'expense_date', className: 'px-3 py-3 whitespace-nowrap' },
                    { data: 'receipt_number', name: 'receipt_number', className: 'px-3 py-3 whitespace-nowrap' },
                    { data: 'title_purpose', name: 'title', className: 'px-3 py-3' },
                    { data: 'fund_name', name: 'fund_name', className: 'px-3 py-3' },
                    { data: 'beneficiary_name', name: 'beneficiary_name', className: 'px-3 py-3' },
                    { data: 'total_amount_display', name: 'total_amount', className: 'py-3 pl-3 pr-5 text-right whitespace-nowrap sm:pr-6' },
                ],
                language: {
                    emptyTable: 'Tidak ada pengeluaran disetujui pada periode dan filter ini.',
                    zeroRecords: 'Tidak ada pengeluaran disetujui pada periode dan filter ini.',
                    searchPlaceholder: 'Cari judul, nota, dana, penerima...',
                },
            });
        } else {
            window.initPagiBagiDataTable('#laporan-saldo-table', {
                ajax: ajaxConfig,
                pageLength: 10,
                order: [[1, 'asc']],
                columns: [
                    { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false, className: 'tabular-nums py-3 pl-5 pr-3 font-semibold text-[#7C7A72] sm:pl-6' },
                    { data: 'fund_code', name: 'fund_code', className: 'px-3 py-3 whitespace-nowrap' },
                    { data: 'fund_name', name: 'fund_name', className: 'px-3 py-3' },
                    { data: 'opening_balance_display', name: 'opening_balance', className: 'px-3 py-3 text-right whitespace-nowrap' },
                    { data: 'period_in_display', name: 'period_in', className: 'px-3 py-3 text-right whitespace-nowrap' },
                    { data: 'period_out_display', name: 'period_out', className: 'px-3 py-3 text-right whitespace-nowrap' },
                    { data: 'closing_balance_display', name: 'closing_balance', className: 'py-3 pl-3 pr-5 text-right whitespace-nowrap sm:pr-6' },
                ],
                language: {
                    emptyTable: 'Tidak ada data dana.',
                    zeroRecords: 'Tidak ada data dana.',
                    searchPlaceholder: 'Cari kode atau nama dana...',
                },
            });
        }
    });
</script>
@endpush
