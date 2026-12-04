@extends('layouts.app')

@section('title', 'Pengajuan Bantuan Saya — Pagi Berbagi')

@section('header_hero')
    <div id="siswa-bantuan-hero" class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p id="siswa-bantuan-eyebrow" class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#E8F2FC]">
                RIWAYAT PENGAJUAN PRIBADI
            </p>
            <h1 id="siswa-bantuan-heading" class="mt-1 text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                Pengajuan Bantuan Saya
            </h1>
            <p id="siswa-bantuan-subtitle" class="mt-1.5 text-sm text-[#E8F2FC]">
                Pantau seluruh permohonan bantuan yang pernah Anda ajukan.
            </p>
        </div>

        <a id="siswa-bantuan-link-create" href="{{ route('bantuan.create') }}" class="inline-flex items-center gap-1.5 rounded-full bg-[#E87B5A] px-5 py-2.5 text-sm font-bold text-white shadow-xs transition hover:bg-[#D66A4A]">
            <span>+ Ajukan Bantuan Baru</span>
        </a>
    </div>
@endsection

@section('content')
    @php
        $statusBadges = [
            'pending_guru' => ['label' => 'Menunggu Guru PJ', 'class' => 'border-[#B9D4F1] bg-[#E7F1FC] text-[#346392]'],
            'pending_kepsek' => ['label' => 'Menunggu Kepsek', 'class' => 'border-[#B9D4F1] bg-[#E7F1FC] text-[#346392]'],
            'approved' => ['label' => 'Disetujui', 'class' => 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330]'],
            'disbursed' => ['label' => 'Disalurkan', 'class' => 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330]'],
            'rejected' => ['label' => 'Ditolak', 'class' => 'border-[#F2C2B0] bg-[#FCEAE3] text-[#A84628]'],
            'cancelled' => ['label' => 'Dibatalkan', 'class' => 'border-[#D6CFC0] bg-[#EFE8D8] text-[#5C584F]'],
        ];
    @endphp

    <section id="siswa-bantuan-list-section" class="pb-notebook-card overflow-hidden">
        <div class="overflow-x-auto">
            <table id="siswa-bantuan-table" class="w-full min-w-[680px] border-collapse text-left text-xs">
                <thead id="siswa-bantuan-thead">
                    <tr id="siswa-bantuan-header-row" class="border-b border-[#DDD5C7] bg-[#FAF3E5] text-[11px] font-semibold uppercase tracking-[0.06em] text-[#7C7A72]">
                        <th class="py-3.5 pl-6 pr-3">Kode Tiket</th>
                        <th class="px-3 py-3.5">Tanggal</th>
                        <th class="px-3 py-3.5">Judul Permohonan</th>
                        <th class="px-3 py-3.5 text-right">Nominal Diminta</th>
                        <th class="px-3 py-3.5">Status</th>
                        <th class="py-3.5 pl-3 pr-6 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody id="siswa-bantuan-tbody" class="divide-y divide-[#DDD5C7]"></tbody>
            </table>
        </div>
    </section>
@endsection

@push('scripts')
<script>
    window.pbOnDtReady(function () {
        window.initPagiBagiDataTable('#siswa-bantuan-table', {
            ajax: {
                url: @json(route('siswa.bantuan.index')),
            },
            pageLength: 10,
            order: [[1, 'desc']],
            columns: [
                { data: 'ticket_code', name: 'ticket_code', className: 'whitespace-nowrap py-3.5 pl-6 pr-3' },
                { data: 'created_at', name: 'created_at', className: 'whitespace-nowrap px-3 py-3.5' },
                { data: 'title', name: 'title', className: 'px-3 py-3.5' },
                { data: 'amount_requested', name: 'amount_requested', className: 'px-3 py-3.5 text-right whitespace-nowrap' },
                { data: 'status', name: 'status', className: 'px-3 py-3.5' },
                { data: 'action', name: 'action', orderable: false, searchable: false, className: 'whitespace-nowrap py-3.5 pl-3 pr-6 text-right' },
            ],
            language: {
                emptyTable: 'Anda belum memiliki pengajuan bantuan.',
                zeroRecords: 'Tidak ada pengajuan bantuan yang cocok.',
                searchPlaceholder: 'Cari kode tiket atau judul...',
            },
        });
    });
</script>
@endpush
