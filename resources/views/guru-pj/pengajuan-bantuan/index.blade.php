@extends('layouts.app')

@section('title', 'Pemeriksaan Pengajuan Bantuan — Pagi Berbagi')

@section('header_hero')
    <div id="guru-bantuan-hero" class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p id="guru-bantuan-eyebrow" class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#E8F2FC]">
                PEMERIKSAAN BANTUAN
            </p>
            <h1 id="guru-bantuan-heading" class="mt-1 text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                Pemeriksaan Pengajuan Bantuan
            </h1>
            <p id="guru-bantuan-subtitle" class="mt-1.5 text-sm text-[#E8F2FC]">
                Tinjau kelayakan permohonan bantuan dari siswa, warga sekolah, dan warga sekitar sebelum diteruskan ke Kepala Sekolah.
            </p>
        </div>

        <span id="guru-bantuan-badge-pending" class="inline-flex items-center gap-1.5 rounded-full border border-[#B9D4F1] bg-[#E7F1FC] px-3.5 py-1.5 text-xs font-extrabold text-[#346392]">
            <span id="guru-bantuan-badge-pending-count" class="tabular-nums">{{ $statusCounts['pending_guru'] }}</span>
            <span>Menunggu Pemeriksaan</span>
        </span>
    </div>
@endsection

