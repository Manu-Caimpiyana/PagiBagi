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
                <tbody id="siswa-bantuan-tbody" class="divide-y divide-[#DDD5C7]">
                    @forelse ($requests as $item)
                        @php
                            $badge = $statusBadges[$item->status] ?? $statusBadges['pending_guru'];
                        @endphp
                        <tr id="siswa-bantuan-row-{{ $item->id }}">
                            <td class="tabular-nums whitespace-nowrap py-3.5 pl-6 pr-3 font-mono font-bold text-[#1E252B]">
                                <a id="siswa-bantuan-link-ticket-{{ $item->id }}" href="{{ route('bantuan.track', ['ticket_code' => $item->ticket_code]) }}" class="text-[#4A80B0] hover:underline">
                                    {{ $item->ticket_code }}
                                </a>
                            </td>
                            <td class="tabular-nums whitespace-nowrap px-3 py-3.5 text-[#4E565E]">
                                {{ $item->created_at?->translatedFormat('d M Y') }}
                            </td>
                            <td class="px-3 py-3.5 font-bold text-[#1E252B]">{{ $item->title }}</td>
                            <td class="tabular-nums px-3 py-3.5 text-right font-bold text-[#1E252B]">
                                Rp {{ number_format($item->amount_requested, 0, ',', '.') }}
                            </td>
                            <td class="px-3 py-3.5">
                                <span id="siswa-bantuan-status-badge-{{ $item->id }}" class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-bold {{ $badge['class'] }}">
                                    {{ $badge['label'] }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap py-3.5 pl-3 pr-6 text-right">
                                <a id="siswa-bantuan-link-document-{{ $item->id }}" href="{{ route('bantuan.document', $item) }}" target="_blank" class="mr-2 text-[11px] font-bold text-[#4E565E] hover:underline">
                                    Dokumen
                                </a>
                                @if ($item->status === 'pending_guru')
                                    <form id="siswa-bantuan-form-cancel-{{ $item->id }}" method="POST" action="{{ route('siswa.bantuan.cancel', $item) }}" onsubmit="return confirm('Batalkan pengajuan bantuan ini?');" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button id="siswa-bantuan-btn-cancel-{{ $item->id }}" type="submit" class="cursor-pointer rounded-full border border-[#F2C2B0] bg-[#FCEAE3] px-3 py-1 text-[11px] font-bold text-[#A84628] hover:bg-[#F8D8CB]">
                                            Batalkan
                                        </button>
                                    </form>
                                @else
                                    <a id="siswa-bantuan-link-track-{{ $item->id }}" href="{{ route('bantuan.track', ['ticket_code' => $item->ticket_code]) }}" class="text-[11px] font-bold text-[#4A80B0] hover:underline">
                                        Lacak &rarr;
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr id="siswa-bantuan-empty-row">
                            <td colspan="6" class="py-10 text-center text-xs text-[#7C7A72]">
                                Anda belum memiliki pengajuan bantuan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($requests->hasPages())
            <div id="siswa-bantuan-pagination" class="border-t border-[#EFE8D8] px-6 py-4">
                {{ $requests->links() }}
            </div>
        @endif
    </section>
@endsection
