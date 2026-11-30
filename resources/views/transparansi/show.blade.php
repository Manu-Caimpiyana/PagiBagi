@extends('layouts.app')

@section('title', $expense->title . ' — Transparansi Dana')

@section('public_layout')
    @php
        $purposeLabels = [
            'bantuan_siswa' => 'Bantuan Siswa',
            'bantuan_warga' => 'Bantuan Warga Sekitar',
            'kegiatan' => 'Kegiatan Sekolah',
            'pembangunan_masjid' => 'Pembangunan / Pemeliharaan Masjid',
            'operasional' => 'Operasional',
            'lainnya' => 'Lainnya',
        ];
    @endphp

    <div id="transparansi-show-page" class="flex min-h-screen flex-col bg-[#FAF5EB]">
        <header id="transparansi-show-header" class="pb-sky-gradient relative pb-20 sm:pb-24">
            <x-navbar mode="public" />

            <div id="transparansi-show-hero-content" class="relative z-10 mx-auto max-w-5xl px-5 pt-6 sm:px-8">
                <a id="transparansi-show-btn-back" href="{{ route('transparansi.index') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#E8F2FC] transition hover:text-white">
                    <span aria-hidden="true">&larr;</span>
                    <span>Kembali ke Transparansi Dana</span>
                </a>

                <p id="transparansi-show-receipt-number" class="tabular-nums mt-4 font-mono text-xs font-bold uppercase tracking-[0.12em] text-[#E8F2FC]">
                    NO. NOTA: {{ $expense->receipt_number ?? '-' }}
                </p>
                <h1 id="transparansi-show-heading" class="mt-1 text-2xl font-extrabold tracking-tight text-white sm:text-4xl">
                    {{ $expense->title }}
                </h1>
                <p id="transparansi-show-meta" class="mt-2 text-sm text-[#E8F2FC]">
                    {{ $expense->fund?->name ?? '-' }} &middot;
                    <span id="transparansi-show-date" class="tabular-nums">{{ $expense->expense_date?->translatedFormat('d F Y') }}</span>
                </p>
            </div>

            <svg class="pointer-events-none absolute -bottom-px left-0 h-14 w-full text-[#FAF5EB]" viewBox="0 0 1440 90" preserveAspectRatio="none" fill="currentColor" aria-hidden="true">
                <path d="M0,40 C260,-10 520,18 760,26 C1030,36 1250,4 1440,24 L1440,90 L0,90 Z"/>
            </svg>
        </header>

        <main id="transparansi-show-main" class="relative z-10 mx-auto -mt-6 w-full max-w-5xl flex-1 space-y-6 px-5 pb-16 sm:px-8">
            <section id="transparansi-show-info-section" class="pb-dashboard-card overflow-hidden">
                <div class="border-b border-[#EFE8D8] bg-[#FAF3E5] px-6 py-4">
                    <h2 id="transparansi-show-info-heading" class="text-sm font-extrabold text-[#1E252B]">Informasi Penyaluran</h2>
                </div>

                <div class="space-y-4 p-6 text-xs">
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Sumber Dana</p>
                            <p id="transparansi-show-fund-name" class="mt-1 font-extrabold text-[#1E252B]">{{ $expense->fund?->name ?? '-' }}</p>
                        </div>
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Tujuan</p>
                            <p id="transparansi-show-purpose" class="mt-1 font-bold text-[#1E252B]">{{ $purposeLabels[$expense->purpose_type] ?? $expense->purpose_type }}</p>
                        </div>
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Penerima Manfaat</p>
                            <p id="transparansi-show-beneficiary" class="mt-1 font-bold text-[#1E252B]">{{ $maskedBeneficiary }}</p>
                        </div>
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Nomor Nota</p>
                            <p id="transparansi-show-receipt-value" class="tabular-nums mt-1 font-mono font-extrabold text-[#4E6330]">{{ $expense->receipt_number ?? '-' }}</p>
                        </div>
                    </div>

                    @if ($expense->description)
                        <div class="border-t border-[#EFE8D8] pt-4">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Keterangan</p>
                            <p id="transparansi-show-description" class="mt-1 whitespace-pre-line text-sm text-[#4E565E]">{{ $expense->description }}</p>
                        </div>
                    @endif

                    @if ($expense->proof_path)
                        <div id="transparansi-show-proof-card" class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[#DDD5C7] bg-[#FAF5EB]/70 px-4 py-3">
                            <div>
                                <p class="font-bold text-[#1E252B]">Bukti Penyaluran / Pembelian</p>
                                <p class="text-[11px] text-[#7C7A72]">Lampiran bukti transaksi resmi sekolah.</p>
                            </div>
                            <a id="transparansi-show-btn-proof" href="{{ asset('storage/'.$expense->proof_path) }}" target="_blank" class="rounded-full bg-[#232F3A] px-4 py-2 text-xs font-bold text-white transition hover:bg-[#161F27]">
                                Lihat Foto / Dokumen Bukti &rarr;
                            </a>
                        </div>
                    @endif
                </div>
            </section>

            <section id="transparansi-show-items-section" class="pb-dashboard-card overflow-hidden">
                <div class="border-b border-[#EFE8D8] bg-[#FAF3E5] px-6 py-4">
                    <h2 id="transparansi-show-items-heading" class="text-sm font-extrabold text-[#1E252B]">Rincian Barang</h2>
                </div>

                <div class="overflow-x-auto">
                    <table id="transparansi-show-items-table" class="w-full border-collapse text-left text-xs">
                        <thead id="transparansi-show-items-thead">
                            <tr id="transparansi-show-items-header-row" class="border-b border-[#DDD5C7] bg-white text-[11px] font-semibold uppercase tracking-wider text-[#7C7A72]">
                                <th class="py-3 pl-6 pr-3">Nama Barang / Keperluan</th>
                                <th class="px-3 py-3 text-right">Qty</th>
                                <th class="px-3 py-3 text-right">Harga Satuan</th>
                                <th class="py-3 pl-3 pr-6 text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody id="transparansi-show-items-tbody" class="divide-y divide-[#DDD5C7]">
                            @foreach ($expense->items as $item)
                                <tr id="transparansi-show-item-row-{{ $item->id }}">
                                    <td class="py-3 pl-6 pr-3 font-semibold text-[#1E252B]">{{ $item->name }}</td>
                                    <td class="tabular-nums px-3 py-3 text-right text-[#4E565E]">{{ $item->quantity }}</td>
                                    <td class="tabular-nums px-3 py-3 text-right text-[#4E565E]">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                                    <td class="tabular-nums py-3 pl-3 pr-6 text-right font-bold text-[#1E252B]">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot id="transparansi-show-items-tfoot">
                            <tr id="transparansi-show-items-total-row" class="border-t-2 border-[#DDD5C7] bg-[#FAF5EB]">
                                <td colspan="3" class="py-3.5 pl-6 pr-3 text-right text-xs font-extrabold uppercase tracking-wider text-[#1E252B]">Total Pengeluaran</td>
                                <td id="transparansi-show-total-amount" class="tabular-nums py-3.5 pl-3 pr-6 text-right text-base font-extrabold text-[#E87B5A]">
                                    Rp {{ number_format($expense->total_amount, 0, ',', '.') }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>
        </main>
    </div>
@endsection
