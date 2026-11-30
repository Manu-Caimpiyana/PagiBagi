@extends('layouts.app')

@section('title', $expense->title . ' — Laporan Pengeluaran')

@section('header_hero')
    <div id="guru-pengeluaran-show-hero" class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p id="guru-pengeluaran-show-eyebrow" class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#E8F2FC]">
                DETAIL LAPORAN PENGELUARAN
            </p>
            <h1 id="guru-pengeluaran-show-heading" class="mt-1 text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                {{ $expense->title }}
            </h1>
            <p id="guru-pengeluaran-show-subtitle" class="mt-1.5 text-sm text-[#E8F2FC]">
                {{ $expense->fund?->name ?? '-' }} &middot;
                <span id="guru-pengeluaran-show-date" class="tabular-nums">{{ $expense->expense_date?->translatedFormat('d F Y') }}</span>
            </p>
        </div>

        <a id="guru-pengeluaran-show-btn-back" href="{{ route('guru-pj.pengeluaran.index') }}" class="inline-flex items-center gap-1.5 rounded-full bg-white px-5 py-2.5 text-sm font-bold text-[#1E252B] shadow-xs transition hover:bg-[#FAF5EB]">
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
            'approved' => ['label' => 'Disetujui Kepala Sekolah', 'class' => 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330]'],
            'rejected' => ['label' => 'Ditolak Kepala Sekolah', 'class' => 'border-[#F2C2B0] bg-[#FCEAE3] text-[#A84628]'],
            'cancelled' => ['label' => 'Dibatalkan', 'class' => 'border-[#D6CFC0] bg-[#EFE8D8] text-[#5C584F]'],
        ];
        $badge = $statusBadges[$expense->status] ?? $statusBadges['draft'];

        $purposeLabels = [
            'bantuan_siswa' => 'Bantuan Siswa',
            'bantuan_warga' => 'Bantuan Warga Sekitar',
            'kegiatan' => 'Kegiatan Sekolah',
            'pembangunan_masjid' => 'Pembangunan / Pemeliharaan Masjid',
            'operasional' => 'Operasional',
            'lainnya' => 'Lainnya',
        ];
    @endphp

    <div id="guru-pengeluaran-show-content" class="space-y-6">
        @if ($expense->status === 'rejected' && $expense->rejection_note)
            <section id="guru-pengeluaran-show-rejection-alert" class="rounded-xl border border-[#F2C2B0] bg-[#FCEAE3] px-5 py-4 text-xs text-[#A84628]">
                <p class="font-extrabold uppercase tracking-wider">Alasan Penolakan Kepala Sekolah</p>
                <p id="guru-pengeluaran-show-rejection-note" class="mt-1 whitespace-pre-line text-sm">{{ $expense->rejection_note }}</p>
            </section>
        @endif

        @if ($errors->any())
            <section id="guru-pengeluaran-show-errors" class="rounded-xl border border-[#F2C2B0] bg-[#FCEAE3] px-5 py-4 text-xs text-[#A84628]" role="alert">
                <ul class="list-disc space-y-1 pl-4">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </section>
        @endif

        <div class="grid gap-6 lg:grid-cols-12">
            {{-- Kiri: Metadata & Rincian Barang --}}
            <div class="space-y-6 lg:col-span-8">
                <section id="guru-pengeluaran-show-info-section" class="pb-notebook-card overflow-hidden">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#EFE8D8] bg-[#FAF3E5] px-6 py-4">
                        <h2 id="guru-pengeluaran-show-info-heading" class="text-sm font-extrabold text-[#1E252B]">Informasi Pengeluaran</h2>
                        <span id="guru-pengeluaran-show-status-badge" class="inline-flex rounded-full border px-3 py-1 text-xs font-bold {{ $badge['class'] }}">
                            {{ $badge['label'] }}
                        </span>
                    </div>

                    <div class="space-y-4 p-6 text-xs">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Dana Sumber</p>
                                <p id="guru-pengeluaran-show-fund-name" class="mt-1 font-extrabold text-[#1E252B]">{{ $expense->fund?->name ?? '-' }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Kategori Tujuan</p>
                                <p id="guru-pengeluaran-show-purpose" class="mt-1 font-bold text-[#1E252B]">{{ $purposeLabels[$expense->purpose_type] ?? $expense->purpose_type }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Penerima Manfaat</p>
                                <p id="guru-pengeluaran-show-beneficiary" class="mt-1 font-bold text-[#1E252B]">{{ $expense->beneficiary_name }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Visibilitas Transparansi</p>
                                <p id="guru-pengeluaran-show-visibility" class="mt-1 font-bold text-[#1E252B]">{{ $expense->is_public ? 'Publik (Tampil di Transparansi)' : 'Internal Sekolah' }}</p>
                            </div>
                            @if ($expense->donationRequest)
                                <div class="sm:col-span-2">
                                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Tautan Pengajuan Bantuan</p>
                                    <p class="tabular-nums mt-1 font-mono font-bold text-[#346392]">
                                        <a id="guru-pengeluaran-show-link-request" href="{{ route('guru-pj.pengajuan-bantuan.show', $expense->donationRequest) }}" class="underline">
                                            {{ $expense->donationRequest->ticket_code }} — {{ $expense->donationRequest->title }}
                                        </a>
                                    </p>
                                </div>
                            @endif
                        </div>

                        @if ($expense->description)
                            <div class="border-t border-[#EFE8D8] pt-4">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Keterangan</p>
                                <p id="guru-pengeluaran-show-description" class="mt-1 whitespace-pre-line text-sm text-[#4E565E]">{{ $expense->description }}</p>
                            </div>
                        @endif
                    </div>
                </section>

                <section id="guru-pengeluaran-show-items-section" class="pb-notebook-card overflow-hidden">
                    <div class="border-b border-[#EFE8D8] bg-[#FAF3E5] px-6 py-4">
                        <h2 id="guru-pengeluaran-show-items-heading" class="text-sm font-extrabold text-[#1E252B]">Rincian Barang</h2>
                    </div>

                    <div class="overflow-x-auto">
                        <table id="guru-pengeluaran-show-items-table" class="w-full border-collapse text-left text-xs">
                            <thead id="guru-pengeluaran-show-items-thead">
                                <tr id="guru-pengeluaran-show-items-thead-row" class="border-b border-[#DDD5C7] bg-white text-[11px] font-semibold uppercase tracking-wider text-[#7C7A72]">
                                    <th class="py-3 pl-6 pr-3">Nama Barang / Keperluan</th>
                                    <th class="px-3 py-3 text-right">Jumlah</th>
                                    <th class="px-3 py-3 text-right">Harga Satuan</th>
                                    <th class="py-3 pl-3 pr-6 text-right">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody id="guru-pengeluaran-show-items-tbody" class="divide-y divide-[#DDD5C7]">
                                @foreach ($expense->items as $item)
                                    <tr id="guru-pengeluaran-show-item-row-{{ $item->id }}">
                                        <td class="py-3 pl-6 pr-3 font-semibold text-[#1E252B]">{{ $item->name }}</td>
                                        <td class="tabular-nums px-3 py-3 text-right text-[#4E565E]">{{ $item->quantity }}</td>
                                        <td class="tabular-nums px-3 py-3 text-right text-[#4E565E]">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                                        <td class="tabular-nums py-3 pl-3 pr-6 text-right font-bold text-[#1E252B]">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr id="guru-pengeluaran-show-items-total-row" class="border-t-2 border-[#DDD5C7] bg-[#FAF5EB]">
                                    <td colspan="3" class="py-3.5 pl-6 pr-3 text-right text-xs font-extrabold uppercase tracking-wider text-[#1E252B]">Total Pengeluaran</td>
                                    <td id="guru-pengeluaran-show-total-amount" class="tabular-nums py-3.5 pl-3 pr-6 text-right text-base font-extrabold text-[#E87B5A]">
                                        Rp {{ number_format($expense->total_amount, 0, ',', '.') }}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </section>
            </div>

            {{-- Kanan: Bukti & Aksi --}}
            <div class="space-y-6 lg:col-span-4">
                <section id="guru-pengeluaran-show-actions-section" class="pb-notebook-card overflow-hidden">
                    <div class="border-b border-[#EFE8D8] bg-[#FAF3E5] px-5 py-4">
                        <h2 id="guru-pengeluaran-show-actions-heading" class="text-sm font-extrabold text-[#1E252B]">Bukti &amp; Tindakan</h2>
                    </div>

                    <div class="space-y-4 p-5 text-xs">
                        <div id="guru-pengeluaran-show-proof-card" class="rounded-xl border border-[#DDD5C7] bg-[#FAF5EB]/70 p-4">
                            <p class="font-bold text-[#1E252B]">Foto / Dokumen Bukti</p>
                            @if ($expense->proof_path)
                                <p class="mt-1 text-[11px] text-[#4E6330]">Bukti telah diunggah.</p>
                                <a id="guru-pengeluaran-show-btn-proof" href="{{ asset('storage/'.$expense->proof_path) }}" target="_blank" class="mt-2.5 inline-flex rounded-full bg-[#232F3A] px-4 py-1.5 text-[11px] font-bold text-white transition hover:bg-[#161F27]">
                                    Buka / Unduh Bukti &rarr;
                                </a>
                            @else
                                <p id="guru-pengeluaran-show-no-proof" class="mt-1 text-[11px] text-[#A84628]">Belum ada bukti diunggah. Wajib diisi sebelum diajukan.</p>
                            @endif
                        </div>

                        @if ($expense->status === 'approved')
                            <div id="guru-pengeluaran-show-approved-card" class="space-y-3 rounded-xl border border-[#C5D6B0] bg-[#EDF3E4] p-4 text-[#4E6330]">
                                <div>
                                    <p class="font-extrabold">Laporan Disetujui</p>
                                    <p id="guru-pengeluaran-show-receipt-number" class="tabular-nums mt-1 font-mono text-[11px]">No. Nota: {{ $expense->receipt_number ?? '-' }}</p>
                                </div>
                                <div class="flex flex-col gap-2">
                                    <a id="guru-pengeluaran-show-btn-download-nota" href="{{ route('pengeluaran.nota-pdf', $expense) }}" class="block w-full rounded-full bg-[#E87B5A] px-4 py-2 text-center text-xs font-extrabold text-white transition hover:bg-[#D66A4A]">
                                        Unduh Nota PDF
                                    </a>
                                    <a id="guru-pengeluaran-show-btn-preview-nota" href="{{ route('pengeluaran.nota-pdf', ['expense' => $expense, 'mode' => 'preview']) }}" target="_blank" class="block w-full rounded-full border border-[#2C343C] bg-white px-4 py-2 text-center text-xs font-extrabold text-[#1E252B] transition hover:bg-[#FAF5EB]">
                                        Pratinjau / Cetak
                                    </a>
                                </div>
                            </div>
                        @endif

                        @if (in_array($expense->status, ['draft', 'rejected'], true))
                            <div id="guru-pengeluaran-show-draft-actions" class="space-y-2.5 border-t border-[#EFE8D8] pt-4">
                                <p class="text-[11px] text-[#7C7A72]">
                                    Saldo dana tersedia:
                                    <strong id="guru-pengeluaran-show-available-balance" class="tabular-nums text-[#4E6330]">Rp {{ number_format($availableBalance, 0, ',', '.') }}</strong>
                                </p>

                                <form id="guru-pengeluaran-show-form-submit" method="POST" action="{{ route('guru-pj.pengeluaran.submit', $expense) }}">
                                    @csrf
                                    <button id="guru-pengeluaran-show-btn-submit" type="submit" class="w-full cursor-pointer rounded-full bg-[#E87B5A] px-5 py-2.5 text-xs font-extrabold text-white transition hover:bg-[#D66A4A]">
                                        Ajukan Persetujuan Kepala Sekolah
                                    </button>
                                </form>

                                <a id="guru-pengeluaran-show-btn-edit" href="{{ route('guru-pj.pengeluaran.edit', $expense) }}" class="block w-full rounded-full border border-[#2C343C] bg-white px-5 py-2.5 text-center text-xs font-extrabold text-[#1E252B] transition hover:bg-[#FAF5EB]">
                                    Edit Laporan
                                </a>

                                <form id="guru-pengeluaran-show-form-cancel" method="POST" action="{{ route('guru-pj.pengeluaran.cancel', $expense) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button id="guru-pengeluaran-show-btn-cancel" type="submit" class="w-full cursor-pointer rounded-full border border-[#F2C2B0] bg-[#FCEAE3] px-5 py-2.5 text-xs font-extrabold text-[#A84628] transition hover:bg-[#F8D8CC]">
                                        Batalkan Laporan
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>
                </section>
            </div>
        </div>
    </div>
@endsection
