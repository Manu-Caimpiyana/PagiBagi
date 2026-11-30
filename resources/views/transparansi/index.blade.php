@extends('layouts.app')

@section('title', 'Transparansi Dana Publik — Pagi Berbagi')

@section('public_layout')
    <div id="transparansi-page" class="flex min-h-screen flex-col bg-[#FAF5EB]">
        <header id="transparansi-header" class="pb-sky-gradient relative pb-20 sm:pb-24">
            <x-navbar mode="public" />

            <div id="transparansi-hero-content" class="relative z-10 mx-auto max-w-6xl px-5 pt-8 sm:px-8">
                <p id="transparansi-hero-eyebrow" class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#E8F2FC]">
                    AKUNTABILITAS &amp; KETERBUKAAN DANA
                </p>
                <h1 id="transparansi-hero-heading" class="mt-1.5 text-2xl font-extrabold tracking-tight text-white sm:text-4xl">
                    Transparansi Dana Pagi Berbagi
                </h1>
                <p id="transparansi-hero-description" class="mt-2 max-w-2xl text-sm text-[#E8F2FC]">
                    Ringkasan dana masuk terverifikasi dan rincian pengeluaran resmi yang telah disetujui Kepala Sekolah.
                </p>
            </div>

            <svg class="pointer-events-none absolute -bottom-px left-0 h-14 w-full text-[#FAF5EB]" viewBox="0 0 1440 90" preserveAspectRatio="none" fill="currentColor" aria-hidden="true">
                <path d="M0,40 C260,-10 520,18 760,26 C1030,36 1250,4 1440,24 L1440,90 L0,90 Z"/>
            </svg>
        </header>

        <main id="transparansi-main" class="relative z-10 mx-auto -mt-6 w-full max-w-6xl flex-1 space-y-6 px-5 pb-16 sm:px-8">
            {{-- Kartu Ringkasan Saldo per Dana --}}
            <section id="transparansi-summary-section" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @forelse ($fundSummaries as $summary)
                    <div id="transparansi-fund-card-{{ $summary['fund']->id }}" class="pb-dashboard-card p-5">
                        <div class="flex items-center justify-between gap-2 border-b border-[#EFE8D8] pb-3">
                            <p id="transparansi-fund-name-{{ $summary['fund']->id }}" class="text-sm font-extrabold text-[#1E252B]">{{ $summary['fund']->name }}</p>
                            <span id="transparansi-fund-badge-{{ $summary['fund']->id }}" class="rounded-full border border-[#DDD5C7] bg-[#FAF5EB] px-2.5 py-0.5 text-[10px] font-bold uppercase text-[#4E565E]">
                                {{ $summary['fund']->type === 'campaign' ? 'Campaign' : 'Dana Utama' }}
                            </span>
                        </div>
                        <div class="mt-3 space-y-1.5 text-xs">
                            <div class="flex items-center justify-between">
                                <span class="text-[#7C7A72]">Total Masuk (Terverifikasi)</span>
                                <span id="transparansi-fund-in-{{ $summary['fund']->id }}" class="tabular-nums font-bold text-[#4E6330]">Rp {{ number_format($summary['verified_in'], 0, ',', '.') }}</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-[#7C7A72]">Total Keluar (Disetujui)</span>
                                <span id="transparansi-fund-out-{{ $summary['fund']->id }}" class="tabular-nums font-bold text-[#E87B5A]">Rp {{ number_format($summary['approved_out'], 0, ',', '.') }}</span>
                            </div>
                            <div class="flex items-center justify-between border-t border-[#EFE8D8] pt-2">
                                <span class="font-extrabold text-[#1E252B]">Saldo Tersedia</span>
                                <span id="transparansi-fund-balance-{{ $summary['fund']->id }}" class="tabular-nums text-base font-extrabold text-[#1E252B]">Rp {{ number_format($summary['balance'], 0, ',', '.') }}</span>
                            </div>
                        </div>
                    </div>
                @empty
                    <div id="transparansi-fund-empty" class="pb-dashboard-card p-6 text-xs text-[#7C7A72] sm:col-span-3">
                        Belum ada dana aktif yang tercatat.
                    </div>
                @endforelse
            </section>

            @if ($privateStats['count'] > 0)
                <section id="transparansi-private-notice" class="rounded-xl border border-[#D6CFC0] bg-[#FAF3E5] px-5 py-3.5 text-xs text-[#4E565E]">
                    <strong>Catatan Transparansi:</strong> Terdapat <span id="transparansi-private-count" class="tabular-nums font-bold">{{ $privateStats['count'] }}</span> transaksi penyaluran bersifat privat/sensitif senilai
                    <span id="transparansi-private-total" class="tabular-nums font-bold">Rp {{ number_format($privateStats['total'], 0, ',', '.') }}</span> yang tetap diperhitungkan pada Total Keluar &amp; Saldo di atas, namun tidak dirinci demi menjaga privasi penerima.
                </section>
            @endif

            {{-- Filter & Tabel Editorial Pengeluaran Publik --}}
            <section id="transparansi-expenses-section" class="pb-dashboard-card overflow-hidden">
                <div class="border-b border-[#EFE8D8] bg-[#FAF3E5] px-6 py-4">
                    <h2 id="transparansi-expenses-heading" class="text-sm font-extrabold text-[#1E252B]">Daftar Pengeluaran Resmi Publik</h2>
                    <p id="transparansi-expenses-subtitle" class="text-[11px] text-[#7C7A72]">Identitas penerima bantuan personal disamarkan menjadi inisial demi menjaga privasi.</p>
                </div>

                <form id="transparansi-filter-form" method="GET" action="{{ route('transparansi.index') }}" class="flex flex-wrap items-end gap-3 border-b border-[#DDD5C7] bg-white px-6 py-4">
                    <div class="w-full sm:w-56">
                        <label for="fund_id" class="block text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Filter Dana</label>
                        <select id="fund_id" name="fund_id" class="mt-1 w-full rounded-full border border-[#D5CEC0] bg-[#FAF5EB]/60 px-3.5 py-2 text-xs font-semibold text-[#1E252B] outline-none focus:border-[#69A1D4]">
                            <option value="">Semua Dana</option>
                            @foreach ($selectableFunds as $fund)
                                <option value="{{ $fund->id }}" @selected((int) ($filters['fund_id'] ?? 0) === $fund->id)>{{ $fund->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="w-full sm:w-48">
                        <label for="month" class="block text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Bulan</label>
                        <input
                            id="month"
                            type="month"
                            name="month"
                            value="{{ $filters['month'] }}"
                            class="tabular-nums mt-1 w-full rounded-full border border-[#D5CEC0] bg-[#FAF5EB]/60 px-3.5 py-2 text-xs font-semibold text-[#1E252B] outline-none focus:border-[#69A1D4]"
                        >
                    </div>
                    <div class="flex items-center gap-2">
                        <button id="transparansi-btn-filter" type="submit" class="cursor-pointer rounded-full bg-[#232F3A] px-5 py-2 text-xs font-bold text-white hover:bg-[#161F27]">
                            Terapkan Filter
                        </button>
                        @if ($filters['fund_id'] || $filters['month'])
                            <a id="transparansi-btn-reset" href="{{ route('transparansi.index') }}" class="rounded-full border border-[#DDD5C7] bg-[#FAF5EB] px-4 py-2 text-xs font-bold text-[#4E565E] hover:border-[#2C343C]">
                                Reset
                            </a>
                        @endif
                    </div>
                </form>

                <div class="overflow-x-auto">
                    <table id="transparansi-expenses-table" class="w-full min-w-[780px] border-collapse text-left text-xs">
                        <thead id="transparansi-expenses-thead">
                            <tr id="transparansi-expenses-header-row" class="border-b border-[#DDD5C7] bg-white text-[11px] font-semibold uppercase tracking-[0.06em] text-[#7C7A72]">
                                <th class="py-3 pl-6 pr-3">Tanggal</th>
                                <th class="px-3 py-3">Uraian &amp; Penerima</th>
                                <th class="px-3 py-3">Sumber Dana</th>
                                <th class="px-3 py-3">No. Nota</th>
                                <th class="px-3 py-3 text-right">Nominal</th>
                                <th class="py-3 pl-3 pr-6 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="transparansi-expenses-tbody" class="divide-y divide-[#DDD5C7]">
                            @forelse ($expenses as $expense)
                                <tr id="transparansi-expense-row-{{ $expense->id }}" class="transition hover:bg-[#FAF5EB]/55">
                                    <td class="tabular-nums whitespace-nowrap py-3.5 pl-6 pr-3 font-semibold text-[#4E565E]">
                                        {{ $expense->expense_date?->translatedFormat('d M Y') }}
                                    </td>
                                    <td class="px-3 py-3.5">
                                        <p id="transparansi-expense-title-{{ $expense->id }}" class="font-bold text-[#1E252B]">{{ $expense->title }}</p>
                                        <p id="transparansi-expense-beneficiary-{{ $expense->id }}" class="text-[11px] text-[#7C7A72]">Penerima: {{ $maskedBeneficiaries[$expense->id] ?? $expense->beneficiary_name }}</p>
                                    </td>
                                    <td class="px-3 py-3.5 font-semibold text-[#4E565E]">
                                        {{ $expense->fund?->name ?? '-' }}
                                    </td>
                                    <td class="tabular-nums whitespace-nowrap px-3 py-3.5 font-mono text-[11px] font-bold text-[#4E6330]">
                                        {{ $expense->receipt_number ?? '-' }}
                                    </td>
                                    <td class="tabular-nums whitespace-nowrap px-3 py-3.5 text-right font-extrabold text-[#1E252B]">
                                        Rp {{ number_format($expense->total_amount, 0, ',', '.') }}
                                    </td>
                                    <td class="whitespace-nowrap py-3.5 pl-3 pr-6 text-right">
                                        <a
                                            id="transparansi-expense-detail-{{ $expense->id }}"
                                            href="{{ route('transparansi.show', $expense) }}"
                                            class="inline-flex items-center rounded-full border border-[#2C343C] bg-white px-3.5 py-1.5 text-[11px] font-extrabold text-[#1E252B] transition hover:bg-[#232F3A] hover:text-white"
                                        >
                                            Detail &rarr;
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr id="transparansi-expense-empty-row">
                                    <td colspan="6" class="px-6 py-10 text-center text-sm text-[#7C7A72]">
                                        Belum ada pengeluaran publik pada filter bulan/dana ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($expenses->hasPages())
                    <div id="transparansi-pagination" class="border-t border-[#EFE8D8] bg-white px-6 py-4">
                        {{ $expenses->links() }}
                    </div>
                @endif
            </section>
        </main>
    </div>
@endsection
