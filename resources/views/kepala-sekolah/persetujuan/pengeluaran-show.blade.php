@extends('layouts.app')

@section('title', 'Persetujuan Pengeluaran — ' . $expense->title)

@section('header_hero')
    <div id="kepsek-pengeluaran-show-hero" class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p id="kepsek-pengeluaran-show-eyebrow" class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#E8F2FC]">
                PERSETUJUAN PENGELUARAN DANA
            </p>
            <h1 id="kepsek-pengeluaran-show-heading" class="mt-1 text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                {{ $expense->title }}
            </h1>
            <p id="kepsek-pengeluaran-show-subtitle" class="mt-1.5 text-sm text-[#E8F2FC]">
                {{ $expense->fund?->name ?? '-' }} &middot;
                Diajukan oleh {{ $expense->creator?->name ?? 'Guru PJ' }} &middot;
                <span id="kepsek-pengeluaran-show-date" class="tabular-nums">{{ $expense->expense_date?->translatedFormat('d F Y') }}</span>
            </p>
        </div>

        <a id="kepsek-pengeluaran-show-btn-back" href="{{ route('kepala-sekolah.persetujuan.index', ['tab' => 'pengeluaran']) }}" class="inline-flex items-center gap-1.5 rounded-full bg-white px-5 py-2.5 text-sm font-bold text-[#1E252B] shadow-xs transition hover:bg-[#FAF5EB]">
            <span aria-hidden="true">&larr;</span>
            <span>Kembali ke Pusat Persetujuan</span>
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
        $badge = $statusBadges[$expense->status] ?? $statusBadges['pending_approval'];

        $purposeLabels = [
            'bantuan_siswa' => 'Bantuan Siswa',
            'bantuan_warga' => 'Bantuan Warga Sekitar',
            'kegiatan' => 'Kegiatan Sekolah',
            'pembangunan_masjid' => 'Pembangunan / Pemeliharaan Masjid',
            'operasional' => 'Operasional',
            'lainnya' => 'Lainnya',
        ];

        $isBalanceInsufficient = (int) $expense->total_amount > (int) $availableBalance;
    @endphp

    <div id="kepsek-pengeluaran-show-content" class="space-y-6">
        @if ($errors->any())
            <section id="kepsek-pengeluaran-show-errors" class="rounded-xl border border-[#F2C2B0] bg-[#FCEAE3] px-5 py-4 text-xs text-[#A84628]" role="alert">
                <ul class="list-disc space-y-1 pl-4">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </section>
        @endif

        <div class="grid gap-6 lg:grid-cols-12">
            {{-- Kiri (7 kolom): Metadata, Rincian Barang, & Bukti --}}
            <div class="space-y-6 lg:col-span-7">
                <section id="kepsek-pengeluaran-show-detail-section" class="pb-notebook-card overflow-hidden">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#EFE8D8] bg-[#FAF3E5] px-6 py-4">
                        <h2 id="kepsek-pengeluaran-show-detail-heading" class="text-sm font-extrabold text-[#1E252B]">Detail Laporan Pengeluaran</h2>
                        <span id="kepsek-pengeluaran-show-status-badge" class="inline-flex rounded-full border px-3 py-1 text-xs font-bold {{ $badge['class'] }}">
                            {{ $badge['label'] }}
                        </span>
                    </div>

                    <div class="space-y-4 p-6 text-xs">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Dana Sumber</p>
                                <p id="kepsek-pengeluaran-show-fund-name" class="mt-1 font-extrabold text-[#1E252B]">{{ $expense->fund?->name ?? '-' }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Kategori Tujuan</p>
                                <p id="kepsek-pengeluaran-show-purpose" class="mt-1 font-bold text-[#1E252B]">{{ $purposeLabels[$expense->purpose_type] ?? $expense->purpose_type }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Penerima Manfaat</p>
                                <p id="kepsek-pengeluaran-show-beneficiary" class="mt-1 font-bold text-[#1E252B]">{{ $expense->beneficiary_name }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Transparansi Publik</p>
                                <p id="kepsek-pengeluaran-show-visibility" class="mt-1 font-bold text-[#1E252B]">{{ $expense->is_public ? 'Tampil di Halaman Publik' : 'Internal Sekolah' }}</p>
                            </div>
                            @if ($expense->donationRequest)
                                <div class="sm:col-span-2">
                                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Tautan Pengajuan Bantuan</p>
                                    <p class="tabular-nums mt-1 font-mono font-bold text-[#346392]">
                                        <a id="kepsek-pengeluaran-show-link-request" href="{{ route('kepala-sekolah.persetujuan.bantuan.show', $expense->donationRequest) }}" class="underline">
                                            {{ $expense->donationRequest->ticket_code }} — {{ $expense->donationRequest->title }}
                                        </a>
                                    </p>
                                </div>
                            @endif
                        </div>

                        @if ($expense->description)
                            <div class="border-t border-[#EFE8D8] pt-4">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Keterangan Tambahan</p>
                                <p id="kepsek-pengeluaran-show-description" class="mt-1 whitespace-pre-line text-sm text-[#4E565E]">{{ $expense->description }}</p>
                            </div>
                        @endif

                        <div id="kepsek-pengeluaran-show-proof-card" class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[#DDD5C7] bg-[#FAF5EB]/70 px-4 py-3">
                            <div>
                                <p class="font-bold text-[#1E252B]">Foto / Dokumen Bukti</p>
                                <p class="text-[11px] text-[#7C7A72]">Lampiran bukti transaksi dari Guru PJ.</p>
                            </div>
                            @if ($expense->proof_path)
                                <a id="kepsek-pengeluaran-show-btn-proof" href="{{ asset('storage/'.$expense->proof_path) }}" target="_blank" class="rounded-full bg-[#232F3A] px-4 py-2 text-xs font-bold text-white transition hover:bg-[#161F27]">
                                    Buka / Unduh Bukti &rarr;
                                </a>
                            @else
                                <span id="kepsek-pengeluaran-show-no-proof" class="text-[11px] font-bold text-[#A84628]">Tidak ada bukti</span>
                            @endif
                        </div>
                    </div>
                </section>

                <section id="kepsek-pengeluaran-show-items-section" class="pb-notebook-card overflow-hidden">
                    <div class="border-b border-[#EFE8D8] bg-[#FAF3E5] px-6 py-4">
                        <h2 id="kepsek-pengeluaran-show-items-heading" class="text-sm font-extrabold text-[#1E252B]">Rincian Barang</h2>
                    </div>

                    <div class="overflow-x-auto">
                        <table id="kepsek-pengeluaran-show-items-table" class="w-full border-collapse text-left text-xs">
                            <thead id="kepsek-pengeluaran-show-items-thead">
                                <tr id="kepsek-pengeluaran-show-items-thead-row" class="border-b border-[#DDD5C7] bg-white text-[11px] font-semibold uppercase tracking-wider text-[#7C7A72]">
                                    <th class="py-3 pl-6 pr-3">Nama Barang / Keperluan</th>
                                    <th class="px-3 py-3 text-right">Jumlah</th>
                                    <th class="px-3 py-3 text-right">Harga Satuan</th>
                                    <th class="py-3 pl-3 pr-6 text-right">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody id="kepsek-pengeluaran-show-items-tbody" class="divide-y divide-[#DDD5C7]">
                                @foreach ($expense->items as $item)
                                    <tr id="kepsek-pengeluaran-show-item-row-{{ $item->id }}">
                                        <td class="py-3 pl-6 pr-3 font-semibold text-[#1E252B]">{{ $item->name }}</td>
                                        <td class="tabular-nums px-3 py-3 text-right text-[#4E565E]">{{ $item->quantity }}</td>
                                        <td class="tabular-nums px-3 py-3 text-right text-[#4E565E]">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                                        <td class="tabular-nums py-3 pl-3 pr-6 text-right font-bold text-[#1E252B]">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr id="kepsek-pengeluaran-show-items-total-row" class="border-t-2 border-[#DDD5C7] bg-[#FAF5EB]">
                                    <td colspan="3" class="py-3.5 pl-6 pr-3 text-right text-xs font-extrabold uppercase tracking-wider text-[#1E252B]">Total Pengeluaran</td>
                                    <td id="kepsek-pengeluaran-show-total-amount" class="tabular-nums py-3.5 pl-3 pr-6 text-right text-base font-extrabold text-[#E87B5A]">
                                        Rp {{ number_format($expense->total_amount, 0, ',', '.') }}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </section>
            </div>

            {{-- Kanan (5 kolom): Kartu Keputusan Kepala Sekolah --}}
            <div class="lg:col-span-5">
                <section id="kepsek-pengeluaran-show-decision-section" class="pb-notebook-card overflow-hidden">
                    <div class="border-b border-[#EFE8D8] bg-[#FAF3E5] px-5 py-4">
                        <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-[#E87B5A]">
                            KEPUTUSAN KEPALA SEKOLAH
                        </p>
                        <h2 id="kepsek-pengeluaran-show-decision-heading" class="text-base font-extrabold text-[#1E252B]">
                            {{ $expense->status === 'pending_approval' ? 'Pengesahan & Penerbitan Nota' : 'Ringkasan Keputusan' }}
                        </h2>
                    </div>

                    <div class="space-y-5 p-5 text-xs">
                        <div id="kepsek-pengeluaran-show-balance-box" class="space-y-2 rounded-xl border {{ $isBalanceInsufficient && $expense->status === 'pending_approval' ? 'border-[#F2C2B0] bg-[#FCEAE3] text-[#A84628]' : 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330]' }} p-4">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold">Saldo Dana Saat Ini</span>
                                <span id="kepsek-pengeluaran-show-available-balance" class="tabular-nums font-extrabold">Rp {{ number_format($availableBalance, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold">Total Pengeluaran</span>
                                <span id="kepsek-pengeluaran-show-summary-total" class="tabular-nums font-extrabold">Rp {{ number_format($expense->total_amount, 0, ',', '.') }}</span>
                            </div>
                            @if ($isBalanceInsufficient && $expense->status === 'pending_approval')
                                <p id="kepsek-pengeluaran-show-balance-warning" class="border-t border-[#F2C2B0] pt-2 text-[11px] font-bold">
                                    Saldo dana sumber tidak mencukupi. Persetujuan akan ditolak oleh sistem.
                                </p>
                            @endif
                        </div>

                        @if ($expense->status === 'pending_approval')
                            <form id="kepsek-pengeluaran-show-form-approve" method="POST" action="{{ route('kepala-sekolah.persetujuan.pengeluaran.approve', $expense) }}">
                                @csrf
                                <button
                                    id="kepsek-pengeluaran-show-btn-approve"
                                    type="submit"
                                    class="w-full cursor-pointer rounded-full bg-[#6E824C] px-5 py-2.5 text-xs font-extrabold text-white transition hover:bg-[#5A6B3E]"
                                >
                                    Setujui &amp; Terbitkan Nomor Nota
                                </button>
                            </form>

                            <div class="border-t border-[#EFE8D8] pt-4">
                                <form id="kepsek-pengeluaran-show-form-reject" method="POST" action="{{ route('kepala-sekolah.persetujuan.pengeluaran.reject', $expense) }}" class="space-y-3">
                                    @csrf
                                    <div>
                                        <label for="rejection_note" class="block text-xs font-bold text-[#1E252B]">
                                            Alasan Penolakan <span class="text-[#A84628]">*</span>
                                        </label>
                                        <textarea
                                            id="rejection_note"
                                            name="rejection_note"
                                            rows="3"
                                            required
                                            minlength="5"
                                            maxlength="1000"
                                            placeholder="Tuliskan alasan penolakan agar Guru PJ dapat merevisi (minimal 5 karakter)..."
                                            class="mt-1.5 w-full rounded-xl border border-[#D5CEC0] bg-white px-3.5 py-2.5 text-xs text-[#1E252B] outline-none focus:border-[#E87B5A]"
                                        >{{ old('rejection_note') }}</textarea>
                                    </div>
                                    <button
                                        id="kepsek-pengeluaran-show-btn-reject"
                                        type="submit"
                                        class="w-full cursor-pointer rounded-full border border-[#F2C2B0] bg-[#FCEAE3] px-5 py-2.5 text-xs font-extrabold text-[#A84628] transition hover:bg-[#F8D8CC]"
                                    >
                                        Tolak Laporan
                                    </button>
                                </form>
                            </div>
                        @else
                            <div id="kepsek-pengeluaran-show-decision-summary" class="space-y-3 rounded-xl border border-[#EFE8D8] bg-[#FAF5EB]/70 p-4">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-bold text-[#7C7A72]">Status Saat Ini</span>
                                    <span id="kepsek-pengeluaran-show-summary-status" class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-bold {{ $badge['class'] }}">
                                        {{ $badge['label'] }}
                                    </span>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-bold text-[#7C7A72]">Diputuskan Oleh</span>
                                    <span id="kepsek-pengeluaran-show-summary-approver" class="font-bold text-[#1E252B]">{{ $expense->approver?->name ?? '-' }}</span>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-bold text-[#7C7A72]">Waktu Persetujuan</span>
                                    <span id="kepsek-pengeluaran-show-summary-approved-at" class="tabular-nums font-semibold text-[#4E565E]">
                                        {{ $expense->approved_at?->translatedFormat('d M Y, H:i') ?? '-' }}
                                    </span>
                                </div>
                                @if ($expense->receipt_number)
                                    <div class="flex items-center justify-between gap-2 border-t border-[#DDD5C7] pt-3">
                                        <span class="font-bold text-[#7C7A72]">Nomor Nota Resmi</span>
                                        <span id="kepsek-pengeluaran-show-receipt-number" class="tabular-nums font-mono font-extrabold text-[#4E6330]">{{ $expense->receipt_number }}</span>
                                    </div>
                                    <div class="flex flex-col gap-2 pt-2">
                                        <a id="kepsek-pengeluaran-show-btn-download-nota" href="{{ route('pengeluaran.nota-pdf', $expense) }}" class="block w-full rounded-full bg-[#E87B5A] px-4 py-2 text-center text-xs font-extrabold text-white transition hover:bg-[#D66A4A]">
                                            Unduh Nota PDF
                                        </a>
                                        <a id="kepsek-pengeluaran-show-btn-preview-nota" href="{{ route('pengeluaran.nota-pdf', ['expense' => $expense, 'mode' => 'preview']) }}" target="_blank" class="block w-full rounded-full border border-[#2C343C] bg-white px-4 py-2 text-center text-xs font-extrabold text-[#1E252B] transition hover:bg-[#FAF5EB]">
                                            Pratinjau / Cetak
                                        </a>
                                    </div>
                                @endif
                                @if ($expense->rejection_note)
                                    <div class="border-t border-[#DDD5C7] pt-3">
                                        <p class="font-bold text-[#A84628]">Alasan Penolakan:</p>
                                        <p id="kepsek-pengeluaran-show-summary-rejection" class="mt-1 whitespace-pre-line text-[#4E565E]">{{ $expense->rejection_note }}</p>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>
                </section>
            </div>
        </div>
    </div>
@endsection
