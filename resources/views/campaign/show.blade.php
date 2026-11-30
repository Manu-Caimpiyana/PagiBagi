@extends('layouts.app')

@section('title', $fund->name . ' — Campaign Pagi Berbagi')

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

    <div id="campaign-show-page" class="flex min-h-screen flex-col bg-[#FAF5EB]">
        <header id="campaign-show-header" class="pb-sky-gradient relative pb-20 sm:pb-24">
            <x-navbar mode="public" />

            <div id="campaign-show-hero-content" class="relative z-10 mx-auto max-w-6xl px-5 pt-6 sm:px-8">
                <a id="campaign-show-btn-back" href="{{ route('campaign.index', ['status' => $fund->status]) }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#E8F2FC] transition hover:text-white">
                    <span aria-hidden="true">&larr;</span>
                    <span>Kembali ke Daftar Campaign</span>
                </a>

                <p id="campaign-show-status-label" class="mt-4 text-[11px] font-bold uppercase tracking-[0.12em] text-[#E8F2FC]">
                    {{ $fund->status === 'active' ? 'CAMPAIGN SEDANG BERJALAN' : 'ARSIP CAMPAIGN SELESAI' }}
                </p>
                <h1 id="campaign-show-heading" class="mt-1 text-2xl font-extrabold tracking-tight text-white sm:text-4xl">
                    {{ $fund->name }}
                </h1>
                <p id="campaign-show-period" class="mt-2 text-sm text-[#E8F2FC]">
                    Periode: <span id="campaign-show-period-dates" class="tabular-nums">{{ $fund->start_date?->translatedFormat('d F Y') }} &ndash; {{ $fund->end_date?->translatedFormat('d F Y') }}</span>
                </p>
            </div>

            <svg class="pointer-events-none absolute -bottom-px left-0 h-14 w-full text-[#FAF5EB]" viewBox="0 0 1440 90" preserveAspectRatio="none" fill="currentColor" aria-hidden="true">
                <path d="M0,40 C260,-10 520,18 760,26 C1030,36 1250,4 1440,24 L1440,90 L0,90 Z"/>
            </svg>
        </header>

        <main id="campaign-show-main" class="relative z-10 mx-auto -mt-6 w-full max-w-6xl flex-1 space-y-6 px-5 pb-16 sm:px-8">
            <div class="grid gap-6 lg:grid-cols-12">
                {{-- Kiri: Sampul & Deskripsi --}}
                <div class="space-y-6 lg:col-span-7">
                    <section id="campaign-show-description-section" class="pb-dashboard-card overflow-hidden">
                        @if ($fund->cover_path)
                            <img src="{{ asset('storage/'.$fund->cover_path) }}" alt="{{ $fund->name }}" class="h-64 w-full object-cover">
                        @else
                            <div class="flex h-52 flex-col items-center justify-center bg-gradient-to-br from-[#FAF3E5] via-[#EFE8D8] to-[#E7F1FC] px-6 text-center">
                                <span class="rounded-full border border-[#2C343C] bg-white px-3 py-1 text-[11px] font-extrabold text-[#1E252B]">
                                    PROGRAM KEBAIKAN PAGI BERBAGI
                                </span>
                                <p class="mt-2 text-lg font-extrabold text-[#1E252B]">{{ $fund->name }}</p>
                            </div>
                        @endif

                        <div class="p-6">
                            <h2 id="campaign-show-description-heading" class="text-sm font-extrabold uppercase tracking-wider text-[#1E252B]">Deskripsi Program</h2>
                            <p id="campaign-show-description-text" class="mt-2.5 whitespace-pre-line text-sm leading-relaxed text-[#4E565E]">
                                {{ $fund->description }}
                            </p>
                        </div>
                    </section>
                </div>

                {{-- Kanan: Kartu Progres & Cara Berinfak --}}
                <div class="space-y-6 lg:col-span-5">
                    <section id="campaign-show-progress-section" class="pb-dashboard-card p-6">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-[#6E824C]">
                                PROGRES TERVERIFIKASI
                            </p>
                            @if ($metrics['percentage'] >= 100)
                                <span id="campaign-show-achieved-badge" class="rounded-full border border-[#C5D6B0] bg-[#EDF3E4] px-2.5 py-0.5 text-[10px] font-extrabold text-[#4E6330]">
                                    Target Tercapai!
                                </span>
                            @endif
                        </div>

                        <p id="campaign-show-collected-amount" class="tabular-nums mt-2 text-2xl font-extrabold text-[#4E6330]">
                            Rp {{ number_format($metrics['collected_amount'], 0, ',', '.') }}
                        </p>
                        <p id="campaign-show-target-amount" class="tabular-nums mt-0.5 text-xs text-[#7C7A72]">
                            terkumpul dari target Rp {{ number_format($metrics['target_amount'], 0, ',', '.') }}
                        </p>

                        <div class="mt-3 h-3 w-full overflow-hidden rounded-full bg-[#EFE8D8]">
                            <div class="h-full rounded-full {{ $metrics['percentage'] >= 100 ? 'bg-[#6E824C]' : 'bg-[#E87B5A]' }}" style="width: {{ $metrics['bar_width'] }}%"></div>
                        </div>

                        <div class="mt-4 grid grid-cols-2 gap-3 text-xs">
                            <div id="campaign-show-stat-percentage" class="rounded-xl border border-[#EFE8D8] bg-[#FAF5EB]/70 p-3">
                                <p class="text-[10px] font-bold uppercase text-[#7C7A72]">Capaian</p>
                                <p id="campaign-show-stat-percentage-value" class="tabular-nums mt-0.5 text-base font-extrabold text-[#1E252B]">{{ $metrics['percentage'] }}%</p>
                            </div>
                            <div id="campaign-show-stat-remaining" class="rounded-xl border border-[#EFE8D8] bg-[#FAF5EB]/70 p-3">
                                <p class="text-[10px] font-bold uppercase text-[#7C7A72]">Sisa Waktu</p>
                                <p id="campaign-show-stat-remaining-value" class="tabular-nums mt-0.5 text-sm font-extrabold text-[#1E252B]">
                                    @if ($fund->status !== 'active')
                                        Selesai
                                    @elseif ($metrics['is_period_ended'])
                                        0 hari (Periode berakhir)
                                    @else
                                        {{ $metrics['days_remaining'] }} hari
                                    @endif
                                </p>
                            </div>
                            <div id="campaign-show-stat-participants" class="rounded-xl border border-[#EFE8D8] bg-[#FAF5EB]/70 p-3">
                                <p class="text-[10px] font-bold uppercase text-[#7C7A72]">Partisipan Anonim</p>
                                <p id="campaign-show-stat-participants-value" class="tabular-nums mt-0.5 text-sm font-extrabold text-[#1E252B]">
                                    {{ $metrics['participating_student_count'] }} siswa &middot; {{ $metrics['participating_rombel_count'] }} rombel
                                </p>
                            </div>
                            <div id="campaign-show-stat-balance" class="rounded-xl border border-[#EFE8D8] bg-[#FAF5EB]/70 p-3">
                                <p class="text-[10px] font-bold uppercase text-[#7C7A72]">Sisa Saldo</p>
                                <p id="campaign-show-stat-balance-value" class="tabular-nums mt-0.5 text-sm font-extrabold text-[#E87B5A]">
                                    Rp {{ number_format($metrics['available_balance'], 0, ',', '.') }}
                                </p>
                            </div>
                        </div>
                    </section>

                    @if ($fund->status === 'active')
                        <section id="campaign-show-howto-section" class="rounded-2xl border border-[#E5DEC9] bg-[#FAF3E5] p-5 text-xs shadow-[0_8px_24px_-12px_rgba(30,37,43,0.12)]">
                            <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-[#E87B5A]">
                                CARA BERINFAK KE CAMPAIGN INI
                            </p>
                            <p class="mt-2 leading-relaxed text-[#4E565E]">
                                Siswa dapat menyalurkan infak tunai khusus untuk program <strong>{{ $fund->name }}</strong> pada hari <strong>Jumat</strong> melalui <strong>Sekretaris Kelas (Rombel)</strong> masing-masing. Dana otomatis terhitung pada progres publik setelah diverifikasi oleh Guru PJ.
                            </p>
                        </section>
                    @endif
                </div>
            </div>

            {{-- Tabel Pengeluaran Publik Campaign --}}
            <section id="campaign-show-expenses-section" class="pb-dashboard-card overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#EFE8D8] bg-[#FAF3E5] px-6 py-4">
                    <div>
                        <h2 id="campaign-show-expenses-heading" class="text-sm font-extrabold text-[#1E252B]">Penyaluran &amp; Pengeluaran Publik Campaign</h2>
                        <p id="campaign-show-expenses-subtitle" class="text-[11px] text-[#7C7A72]">Menampilkan pengeluaran yang telah disetujui Kepala Sekolah dan ditandai untuk transparansi publik.</p>
                    </div>
                    <span id="campaign-show-total-spent" class="tabular-nums text-xs font-extrabold text-[#1E252B]">
                        Total Disalurkan: Rp {{ number_format($metrics['spent_amount'], 0, ',', '.') }}
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table id="campaign-show-expenses-table" class="w-full min-w-[680px] border-collapse text-left text-xs">
                        <thead id="campaign-show-expenses-thead">
                            <tr id="campaign-show-expenses-header-row" class="border-b border-[#DDD5C7] bg-white text-[11px] font-semibold uppercase tracking-wider text-[#7C7A72]">
                                <th class="py-3 pl-6 pr-3">Tanggal</th>
                                <th class="px-3 py-3">Uraian &amp; Penerima</th>
                                <th class="px-3 py-3">Tujuan</th>
                                <th class="px-3 py-3">No. Nota</th>
                                <th class="py-3 pl-3 pr-6 text-right">Nominal</th>
                            </tr>
                        </thead>
                        <tbody id="campaign-show-expenses-tbody" class="divide-y divide-[#DDD5C7]">
                            @forelse ($publicExpenses as $expense)
                                <tr id="campaign-show-expense-row-{{ $expense->id }}">
                                    <td class="tabular-nums whitespace-nowrap py-3.5 pl-6 pr-3 font-semibold text-[#4E565E]">
                                        {{ $expense->expense_date?->translatedFormat('d M Y') }}
                                    </td>
                                    <td class="px-3 py-3.5">
                                        <p class="font-bold text-[#1E252B]">
                                            @if (\Illuminate\Support\Facades\Route::has('transparansi.show'))
                                                <a id="campaign-show-expense-link-{{ $expense->id }}" href="{{ route('transparansi.show', $expense) }}" class="underline">{{ $expense->title }}</a>
                                            @else
                                                {{ $expense->title }}
                                            @endif
                                        </p>
                                        <p class="text-[11px] text-[#7C7A72]">
                                            Penerima: {{ $maskedBeneficiaries[$expense->id] ?? $expense->beneficiary_name }}
                                        </p>
                                    </td>
                                    <td class="px-3 py-3.5 text-[#4E565E]">
                                        {{ $purposeLabels[$expense->purpose_type] ?? $expense->purpose_type }}
                                    </td>
                                    <td class="tabular-nums whitespace-nowrap px-3 py-3.5 font-mono text-[11px] font-bold text-[#4E6330]">
                                        {{ $expense->receipt_number ?? '-' }}
                                    </td>
                                    <td class="tabular-nums whitespace-nowrap py-3.5 pl-3 pr-6 text-right font-extrabold text-[#1E252B]">
                                        Rp {{ number_format($expense->total_amount, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @empty
                                <tr id="campaign-show-expense-empty-row">
                                    <td colspan="5" class="px-6 py-8 text-center text-xs text-[#7C7A72]">
                                        Belum ada pengeluaran publik yang tercatat untuk campaign ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($privateExpenseCount > 0)
                    <div id="campaign-show-private-notice" class="border-t border-[#EFE8D8] bg-[#FAF5EB]/70 px-6 py-3 text-[11px] text-[#5C584F]">
                        Catatan transparansi: Terdapat <strong class="tabular-nums">{{ $privateExpenseCount }}</strong> transaksi penyaluran bersifat privat/sensitif yang tetap diperhitungkan pada total dana tersalurkan.
                    </div>
                @endif
            </section>
        </main>
    </div>
@endsection
