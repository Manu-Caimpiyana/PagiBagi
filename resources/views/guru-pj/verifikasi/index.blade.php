@extends('layouts.app')

@section('title', 'Verifikasi Setoran Mingguan — Pagi Berbagi')

@section('nav_links')
    <a id="verifikasi-nav-verifikasi" href="{{ route('guru-pj.verifikasi.index') }}" class="border-b-2 border-white pb-1 font-semibold text-white">Verifikasi Setoran</a>
    <a id="verifikasi-nav-akun" href="{{ route('guru-pj.akun.index') }}" class="text-white/85 transition hover:text-white">Kelola Akun</a>
    <a id="verifikasi-nav-rombel" href="{{ route('guru-pj.rombel.index') }}" class="text-white/85 transition hover:text-white">Rombel &amp; Rayon</a>
    <span id="verifikasi-nav-pengeluaran" class="cursor-default text-white/75" title="Hadir di US-16">Pengeluaran</span>
@endsection

@section('header_hero')
    <div id="verifikasi-hero" class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div id="verifikasi-hero-text">
            <p id="verifikasi-hero-eyebrow" class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#E8F2FC]">
                DASHBOARD GURU PJ
            </p>
            <h1 id="verifikasi-heading" class="mt-1 text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                Verifikasi Setoran Mingguan
            </h1>
            <p id="verifikasi-hero-subtitle" class="mt-1.5 text-sm text-[#E8F2FC]">
                Pantau antrean setoran masuk dari sekretaris rombel, cek rombel yang belum menyetor, dan kelola verifikasi kas.
            </p>
        </div>

        <div id="verifikasi-hero-badges" class="flex flex-wrap items-center gap-2.5">
            <span id="verifikasi-hero-submitted-badge" class="inline-flex items-center gap-1.5 rounded-full border border-[#B9D4F1] bg-[#E7F1FC] px-3.5 py-1.5 text-xs font-extrabold text-[#346392]">
                <span id="verifikasi-hero-submitted-count" class="tabular-nums">{{ $statusCounts['submitted'] }}</span>
                <span>Menunggu Verifikasi</span>
            </span>
        </div>
    </div>
@endsection