@section('content')
    @php
        $tabs = [
            'pending_guru' => ['label' => 'Menunggu Pemeriksaan', 'count' => $statusCounts['pending_guru']],
            'pending_kepsek' => ['label' => 'Di Kepala Sekolah', 'count' => $statusCounts['pending_kepsek']],
            'approved' => ['label' => 'Disetujui', 'count' => $statusCounts['approved']],
            'disbursed' => ['label' => 'Dicairkan', 'count' => $statusCounts['disbursed']],
            'rejected' => ['label' => 'Ditolak', 'count' => $statusCounts['rejected']],
            'cancelled' => ['label' => 'Dibatalkan', 'count' => $statusCounts['cancelled']],
            'all' => ['label' => 'Semua', 'count' => $statusCounts['all']],
        ];

        $statusBadges = [
            'pending_guru' => ['label' => 'Menunggu Guru PJ', 'class' => 'border-[#B9D4F1] bg-[#E7F1FC] text-[#346392]'],
            'pending_kepsek' => ['label' => 'Menunggu Kepsek', 'class' => 'border-[#B9D4F1] bg-[#E7F1FC] text-[#346392]'],
            'approved' => ['label' => 'Disetujui', 'class' => 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330]'],
            'disbursed' => ['label' => 'Dicairkan', 'class' => 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330]'],
            'rejected' => ['label' => 'Ditolak', 'class' => 'border-[#F2C2B0] bg-[#FCEAE3] text-[#A84628]'],
            'cancelled' => ['label' => 'Dibatalkan', 'class' => 'border-[#D6CFC0] bg-[#EFE8D8] text-[#5C584F]'],
        ];

        $typeLabels = [
            'siswa' => 'Siswa',
            'warga_sekolah' => 'Warga Sekolah',
            'warga_sekitar' => 'Warga Sekitar',
        ];
    @endphp

    <div id="guru-bantuan-content" class="space-y-6">
        {{-- Baris Kartu Ringkasan --}}
        <section id="guru-bantuan-summary-section" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div id="guru-bantuan-card-pending-guru" class="pb-notebook-card p-5">
                <p id="guru-bantuan-card-pending-guru-label" class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Menunggu Pemeriksaan</p>
                <p id="guru-bantuan-card-pending-guru-value" class="tabular-nums mt-1.5 text-2xl font-extrabold text-[#346392]">{{ $statusCounts['pending_guru'] }}</p>
            </div>
            <div id="guru-bantuan-card-pending-kepsek" class="pb-notebook-card p-5">
                <p id="guru-bantuan-card-pending-kepsek-label" class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Diteruskan ke Kepsek</p>
                <p id="guru-bantuan-card-pending-kepsek-value" class="tabular-nums mt-1.5 text-2xl font-extrabold text-[#1E252B]">{{ $statusCounts['pending_kepsek'] }}</p>
            </div>
            <div id="guru-bantuan-card-approved" class="pb-notebook-card p-5">
                <p id="guru-bantuan-card-approved-label" class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Disetujui / Cair</p>
                <p id="guru-bantuan-card-approved-value" class="tabular-nums mt-1.5 text-2xl font-extrabold text-[#4E6330]">{{ $statusCounts['approved'] + $statusCounts['disbursed'] }}</p>
            </div>
            <div id="guru-bantuan-card-rejected" class="pb-notebook-card p-5">
                <p id="guru-bantuan-card-rejected-label" class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Ditolak</p>
                <p id="guru-bantuan-card-rejected-value" class="tabular-nums mt-1.5 text-2xl font-extrabold text-[#A84628]">{{ $statusCounts['rejected'] }}</p>
            </div>
        </section>

        {{-- Daftar Pengajuan --}}
        <section id="guru-bantuan-list-section" class="pb-notebook-card overflow-hidden">
            <div id="guru-bantuan-tabs" class="flex flex-wrap items-center gap-5 border-b border-[#EFE8D8] bg-[#FAF3E5] px-5 pt-4 text-xs font-bold sm:px-6">
                @foreach ($tabs as $key => $tab)
                    <a
                        id="guru-bantuan-tab-{{ $key }}"
                        href="{{ route('guru-pj.pengajuan-bantuan.index', ['status' => $key, 'search' => $search]) }}"
                        class="inline-flex items-center gap-1.5 border-b-2 pb-3 transition {{ $activeStatus === $key ? 'border-[#1E252B] text-[#1E252B]' : 'border-transparent text-[#7C7A72] hover:text-[#1E252B]' }}"
                    >
                        <span>{{ $tab['label'] }}</span>
                        <span id="guru-bantuan-tab-count-{{ $key }}" class="tabular-nums rounded-full border border-[#DDD5C7] bg-white px-2 py-0.5 text-[10px]">{{ $tab['count'] }}</span>
                    </a>
                @endforeach
            </div>

            <form id="guru-bantuan-filter-form" method="GET" action="{{ route('guru-pj.pengajuan-bantuan.index') }}" class="flex flex-wrap items-center justify-between gap-3 border-b border-[#DDD5C7] bg-white px-5 py-3.5 sm:px-6">
                <input id="guru-bantuan-input-status" type="hidden" name="status" value="{{ $activeStatus }}">
                <div class="flex w-full max-w-md items-center gap-2">
                    <input
                        id="guru-bantuan-input-search"
                        type="text"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Cari kode tiket, nama pemohon, atau judul..."
                        class="w-full rounded-full border border-[#D5CEC0] bg-[#FAF5EB]/60 px-4 py-2 text-xs font-semibold text-[#1E252B] outline-none focus:border-[#69A1D4] focus:bg-white"
                    >
                    <button id="guru-bantuan-btn-search" type="submit" class="cursor-pointer rounded-full bg-[#232F3A] px-4 py-2 text-xs font-bold text-white hover:bg-[#161F27]">
                        Cari
                    </button>
                </div>
            </form>

            <div class="overflow-x-auto">
                <table id="guru-bantuan-table" class="w-full min-w-[760px] border-collapse text-left text-xs">
                    <thead id="guru-bantuan-thead">
                        <tr id="guru-bantuan-thead-row" class="border-b border-[#DDD5C7] bg-white text-[11px] font-semibold uppercase tracking-[0.06em] text-[#7C7A72]">
                            <th class="py-3 pl-5 pr-3 sm:pl-6">Kode Tiket</th>
                            <th class="px-3 py-3">Pemohon &amp; Jenis</th>
                            <th class="px-3 py-3">Judul Permohonan</th>
                            <th class="px-3 py-3 text-right">Nominal Diminta</th>
                            <th class="px-3 py-3">Tanggal Masuk</th>
                            <th class="px-3 py-3">Status</th>
                            <th class="py-3 pl-3 pr-5 text-right sm:pr-6">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="guru-bantuan-tbody" class="divide-y divide-[#DDD5C7]">
                        @forelse ($requests as $item)
                            @php
                                $badge = $statusBadges[$item->status] ?? $statusBadges['pending_guru'];
                            @endphp
                            <tr id="guru-bantuan-row-{{ $item->id }}" class="hover:bg-[#FAF5EB]/45">
                                <td class="tabular-nums whitespace-nowrap py-3.5 pl-5 pr-3 font-mono font-bold text-[#1E252B] sm:pl-6">
                                    {{ $item->ticket_code }}
                                </td>
                                <td class="px-3 py-3.5">
                                    <span id="guru-bantuan-requester-name-{{ $item->id }}" class="font-bold text-[#1E252B]">{{ $item->requester_name }}</span>
                                    <span id="guru-bantuan-requester-type-{{ $item->id }}" class="block text-[11px] text-[#7C7A72]">{{ $typeLabels[$item->requester_type] ?? $item->requester_type }}</span>
                                </td>
                                <td class="px-3 py-3.5 font-semibold text-[#1E252B]">{{ $item->title }}</td>
                                <td class="tabular-nums px-3 py-3.5 text-right font-extrabold text-[#1E252B]">
                                    Rp {{ number_format($item->amount_requested, 0, ',', '.') }}
                                </td>
                                <td class="tabular-nums whitespace-nowrap px-3 py-3.5 text-[#4E565E]">
                                    {{ $item->created_at?->translatedFormat('d M Y') }}
                                </td>
                                <td class="px-3 py-3.5">
                                    <span id="guru-bantuan-status-{{ $item->id }}" class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-bold {{ $badge['class'] }}">
                                        {{ $badge['label'] }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap py-3.5 pl-3 pr-5 text-right sm:pr-6">
                                    <a id="guru-bantuan-btn-show-{{ $item->id }}" href="{{ route('guru-pj.pengajuan-bantuan.show', $item) }}" class="inline-flex items-center gap-1 rounded-full bg-[#E87B5A] px-3.5 py-1.5 text-[11px] font-bold text-white transition hover:bg-[#D66A4A]">
                                        <span>Periksa</span>
                                        <span aria-hidden="true">&rarr;</span>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr id="guru-bantuan-empty-row">
                                <td colspan="7" class="py-10 text-center text-xs text-[#7C7A72]">
                                    Tidak ada pengajuan bantuan pada filter ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($requests->hasPages())
                <div id="guru-bantuan-pagination" class="border-t border-[#EFE8D8] px-6 py-4">
                    {{ $requests->links() }}
                </div>
            @endif
        </section>
    </div>
@endsection