@section('content')
    @php
        $statusTabs = [
            'submitted' => ['label' => 'Menunggu Verifikasi', 'count' => $statusCounts['submitted']],
            'revision_requested' => ['label' => 'Perlu Revisi', 'count' => $statusCounts['revision_requested']],
            'verified' => ['label' => 'Terverifikasi', 'count' => $statusCounts['verified']],
            'draft' => ['label' => 'Draft', 'count' => $statusCounts['draft']],
            'all' => ['label' => 'Semua Status', 'count' => $statusCounts['all']],
        ];

        $statusBadges = [
            'submitted' => ['label' => 'Menunggu Verifikasi', 'class' => 'border-[#B9D4F1] bg-[#E7F1FC] text-[#346392]'],
            'revision_requested' => ['label' => 'Perlu Revisi', 'class' => 'border-[#F2C2B0] bg-[#FCEAE3] text-[#A84628]'],
            'verified' => ['label' => 'Terverifikasi', 'class' => 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330]'],
            'draft' => ['label' => 'Draft', 'class' => 'border-[#D6CFC0] bg-[#EFE8D8] text-[#5C584F]'],
        ];

        $unsubmittedStatusLabels = [
            'not_started' => ['label' => 'Belum Membuka Setoran', 'class' => 'border-[#D6CFC0] bg-[#EFE8D8] text-[#5C584F]'],
            'draft' => ['label' => 'Masih Draft', 'class' => 'border-[#B9D4F1] bg-[#E7F1FC] text-[#346392]'],
            'revision_requested' => ['label' => 'Perlu Revisi', 'class' => 'border-[#F2C2B0] bg-[#FCEAE3] text-[#A84628]'],
        ];
    @endphp

    <div id="verifikasi-container" class="space-y-6">
        {{-- Baris Ringkasan: 3 Kartu Tactile Notebook --}}
        <section id="verifikasi-summary-section" class="grid gap-4 md:grid-cols-3">
            <div id="verifikasi-card-submitted" class="pb-notebook-card p-5">
                <div class="flex items-center justify-between gap-2">
                    <p id="verifikasi-card-submitted-label" class="text-[11px] font-bold uppercase tracking-[0.08em] text-[#7C7A72]">
                        Menunggu Verifikasi
                    </p>
                    <span id="verifikasi-card-submitted-badge" class="rounded-full border border-[#B9D4F1] bg-[#E7F1FC] px-2.5 py-0.5 text-[10px] font-bold text-[#346392]">
                        Submitted
                    </span>
                </div>
                <p id="verifikasi-card-submitted-count" class="tabular-nums mt-2 text-3xl font-extrabold text-[#1E252B]">
                    {{ $statusCounts['submitted'] }}
                </p>
                <p id="verifikasi-card-submitted-desc" class="mt-1 text-xs text-[#4E565E]">
                    Setoran siap diperiksa uang &amp; map fisiknya
                </p>
            </div>

            <div id="verifikasi-card-revision" class="pb-notebook-card p-5">
                <div class="flex items-center justify-between gap-2">
                    <p id="verifikasi-card-revision-label" class="text-[11px] font-bold uppercase tracking-[0.08em] text-[#7C7A72]">
                        Diminta Revisi
                    </p>
                    <span id="verifikasi-card-revision-badge" class="rounded-full border border-[#F2C2B0] bg-[#FCEAE3] px-2.5 py-0.5 text-[10px] font-bold text-[#A84628]">
                        Revision
                    </span>
                </div>
                <p id="verifikasi-card-revision-count" class="tabular-nums mt-2 text-3xl font-extrabold text-[#1E252B]">
                    {{ $statusCounts['revision_requested'] }}
                </p>
                <p id="verifikasi-card-revision-desc" class="mt-1 text-xs text-[#4E565E]">
                    Menunggu perbaikan &amp; kirim ulang sekretaris
                </p>
            </div>

            <div id="verifikasi-card-balance" class="pb-notebook-card p-5">
                <div class="flex items-center justify-between gap-2">
                    <p id="verifikasi-card-balance-label" class="text-[11px] font-bold uppercase tracking-[0.08em] text-[#7C7A72]">
                        Saldo Dana Terverifikasi
                    </p>
                    <span id="verifikasi-card-balance-badge" class="rounded-full border border-[#C5D6B0] bg-[#EDF3E4] px-2.5 py-0.5 text-[10px] font-bold text-[#4E6330]">
                        Aktif
                    </span>
                </div>
                <p id="verifikasi-card-balance-total" class="tabular-nums mt-2 text-2xl font-extrabold text-[#1E252B]">
                    Rp {{ number_format($totalVerifiedBalance, 0, ',', '.') }}
                </p>
                <div id="verifikasi-card-balance-funds" class="tabular-nums mt-2 space-y-0.5 border-t border-[#EFE8D8] pt-2 text-[11px] text-[#4E565E]">
                    @foreach ($fundBalances->take(2) as $item)
                        <div id="verifikasi-card-balance-fund-{{ $item['fund']->id }}" class="flex items-center justify-between">
                            <span>{{ $item['fund']->name }}</span>
                            <span id="verifikasi-card-balance-fund-amount-{{ $item['fund']->id }}" class="font-bold text-[#1E252B]">Rp {{ number_format($item['balance'], 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Daftar Setoran Masuk --}}
        <section id="verifikasi-submissions-section" class="pb-notebook-card overflow-hidden">
            {{-- Tab Status Editorial --}}
            <div id="verifikasi-tabs-wrapper" class="flex flex-wrap items-center justify-between gap-3 border-b border-[#EFE8D8] bg-[#FAF3E5] px-5 pt-4 sm:px-6">
                <div id="verifikasi-tabs" class="flex flex-wrap items-center gap-5 text-xs font-bold">
                    @foreach ($statusTabs as $tabKey => $tab)
                        @php
                            $isActive = $activeStatus === $tabKey;
                            $tabUrl = route('guru-pj.verifikasi.index', array_filter([
                                'status' => $tabKey,
                                'rombel_id' => $filters['rombel_id'],
                                'date_from' => $filters['date_from'],
                                'date_to' => $filters['date_to'],
                                'monitor_date' => $monitorDate,
                            ], fn ($v) => $v !== null && $v !== ''));
                        @endphp
                        <a
                            id="verifikasi-tab-{{ $tabKey }}"
                            href="{{ $tabUrl }}"
                            class="inline-flex items-center gap-1.5 border-b-2 pb-3 transition {{ $isActive ? 'border-[#1E252B] text-[#1E252B]' : 'border-transparent text-[#7C7A72] hover:text-[#1E252B]' }}"
                        >
                            <span>{{ $tab['label'] }}</span>
                            <span id="verifikasi-tab-count-{{ $tabKey }}" class="tabular-nums rounded-full bg-white px-2 py-0.5 text-[10px] font-extrabold text-[#4E565E] border border-[#DDD5C7]">
                                {{ $tab['count'] }}
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>

            {{-- Filter Bar (Rombel & Rentang Tanggal) --}}
            <form id="verifikasi-filter-form" method="GET" action="{{ route('guru-pj.verifikasi.index') }}" class="grid gap-3 border-b border-[#DDD5C7] bg-white px-5 py-4 sm:grid-cols-4 sm:items-end sm:px-6">
                <input id="verifikasi-filter-status" type="hidden" name="status" value="{{ $activeStatus }}">
                <input id="verifikasi-filter-monitor-date" type="hidden" name="monitor_date" value="{{ $monitorDate }}">

                <div>
                    <label for="filter-rombel" class="block text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Rombel</label>
                    <select
                        id="filter-rombel"
                        name="rombel_id"
                        class="mt-1 w-full rounded-xl border border-[#D5CEC0] bg-[#FAF5EB]/60 px-3 py-2 text-xs font-semibold text-[#1E252B] outline-none focus:border-[#69A1D4] focus:bg-white"
                    >
                        <option value="">Semua Rombel</option>
                        @foreach ($rombels as $rombel)
                            <option value="{{ $rombel->id }}" @selected((int) $filters['rombel_id'] === $rombel->id)>
                                {{ $rombel->name }} ({{ $rombel->academic_year }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filter-date-from" class="block text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Dari Tanggal</label>
                    <input
                        id="filter-date-from"
                        type="date"
                        name="date_from"
                        value="{{ $filters['date_from'] }}"
                        class="tabular-nums mt-1 w-full rounded-xl border border-[#D5CEC0] bg-[#FAF5EB]/60 px-3 py-2 text-xs font-semibold text-[#1E252B] outline-none focus:border-[#69A1D4] focus:bg-white"
                    >
                </div>

                <div>
                    <label for="filter-date-to" class="block text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Sampai Tanggal</label>
                    <input
                        id="filter-date-to"
                        type="date"
                        name="date_to"
                        value="{{ $filters['date_to'] }}"
                        class="tabular-nums mt-1 w-full rounded-xl border border-[#D5CEC0] bg-[#FAF5EB]/60 px-3 py-2 text-xs font-semibold text-[#1E252B] outline-none focus:border-[#69A1D4] focus:bg-white"
                    >
                </div>

                <div class="flex items-center gap-2">
                    <button
                        id="verifikasi-filter-submit"
                        type="submit"
                        class="cursor-pointer rounded-full bg-[#232F3A] px-4 py-2 text-xs font-bold text-white transition hover:bg-[#161F27]"
                    >
                        Terapkan
                    </button>
                    <a
                        id="verifikasi-filter-reset"
                        href="{{ route('guru-pj.verifikasi.index', ['status' => $activeStatus, 'monitor_date' => $monitorDate]) }}"
                        class="rounded-full border border-[#DDD5C7] bg-white px-4 py-2 text-xs font-bold text-[#4E565E] transition hover:bg-[#FAF5EB]"
                    >
                        Reset
                    </a>
                </div>
            </form>

            {{-- Tabel Editorial Setoran Masuk (Yajra DataTables) --}}
            <div class="overflow-x-auto">
                <table id="verifikasi-table" class="w-full min-w-[780px] border-collapse text-left">
                    <thead id="verifikasi-table-head">
                        <tr id="verifikasi-table-head-row" class="border-b border-[#DDD5C7] bg-white text-[11px] font-semibold uppercase tracking-[0.06em] text-[#7C7A72]">
                            <th class="py-3 pl-5 pr-3 sm:pl-6">Rombel</th>
                            <th class="px-3 py-3">Tanggal Jumat</th>
                            <th class="px-3 py-3">Rincian Dana (Digital / Fisik)</th>
                            <th class="px-3 py-3">Waktu Kirim</th>
                            <th class="px-3 py-3">Status</th>
                            <th class="py-3 pl-3 pr-5 text-right sm:pr-6">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="verifikasi-table-body" class="divide-y divide-[#DDD5C7] text-xs"></tbody>
                </table>
            </div>
        </section>

        {{-- Panel Pemantauan Rombel Belum Menyetor pada Jumat Terpilih --}}
        <section id="verifikasi-monitor-section" class="rounded-2xl border border-[#DDD5C7] bg-[#EFE8D8] p-5 sm:p-6">
            <div class="flex flex-col justify-between gap-4 border-b border-[#DDD5C7] pb-4 sm:flex-row sm:items-end">
                <div>
                    <p id="verifikasi-monitor-eyebrow" class="text-[11px] font-bold uppercase tracking-[0.08em] text-[#E87B5A]">
                        PEMANTAUAN MINGGUAN
                    </p>
                    <h2 id="verifikasi-monitor-heading" class="mt-0.5 text-lg font-extrabold text-[#1E252B]">
                        Rombel Belum Menyetor pada Jumat Terpilih
                    </h2>
                    <p id="verifikasi-monitor-subtitle" class="mt-1 text-xs text-[#4E565E]">
                        Menampilkan rombel yang memiliki siswa aktif namun belum berstatus <strong>Terkirim</strong> atau <strong>Terverifikasi</strong> pada
                        <strong class="tabular-nums">{{ \Carbon\Carbon::parse($monitorDate)->translatedFormat('d F Y') }}</strong>.
                    </p>
                </div>

                <form id="verifikasi-monitor-form" method="GET" action="{{ route('guru-pj.verifikasi.index') }}" class="flex items-end gap-2">
                    <input id="verifikasi-monitor-status" type="hidden" name="status" value="{{ $activeStatus }}">
                    @if ($filters['rombel_id'])
                        <input id="verifikasi-monitor-rombel-id" type="hidden" name="rombel_id" value="{{ $filters['rombel_id'] }}">
                    @endif
                    @if ($filters['date_from'])
                        <input id="verifikasi-monitor-date-from" type="hidden" name="date_from" value="{{ $filters['date_from'] }}">
                    @endif
                    @if ($filters['date_to'])
                        <input id="verifikasi-monitor-date-to" type="hidden" name="date_to" value="{{ $filters['date_to'] }}">
                    @endif

                    <div>
                        <label for="monitor-date" class="block text-[10px] font-bold uppercase tracking-wider text-[#7C7A72]">Tanggal Jumat</label>
                        <input
                            id="monitor-date"
                            type="date"
                            name="monitor_date"
                            value="{{ $monitorDate }}"
                            class="tabular-nums mt-1 rounded-xl border border-[#D5CEC0] bg-white px-3 py-1.5 text-xs font-semibold text-[#1E252B] outline-none focus:border-[#69A1D4]"
                        >
                    </div>
                    <button
                        id="verifikasi-monitor-submit"
                        type="submit"
                        class="cursor-pointer rounded-full bg-[#232F3A] px-4 py-2 text-xs font-bold text-white transition hover:bg-[#161F27]"
                    >
                        Cek Tanggal
                    </button>
                </form>
            </div>

            <div class="mt-4">
                @if ($unsubmittedRombels->isEmpty())
                    <div id="verifikasi-monitor-empty" class="rounded-xl border border-[#C5D6B0] bg-[#EDF3E4] px-4 py-3 text-xs font-bold text-[#4E6330]">
                        Seluruh rombel aktif telah mengirim atau memverifikasi setoran untuk tanggal ini.
                    </div>
                @else
                    <div class="overflow-x-auto rounded-xl border border-[#DDD5C7] bg-white">
                        <table id="verifikasi-monitor-table" class="w-full border-collapse text-left text-xs">
                            <thead id="verifikasi-monitor-table-head">
                                <tr id="verifikasi-monitor-table-head-row" class="border-b border-[#DDD5C7] text-[11px] font-semibold uppercase tracking-[0.06em] text-[#7C7A72]">
                                    <th class="py-2.5 pl-4 pr-3">Rombel</th>
                                    <th class="px-3 py-2.5">Sekretaris Rombel</th>
                                    <th class="py-2.5 pl-3 pr-4 text-right">Status Sementara</th>
                                </tr>
                            </thead>
                            <tbody id="verifikasi-monitor-table-body" class="divide-y divide-[#DDD5C7]"></tbody>
                        </table>
                    </div>
                @endif
            </div>
        </section>
    </div>
@endsection

@push('scripts')
<script>
    window.pbOnDtReady(function () {
        const ajaxUrl = @json(route('guru-pj.verifikasi.index'));
        const filterForm = document.getElementById('verifikasi-filter-form');

        const submissionsDt = window.initPagiBagiDataTable('#verifikasi-table', {
            ajax: {
                url: ajaxUrl,
                data: function (d) {
                    d.table = 'submissions';
                    d.status = document.getElementById('verifikasi-filter-status')?.value || @json($activeStatus);
                    d.rombel_id = document.getElementById('filter-rombel')?.value || '';
                    d.date_from = document.getElementById('filter-date-from')?.value || '';
                    d.date_to = document.getElementById('filter-date-to')?.value || '';
                },
            },
            order: [[1, 'desc']],
            columns: [
                { data: 'rombel_info', name: 'rombel_info', orderable: false, className: 'py-3.5 pl-5 pr-3 sm:pl-6' },
                { data: 'collection_date', name: 'collection_date', className: 'px-3 py-3.5 whitespace-nowrap' },
                { data: 'fund_breakdown', name: 'fund_breakdown', orderable: false, searchable: false, className: 'px-3 py-3.5' },
                { data: 'submitted_at', name: 'submitted_at', className: 'px-3 py-3.5 whitespace-nowrap' },
                { data: 'status', name: 'status', className: 'px-3 py-3.5' },
                { data: 'action', name: 'action', orderable: false, searchable: false, className: 'whitespace-nowrap py-3.5 pl-3 pr-5 text-right sm:pr-6' },
            ],
            language: {
                emptyTable: 'Tidak ada data setoran yang sesuai dengan filter saat ini.',
                zeroRecords: 'Tidak ada data setoran yang sesuai dengan filter saat ini.',
                searchPlaceholder: 'Cari rombel atau sekretaris...',
            },
        });

        if (filterForm && submissionsDt) {
            filterForm.addEventListener('submit', function (event) {
                event.preventDefault();
                submissionsDt.ajax.reload();
            });
        }

        if (document.getElementById('verifikasi-monitor-table')) {
            window.initPagiBagiDataTable('#verifikasi-monitor-table', {
                ajax: {
                    url: ajaxUrl,
                    data: function (d) {
                        d.table = 'monitor';
                        d.monitor_date = document.getElementById('monitor-date')?.value || @json($monitorDate);
                    },
                },
                pageLength: 10,
                order: [[0, 'asc']],
                columns: [
                    { data: 'rombel_display', name: 'rombel_name', className: 'py-3 pl-4 pr-3' },
                    { data: 'secretary_name', name: 'secretary_name', className: 'px-3 py-3 text-[#4E565E]' },
                    { data: 'status_badge', name: 'status_badge', orderable: false, searchable: false, className: 'py-3 pl-3 pr-4 text-right' },
                ],
                language: {
                    emptyTable: 'Seluruh rombel aktif telah mengirim atau memverifikasi setoran untuk tanggal ini.',
                    searchPlaceholder: 'Cari rombel atau sekretaris...',
                },
            });
        }
    });
</script>
@endpush
