@extends('layouts.app')

@section('title', 'Pagi Berbagi — Setiap Jumat Berbagi, Setiap Rupiah Terjaga')

@section('public_layout')
<div id="home-page" class="overflow-x-hidden bg-[#FAF5EB]">
    {{-- Seksi 1: Navbar + Hero Section (Morning Sky Blue) --}}
    <header id="home-hero-header" class="pb-sky-gradient relative text-white">
        <x-navbar mode="public" />

        {{-- Decorative sky clouds & flying bird --}}
        <svg class="pointer-events-none absolute left-[42%] top-12 hidden h-10 w-44 text-white/30 md:block" viewBox="0 0 180 40" fill="none" aria-hidden="true">
            <path d="M12 28C26 14 52 16 68 24C80 17 104 19 116 28C136 22 158 24 172 30H12V28Z" fill="currentColor"/>
        </svg>
        <svg class="pointer-events-none absolute right-10 top-20 hidden h-7 w-12 text-white/80 sm:block" viewBox="0 0 48 26" fill="none" aria-hidden="true">
            <path d="M2 18C10 10 18 11 24 16C30 7 38 4 46 9C38 10 31 14 25 21C18 15 11 16 2 18Z" fill="currentColor"/>
        </svg>

        <div id="home-hero-content" class="relative z-10 mx-auto max-w-6xl px-5 pb-16 pt-10 sm:px-8 sm:pb-20 lg:px-12 lg:pb-24 lg:pt-12">
            <div class="grid items-center gap-10 lg:grid-cols-12">
                {{-- Left Column (7 cols) --}}
                <div class="lg:col-span-7">
                    <h1 id="home-hero-heading" class="text-4xl font-extrabold leading-[1.12] tracking-[-0.02em] text-white sm:text-5xl">
                        Setiap Jumat Berbagi,<br>Setiap Rupiah Terjaga.
                    </h1>
                    <p id="home-hero-description" class="mt-5 max-w-xl text-sm leading-[1.65] text-[#E8F2FC] sm:text-[15.5px]">
                        Sistem pencatatan infak Jumat mingguan sekolah: dari input cepat sekretaris rombel, pencocokan uang tunai lewat Smart Cash Counter, verifikasi Guru PJ, hingga laporan penyaluran bernota resmi yang disetujui Kepala Sekolah.
                    </p>
                    <div class="mt-7 flex flex-wrap items-center gap-3.5">
                        <a id="home-hero-btn-transparansi" href="#transparansi" class="inline-flex items-center gap-2 rounded-full bg-[#E87B5A] px-6 py-3 text-sm font-semibold text-white shadow-xs transition hover:bg-[#D66A4A]">
                            <span>Lihat Transparansi Dana</span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                        <a id="home-hero-btn-bantuan" href="#ajukan-bantuan" class="inline-flex items-center rounded-full bg-white px-6 py-3 text-sm font-semibold text-[#1E252B] shadow-xs transition hover:bg-[#FAF5EB]">
                            Ajukan Bantuan
                        </a>
                    </div>
                </div>

                {{-- Right Column (5 cols): Live Summary Metrics directly on sky --}}
                <div id="home-hero-metrics" class="space-y-5 lg:col-span-5 lg:pl-6">
                    <div id="home-metric-verified-in" class="border-b border-white/30 pb-5">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.08em] text-[#E8F2FC]">
                            TOTAL INFAK TERKUMPUL TERVERIFIKASI
                        </p>
                        <p id="home-metric-verified-in-value" class="tabular-nums mt-1.5 text-3xl font-extrabold tracking-tight text-white sm:text-4xl">
                            Rp {{ number_format($totalVerifiedIn, 0, ',', '.') }}
                        </p>
                        <p class="mt-1 text-xs text-[#E8F2FC]">
                            Akumulasi infak Jumat terverifikasi (Infak Masjid &amp; Pagi Berbagi)
                        </p>
                    </div>

                    <div id="home-metric-approved-out" class="border-b border-white/30 pb-5">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.08em] text-[#E8F2FC]">
                            DANA TERSALURKAN &amp; DISETUJUI
                        </p>
                        <p id="home-metric-approved-out-value" class="tabular-nums mt-1.5 text-3xl font-extrabold tracking-tight text-white sm:text-4xl">
                            Rp {{ number_format($totalApprovedOut, 0, ',', '.') }}
                        </p>
                        <p class="mt-1 text-xs text-[#E8F2FC]">
                            Seluruh pengeluaran disetujui Kepala Sekolah &amp; disertai nomor nota
                        </p>
                    </div>

                    <div class="grid grid-cols-2 gap-6 pt-1">
                        <div id="home-metric-active-rombel">
                            <p id="home-metric-active-rombel-value" class="tabular-nums text-lg font-extrabold text-white">{{ $activeRombelCount }} Rombel</p>
                            <p class="text-xs text-[#E8F2FC]">Aktif menyetor tiap Jumat</p>
                        </div>
                        <div id="home-metric-bernota">
                            <p id="home-metric-bernota-value" class="tabular-nums text-lg font-extrabold text-white">100% Bernota</p>
                            <p class="text-xs text-[#E8F2FC]">Disetujui Kepala Sekolah</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Organic Cream Cloud Silhouette Divider --}}
        <div class="pointer-events-none -mb-px w-full overflow-hidden leading-none">
            <svg class="block h-10 w-full sm:h-14" viewBox="0 0 1440 64" preserveAspectRatio="none" fill="none" aria-hidden="true">
                <path d="M0 40C72 18 148 16 226 30C304 44 378 14 470 12C562 10 634 38 726 36C818 34 892 10 986 16C1080 22 1148 42 1236 36C1324 30 1384 16 1440 28V64H0V40Z" fill="#FAF5EB"/>
            </svg>
        </div>
    </header>

    {{-- Seksi 2: Laporan Penyaluran & Campaign Aktif (#FAF5EB) --}}
    <section id="transparansi" class="relative bg-[#FAF5EB] py-16 lg:py-24">
        <svg class="pointer-events-none absolute right-8 top-10 hidden h-6 w-10 text-[#69A1D4]/60 sm:block" viewBox="0 0 40 24" fill="none" aria-hidden="true">
            <path d="M2 16C8 10 14 10 20 15C25 8 32 6 38 10C32 10 26 13 21 19C15 14 9 14 2 16Z" fill="currentColor"/>
        </svg>

        <div class="mx-auto max-w-6xl px-5 sm:px-8 lg:px-12">
            <div class="flex flex-col justify-between gap-6 border-b border-[#DDD5C7] pb-6 lg:flex-row lg:items-end">
                <div>
                    <p id="home-transparansi-eyebrow" class="text-[11px] font-bold uppercase tracking-[0.08em] text-[#E87B5A]">
                        TRANSPARANSI DANA &amp; CAMPAIGN AKTIF
                    </p>
                    <h2 id="home-transparansi-heading" class="mt-2 text-2xl font-bold leading-tight text-[#1E252B] sm:text-[32px]">
                        Laporan Penyaluran &amp; Campaign Aktif
                    </h2>
                    <p id="home-transparansi-description" class="mt-2 max-w-xl text-sm text-[#4E565E]">
                        Setiap pengeluaran bernota resmi yang ditandai publik dan program penggalangan dana aktif dapat dipantau langsung oleh siswa maupun warga.
                    </p>
                </div>

                {{-- Minimal Filter Tabs --}}
                <div id="home-transparansi-tabs" class="flex flex-wrap items-center gap-5 text-xs font-semibold sm:text-[13px]" role="tablist" aria-label="Filter Sumber Dana">
                    <button id="home-transparansi-tab-all" type="button" data-fund-filter="all" class="cursor-pointer border-b-2 border-[#1E252B] pb-1.5 text-[#1E252B] transition">
                        Semua Dana
                    </button>
                    <button id="home-transparansi-tab-masjid" type="button" data-fund-filter="masjid" class="cursor-pointer border-b-2 border-transparent pb-1.5 text-[#7C7A72] transition hover:text-[#1E252B]">
                        Infak Masjid
                    </button>
                    <button id="home-transparansi-tab-pagi-berbagi" type="button" data-fund-filter="pagi_berbagi" class="cursor-pointer border-b-2 border-transparent pb-1.5 text-[#7C7A72] transition hover:text-[#1E252B]">
                        Pagi Berbagi
                    </button>
                    <button id="home-transparansi-tab-campaign" type="button" data-fund-filter="campaign" class="cursor-pointer border-b-2 border-transparent pb-1.5 text-[#7C7A72] transition hover:text-[#1E252B]">
                        Campaign
                    </button>
                </div>
            </div>

            <div class="mt-8 grid gap-10 lg:grid-cols-12">
                {{-- Left (7 cols): Editorial Expenses Table --}}
                <div class="lg:col-span-7">
                    <div class="overflow-x-auto">
                        <table id="home-transparansi-table" class="w-full border-collapse text-left">
                            <thead id="home-transparansi-thead">
                                <tr id="home-transparansi-header-row" class="border-b border-[#DDD5C7] text-[11px] font-semibold uppercase tracking-[0.06em] text-[#7C7A72]">
                                    <th class="pb-3 pr-4">Tanggal</th>
                                    <th class="pb-3 pr-4">Uraian Pengeluaran</th>
                                    <th class="pb-3 pr-4">Sumber Dana</th>
                                    <th class="pb-3 pr-4">No. Nota</th>
                                    <th class="pb-3 text-right">Nominal</th>
                                </tr>
                            </thead>
                            <tbody id="home-transparansi-tbody" class="divide-y divide-[#DDD5C7] text-sm">
                                @forelse ($publicExpenses as $expense)
                                    <tr id="home-expense-row-{{ $expense->id }}" data-fund-type="{{ $expense->fund?->type ?? 'pagi_berbagi' }}" class="align-top">
                                        <td class="tabular-nums whitespace-nowrap py-4 pr-4 text-xs font-medium text-[#4E565E]">
                                            {{ $expense->expense_date?->translatedFormat('d M Y') }}
                                        </td>
                                        <td class="py-4 pr-4">
                                            <p id="home-expense-title-{{ $expense->id }}" class="font-semibold text-[#1E252B]">{{ $expense->title }}</p>
                                            <p id="home-expense-beneficiary-{{ $expense->id }}" class="mt-0.5 text-xs text-[#7C7A72]">Penerima: {{ $maskedBeneficiaries[$expense->id] ?? $expense->beneficiary_name }}</p>
                                        </td>
                                        <td class="py-4 pr-4 text-xs font-semibold {{ $expense->fund?->type === 'masjid' ? 'text-[#6E824C]' : 'text-[#E87B5A]' }}">
                                            {{ $expense->fund?->name ?? 'Pagi Berbagi' }}
                                        </td>
                                        <td class="tabular-nums whitespace-nowrap py-4 pr-4 font-mono text-xs text-[#4E6330]">
                                            {{ $expense->receipt_number ?? '-' }}
                                        </td>
                                        <td class="tabular-nums whitespace-nowrap py-4 text-right font-bold text-[#1E252B]">
                                            Rp {{ number_format($expense->total_amount, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr id="home-expense-empty-row">
                                        <td colspan="5" class="py-8 text-center text-sm text-[#7C7A72]">
                                            Belum ada laporan pengeluaran disetujui yang dipublikasikan. Data akan tampil otomatis setelah Guru PJ membuat laporan dan disetujui Kepala Sekolah.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-5 flex flex-wrap items-center justify-between gap-3 text-xs text-[#7C7A72]">
                        <span>Hanya menampilkan pengeluaran berstatus disetujui &amp; publik.</span>
                        <a id="home-transparansi-link-all" href="{{ route('transparansi.index') }}" class="font-semibold text-[#1E252B] transition hover:text-[#E87B5A]">
                            Lihat Transparansi Lengkap &rarr;
                        </a>
                    </div>
                </div>

                {{-- Right (5 cols): Active Campaigns --}}
                <div id="campaign" class="space-y-6 lg:col-span-5 lg:border-l lg:border-[#DDD5C7] lg:pl-8">
                    <p id="home-campaign-eyebrow" class="text-[11px] font-semibold uppercase tracking-[0.08em] text-[#7C7A72]">
                        CAMPAIGN PENGGALANGAN DANA AKTIF
                    </p>

                    @forelse ($activeCampaigns as $index => $campaign)
                        @php
                            $collected = (int) $campaign->submissionFundTotals()
                                ->whereHas('submission', fn ($q) => $q->where('status', 'verified'))
                                ->sum('verified_amount');
                            $target = max(1, (int) $campaign->target_amount);
                            $percent = min(100, (int) round(($collected / $target) * 100));
                            $barColor = $index % 2 === 0 ? 'bg-[#E87B5A]' : 'bg-[#8FA36B]';
                        @endphp
                        <div id="home-campaign-card-{{ $campaign->id }}" class="border-b border-[#DDD5C7] pb-6 last:border-b-0 last:pb-0">
                            <div class="flex items-center justify-between gap-2 text-xs">
                                <span id="home-campaign-badge-{{ $campaign->id }}" class="rounded-full bg-[#FCEAE3] px-2.5 py-0.5 font-semibold text-[#A84628]">Campaign Aktif</span>
                                @if ($campaign->end_date)
                                    <span id="home-campaign-end-{{ $campaign->id }}" class="tabular-nums text-[#7C7A72]">Selesai {{ $campaign->end_date->translatedFormat('d M Y') }}</span>
                                @endif
                            </div>
                            <h3 id="home-campaign-title-{{ $campaign->id }}" class="mt-2.5 text-base font-bold text-[#1E252B]">{{ $campaign->name }}</h3>
                            <p id="home-campaign-desc-{{ $campaign->id }}" class="mt-1 line-clamp-2 text-xs leading-relaxed text-[#4E565E]">
                                {{ $campaign->description ?? 'Program penggalangan dana sosial sekolah.' }}
                            </p>
                            <div class="mt-3.5 h-1.5 w-full overflow-hidden rounded-full bg-[#E5DEC9]">
                                <div class="h-full rounded-full {{ $barColor }}" style="width: {{ $percent }}%"></div>
                            </div>
                            <div class="tabular-nums mt-2 flex items-center justify-between text-xs">
                                <span id="home-campaign-collected-{{ $campaign->id }}" class="font-bold text-[#1E252B]">Rp {{ number_format($collected, 0, ',', '.') }}</span>
                                <span id="home-campaign-progress-{{ $campaign->id }}" class="text-[#7C7A72]">{{ $percent }}% dari Rp {{ number_format($campaign->target_amount ?? 0, 0, ',', '.') }}</span>
                            </div>
                        </div>
                    @empty
                        <div id="home-campaign-empty" class="rounded-xl border border-dashed border-[#D6CFC0] bg-[#FAF7F0] p-5 text-xs leading-relaxed text-[#7C7A72]">
                            Belum ada campaign fundraising aktif saat ini. Saat Guru PJ mengajukan campaign dan disetujui Kepala Sekolah, progresnya akan tampil di sini.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Decorative Terracotta Bush --}}
        <svg class="pointer-events-none absolute bottom-0 right-0 block h-8 w-56 sm:h-10 sm:w-72" viewBox="0 0 280 40" preserveAspectRatio="none" fill="none" aria-hidden="true">
            <path d="M280 40V18C258 10 232 14 214 24C194 10 166 12 146 26C124 14 96 18 76 32C54 28 32 32 14 40H280Z" fill="#E58565" fill-opacity="0.78"/>
        </svg>
    </section>

    {{-- Seksi 3: Alur Kerja 4 Langkah (#EFE8D8) --}}
    <section id="cara-kerja" class="relative overflow-hidden bg-[#EFE8D8] py-16 lg:py-24">
        {{-- Decorative Soft Cloud Silhouette Top Right --}}
        <svg class="pointer-events-none absolute right-0 top-0 hidden h-20 w-72 text-[#DDD5C7]/60 sm:block" viewBox="0 0 300 84" fill="none" aria-hidden="true">
            <path d="M40 78C68 42 114 34 152 46C182 18 242 16 286 42C294 46 298 54 300 62V84H30C33 82 36 80 40 78Z" fill="currentColor"/>
        </svg>
        <div class="relative z-10 mx-auto max-w-6xl px-5 sm:px-8 lg:px-12">
            <div class="grid gap-6 lg:grid-cols-12 lg:items-end">
                <div class="lg:col-span-6">
                    <p id="home-cara-kerja-eyebrow" class="text-[11px] font-bold uppercase tracking-[0.08em] text-[#4A80B0]">
                        ALUR KERJA TERVERIFIKASI
                    </p>
                    <h2 id="home-cara-kerja-heading" class="mt-2 text-2xl font-bold leading-tight text-[#1E252B] sm:text-[32px]">
                        Dari Jumat Pagi hingga Transparansi Publik
                    </h2>
                </div>
                <div class="lg:col-span-6">
                    <p id="home-cara-kerja-description" class="text-sm leading-relaxed text-[#4E565E]">
                        Pencatatan ganda di kertas dan spreadsheet diganti dengan satu alur empat langkah yang mudah diaudit dari kelas hingga laporan akhir sekolah.
                    </p>
                </div>
            </div>

            <div id="home-cara-kerja-steps" class="relative mt-12 grid gap-8 sm:grid-cols-2 lg:grid-cols-4">
                {{-- Connector Line on Desktop --}}
                <div class="pointer-events-none absolute left-4 right-4 top-4.5 hidden h-px bg-[#CFC6B4] lg:block" aria-hidden="true"></div>

                <div id="home-cara-kerja-step-1" class="relative">
                    <div class="relative z-10 flex h-9 w-9 items-center justify-center rounded-full bg-[#69A1D4] text-xs font-bold text-white">01</div>
                    <p class="mt-4 text-[11px] font-semibold uppercase tracking-wider text-[#4A80B0]">Jumat Pagi di Kelas</p>
                    <h3 class="mt-1 text-base font-bold text-[#1E252B]">Input Cepat Sekretaris</h3>
                    <p class="mt-2 text-xs leading-relaxed text-[#4E565E]">
                        Sekretaris rombel mencatat infak tiap siswa dengan fitur Quick Fill &amp; Bulk Fill dalam hitungan menit.
                    </p>
                </div>

                <div id="home-cara-kerja-step-2" class="relative">
                    <div class="relative z-10 flex h-9 w-9 items-center justify-center rounded-full bg-[#E87B5A] text-xs font-bold text-white">02</div>
                    <p class="mt-4 text-[11px] font-semibold uppercase tracking-wider text-[#E87B5A]">Hitung Fisik Otomatis</p>
                    <h3 class="mt-1 text-base font-bold text-[#1E252B]">Smart Cash Counter</h3>
                    <p class="mt-2 text-xs leading-relaxed text-[#4E565E]">
                        Hitung lembar uang kertas &amp; koin per pecahan agar total fisik cocok dengan catatan digital sebelum diserahkan.
                    </p>
                </div>

                <div id="home-cara-kerja-step-3" class="relative">
                    <div class="relative z-10 flex h-9 w-9 items-center justify-center rounded-full bg-[#8FA36B] text-xs font-bold text-white">03</div>
                    <p class="mt-4 text-[11px] font-semibold uppercase tracking-wider text-[#6E824C]">Validasi Uang &amp; Map</p>
                    <h3 class="mt-1 text-base font-bold text-[#1E252B]">Verifikasi &amp; Persetujuan</h3>
                    <p class="mt-2 text-xs leading-relaxed text-[#4E565E]">
                        Guru PJ memverifikasi setoran kelas, lalu setiap laporan pengeluaran wajib melalui persetujuan Kepala Sekolah.
                    </p>
                </div>

                <div id="home-cara-kerja-step-4" class="relative">
                    <div class="relative z-10 flex h-9 w-9 items-center justify-center rounded-full bg-[#232F3A] text-xs font-bold text-white">04</div>
                    <p class="mt-4 text-[11px] font-semibold uppercase tracking-wider text-[#232F3A]">Akuntabilitas Sekolah</p>
                    <h3 class="mt-1 text-base font-bold text-[#1E252B]">Nota PDF &amp; Transparansi</h3>
                    <p class="mt-2 text-xs leading-relaxed text-[#4E565E]">
                        Nomor nota terbit otomatis, PDF siap diunduh, dan rincian penyaluran publik tampil di halaman transparansi.
                    </p>
                </div>
            </div>
        </div>

        {{-- Decorative Sage Bush --}}
        <svg class="pointer-events-none absolute bottom-0 left-0 block h-8 w-52 sm:h-10 sm:w-64" viewBox="0 0 240 40" preserveAspectRatio="none" fill="none" aria-hidden="true">
            <path d="M0 40V18C22 10 48 12 68 24C88 12 118 14 138 28C158 18 184 22 204 40H0Z" fill="#ADB37E" fill-opacity="0.72"/>
        </svg>
    </section>

    {{-- Seksi 4: Empat Peran di Sekolah (#FAF5EB) --}}
    <section id="peran" class="bg-[#FAF5EB] py-16 lg:py-24">
        <div class="mx-auto max-w-6xl px-5 sm:px-8 lg:px-12">
            <div class="grid gap-12 lg:grid-cols-12">
                {{-- Left Column (4 cols) --}}
                <div class="flex flex-col justify-between lg:col-span-4">
                    <div>
                        <p id="home-peran-eyebrow" class="text-[11px] font-bold uppercase tracking-[0.08em] text-[#E87B5A]">
                            AKSES TERPISAH &amp; AMAN
                        </p>
                        <h2 id="home-peran-heading" class="mt-2 text-2xl font-bold leading-tight text-[#1E252B] sm:text-[32px]">
                            Satu Sistem untuk Empat Peran di Sekolah
                        </h2>
                        <p id="home-peran-description" class="mt-3 text-sm leading-relaxed text-[#4E565E]">
                            Setiap akun masuk lewat satu gerbang yang sama dan langsung diarahkan ke ruang kerja sesuai tanggung jawabnya.
                        </p>
                        <a id="home-peran-btn-login" href="{{ route('login') }}" class="mt-5 inline-flex items-center gap-1.5 text-sm font-bold text-[#1E252B] transition hover:text-[#E87B5A]">
                            <span>Masuk sesuai peran Anda</span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                    </div>

                    {{-- Hand-drawn Blue Tree & Terracotta Bush Illustration --}}
                    <div class="mt-10 hidden lg:block">
                        <svg class="h-32 w-56" viewBox="0 0 220 128" fill="none" aria-hidden="true">
                            <ellipse cx="100" cy="118" rx="88" ry="6" fill="#C5CEAD"/>
                            <path d="M90 116V70M90 88L72 74M90 82L108 68" stroke="#365A7D" stroke-width="4" stroke-linecap="round"/>
                            <circle cx="68" cy="52" r="24" fill="#69A1D4"/>
                            <circle cx="92" cy="34" r="28" fill="#74A8DA"/>
                            <circle cx="116" cy="54" r="22" fill="#5E95C9"/>
                            <circle cx="84" cy="64" r="20" fill="#4E84B8"/>
                            <circle cx="106" cy="66" r="18" fill="#4E84B8"/>
                            <path d="M126 116C136 102 156 104 166 112C176 100 198 102 210 116H126Z" fill="#E58565"/>
                            <path d="M22 116C34 104 52 106 62 116H22Z" fill="#8FA36B"/>
                        </svg>
                    </div>
                </div>

                {{-- Right Column (8 cols): 4 Editorial Rows --}}
                <div id="home-peran-list" class="divide-y divide-[#DDD5C7] border-t border-b border-[#DDD5C7] lg:col-span-8">
                    <div id="home-peran-sekretaris" class="grid gap-3 py-6 sm:grid-cols-12 sm:items-start">
                        <div class="flex items-center gap-3 sm:col-span-5">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#69A1D4] text-xs font-bold text-white">S</span>
                            <div>
                                <h3 class="text-base font-bold text-[#1E252B]">Sekretaris Rombel</h3>
                                <p class="text-xs text-[#7C7A72]">Perwakilan kelas per rombel</p>
                            </div>
                        </div>
                        <p class="text-sm leading-relaxed text-[#4E565E] sm:col-span-7">
                            Membuka setoran Jumat mingguan, menginput nominal infak siswa dengan Quick Fill / Bulk Fill, dan mencocokkan uang fisik via Smart Cash Counter.
                        </p>
                    </div>

                    <div id="home-peran-guru-pj" class="grid gap-3 py-6 sm:grid-cols-12 sm:items-start">
                        <div class="flex items-center gap-3 sm:col-span-5">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#E87B5A] text-xs font-bold text-white">G</span>
                            <div>
                                <h3 class="text-base font-bold text-[#1E252B]">Guru Penanggung Jawab</h3>
                                <p class="text-xs text-[#7C7A72]">Pengelola operasional kegiatan</p>
                            </div>
                        </div>
                        <p class="text-sm leading-relaxed text-[#4E565E] sm:col-span-7">
                            Memverifikasi setoran rombel, mengelola akun siswa &amp; sekretaris, menyusun laporan pengeluaran beserta nota PDF, dan mengelola campaign.
                        </p>
                    </div>

                    <div id="home-peran-kepsek" class="grid gap-3 py-6 sm:grid-cols-12 sm:items-start">
                        <div class="flex items-center gap-3 sm:col-span-5">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#8FA36B] text-xs font-bold text-white">K</span>
                            <div>
                                <h3 class="text-base font-bold text-[#1E252B]">Kepala Sekolah</h3>
                                <p class="text-xs text-[#7C7A72]">Pengawas &amp; pemberi persetujuan</p>
                            </div>
                        </div>
                        <p class="text-sm leading-relaxed text-[#4E565E] sm:col-span-7">
                            Menyetujui atau menolak pengajuan bantuan, laporan pengeluaran, serta campaign fundraising sekaligus memantau rekap saldo dana.
                        </p>
                    </div>

                    <div id="home-peran-siswa" class="grid gap-3 py-6 sm:grid-cols-12 sm:items-start">
                        <div class="flex items-center gap-3 sm:col-span-5">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#232F3A] text-xs font-bold text-white">P</span>
                            <div>
                                <h3 class="text-base font-bold text-[#1E252B]">Siswa</h3>
                                <p class="text-xs text-[#7C7A72]">Partisipan kegiatan Jumat</p>
                            </div>
                        </div>
                        <p class="text-sm leading-relaxed text-[#4E565E] sm:col-span-7">
                            Melihat rekap infak pribadi per Jumat, kartu cap konsistensi, papan peringkat berbasis partisipasi, serta halaman transparansi dana.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Seksi 5: Gamifikasi — Kartu Cap Jumat & Jejak Konsistensi (#EFE8D8) --}}
    <section id="gamifikasi" class="relative overflow-hidden bg-[#EFE8D8] py-16 lg:py-24">
        {{-- Elemen Dekoratif Pastoral: Awan Krem, Burung Terbang, Semak Sage & Terakota --}}
        <svg class="pointer-events-none absolute -left-8 top-8 hidden h-24 w-64 text-[#FAF5EB]/75 md:block" viewBox="0 0 260 96" fill="none" aria-hidden="true">
            <path d="M0 78C26 42 74 36 112 52C142 28 192 34 224 62C238 60 250 66 260 78H0Z" fill="currentColor"/>
        </svg>
        <svg class="pointer-events-none absolute right-8 top-10 hidden h-8 w-12 text-[#69A1D4]/75 sm:block" viewBox="0 0 48 30" fill="none" aria-hidden="true">
            <path d="M2 22C11 13 19 14 25 19C31 9 39 5 46 10C38 12 31 16 25 24C18 18 11 19 2 22Z" fill="currentColor"/>
        </svg>
        <svg class="pointer-events-none absolute right-24 top-20 hidden h-5 w-8 text-[#69A1D4]/45 lg:block" viewBox="0 0 48 30" fill="none" aria-hidden="true">
            <path d="M2 22C11 13 19 14 25 19C31 9 39 5 46 10C38 12 31 16 25 24C18 18 11 19 2 22Z" fill="currentColor"/>
        </svg>

        {{-- Semak Sage Kiri Bawah --}}
        <svg class="pointer-events-none absolute bottom-0 left-0 block h-10 w-60 sm:h-12 sm:w-72" viewBox="0 0 280 48" preserveAspectRatio="none" fill="none" aria-hidden="true">
            <path d="M0 48V18C26 8 54 12 76 26C98 10 132 14 156 30C180 18 212 24 238 48H0Z" fill="#C5CEAD" fill-opacity="0.85"/>
            <path d="M0 48V28C22 20 46 24 64 34C86 22 114 28 134 40C152 34 172 38 188 48H0Z" fill="#8FA36B" fill-opacity="0.72"/>
        </svg>

        {{-- Semak Terakota & Daun Kanan Bawah --}}
        <svg class="pointer-events-none absolute bottom-0 right-0 block h-10 w-56 sm:h-12 sm:w-72" viewBox="0 0 280 48" preserveAspectRatio="none" fill="none" aria-hidden="true">
            <path d="M280 48V16C252 6 224 14 204 26C184 14 154 18 134 32C112 24 88 30 68 48H280Z" fill="#E58565" fill-opacity="0.7"/>
            <path d="M280 48V28C258 22 236 28 218 38C198 30 176 34 158 48H280Z" fill="#D66A4A" fill-opacity="0.55"/>
        </svg>

        <div class="relative z-10 mx-auto max-w-6xl px-5 sm:px-8 lg:px-12">
            {{-- Header 2 Kolom + Underline Tabs (selaras dengan Seksi 2 & Seksi 3) --}}
            <div class="flex flex-col justify-between gap-6 border-b border-[#DDD5C7] pb-6 md:flex-row md:items-end">
                <div class="max-w-xl">
                    <p id="home-gamifikasi-eyebrow" class="text-[11px] font-bold uppercase tracking-[0.08em] text-[#6E824C]">
                        APRESIASI KONSISTENSI PARTISIPASI
                    </p>
                    <h2 id="home-gamifikasi-heading" class="mt-2 text-2xl font-bold leading-tight text-[#1E252B] sm:text-[32px]">
                        Kartu Cap Jumat &amp; Jejak Konsistensi
                    </h2>
                    <p id="home-gamifikasi-description" class="mt-2.5 text-sm leading-relaxed text-[#4E565E]">
                        Merayakan keaktifan dan konsistensi partisipasi mingguan kelas maupun siswa — bukan membandingkan besar nominal infak pribadi.
                    </p>
                </div>

                {{-- Minimalist Editorial Underline Tabs (sama seperti Seksi 2) --}}
                <div id="home-gamifikasi-tabs" class="flex items-center gap-6 text-xs font-semibold sm:text-[13px]" role="tablist" aria-label="Papan Peringkat Konsistensi">
                    <button id="home-lb-tab-rombel" type="button" data-lb-tab="rombel" class="cursor-pointer border-b-2 border-[#1E252B] pb-1.5 text-[#1E252B] transition">
                        Rombel
                    </button>
                    <button id="home-lb-tab-rayon" type="button" data-lb-tab="rayon" class="cursor-pointer border-b-2 border-transparent pb-1.5 text-[#7C7A72] transition hover:text-[#1E252B]">
                        Rayon
                    </button>
                </div>
            </div>

            <div class="mt-9 grid items-stretch gap-8 lg:grid-cols-12">
                {{-- Left (5 cols): Kartu Cap Jumat dengan Ornamen Sinar Pagi --}}
                <div class="flex flex-col lg:col-span-5">
                    <div id="home-kartu-cap-card" class="pb-dashboard-card relative flex flex-1 flex-col overflow-hidden">
                        <div class="relative flex items-center justify-between gap-3 overflow-hidden border-b border-[#EFE8D8] bg-[#FAF3E5] px-5 py-4">
                            {{-- Subtle Sunrise Watermark --}}
                            <svg class="pointer-events-none absolute -right-4 -top-5 h-20 w-24 text-[#E87B5A]/15" viewBox="0 0 120 90" fill="currentColor" aria-hidden="true">
                                <circle cx="80" cy="60" r="24"/>
                                <path d="M80 12V28M44 26L55 37M116 26L105 37M32 60H48" stroke="currentColor" stroke-width="5" stroke-linecap="round"/>
                            </svg>
                            <div class="relative z-10">
                                <p class="text-xs font-bold text-[#1E252B]">Kartu Cap Semester Ganjil</p>
                                <p class="text-[11px] text-[#7C7A72]">Contoh jejak partisipasi 8 Jumat</p>
                            </div>
                            <span id="home-kartu-cap-streak" class="relative z-10 inline-flex items-center gap-1 rounded-full border border-[#C5D6B0] bg-[#EDF3E4] px-2.5 py-0.5 text-[11px] font-bold text-[#4E6330]">
                                <span aria-hidden="true">&#9733;</span>
                                <span>5 Minggu Berturut</span>
                            </span>
                        </div>

                        <div class="flex flex-1 flex-col justify-between p-5">
                            <div class="grid grid-cols-4 gap-2.5">
                                @php
                                    $stamps = [
                                        ['label' => 'Jumat 1', 'status' => 'Hadir', 'style' => 'bg-[#EDF3E4] border-[#C5D6B0] text-[#4E6330]', 'done' => true],
                                        ['label' => 'Jumat 2', 'status' => 'Hadir', 'style' => 'bg-[#E7F1FC] border-[#B9D4F1] text-[#346392]', 'done' => true],
                                        ['label' => 'Jumat 3', 'status' => 'Hadir', 'style' => 'bg-[#EDF3E4] border-[#C5D6B0] text-[#4E6330]', 'done' => true],
                                        ['label' => 'Jumat 4', 'status' => 'Hadir', 'style' => 'bg-[#FCEAE3] border-[#F2C2B0] text-[#A84628]', 'done' => true],
                                        ['label' => 'Jumat 5', 'status' => 'Hadir', 'style' => 'bg-[#E7F1FC] border-[#B9D4F1] text-[#346392]', 'done' => true],
                                        ['label' => 'Jumat 6', 'status' => 'Mendatang', 'style' => 'bg-[#FAF7F0] border-dashed border-[#D6CFC0] text-[#7C7A72]', 'done' => false],
                                        ['label' => 'Jumat 7', 'status' => 'Mendatang', 'style' => 'bg-[#FAF7F0] border-dashed border-[#D6CFC0] text-[#7C7A72]', 'done' => false],
                                        ['label' => 'Jumat 8', 'status' => 'Mendatang', 'style' => 'bg-[#FAF7F0] border-dashed border-[#D6CFC0] text-[#7C7A72]', 'done' => false],
                                    ];
                                @endphp
                                @foreach ($stamps as $stamp)
                                    <div id="home-kartu-stamp-{{ $loop->index }}" class="flex flex-col items-center rounded-xl border px-2 py-3 text-center transition {{ $stamp['style'] }}">
                                        <span class="flex h-6 w-6 items-center justify-center rounded-full border border-current text-[11px] font-bold">
                                            {{ $stamp['done'] ? '✓' : '·' }}
                                        </span>
                                        <span class="mt-1.5 text-[10.5px] font-bold">{{ $stamp['label'] }}</span>
                                        <span class="text-[9.5px] opacity-80">{{ $stamp['status'] }}</span>
                                    </div>
                                @endforeach
                            </div>

                            <div class="mt-5 flex items-center justify-between border-t border-[#EFE8D8] pt-3.5 text-[11.5px] text-[#7C7A72]">
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="h-2 w-2 rounded-full bg-[#8FA36B]"></span>
                                    <span>Cap bertambah tiap setoran sah</span>
                                </span>
                                <span id="home-kartu-cap-total" class="tabular-nums font-bold text-[#4E6330]">5 / 8 Jumat</span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Right (7 cols): Kartu Papan Konsistensi dengan Strip Hangat & Medali --}}
                <div class="flex flex-col lg:col-span-7">
                    <div id="home-lb-card" class="pb-dashboard-card relative flex flex-1 flex-col overflow-hidden">
                        <div class="relative flex items-center justify-between gap-2 overflow-hidden border-b border-[#EFE8D8] bg-[#FAF3E5] px-6 py-4">
                            {{-- Subtle Leaf Accent --}}
                            <svg class="pointer-events-none absolute -bottom-2 right-20 h-14 w-24 text-[#8FA36B]/15" viewBox="0 0 100 56" fill="currentColor" aria-hidden="true">
                                <path d="M12 52C28 24 62 12 94 14C82 40 50 54 12 52Z"/>
                            </svg>
                            <div class="relative z-10">
                                <h3 class="text-base font-bold text-[#1E252B]" id="lb-heading">Rombel Paling Konsisten</h3>
                                <p class="text-xs text-[#7C7A72]">Berdasarkan persentase keaktifan setoran mingguan</p>
                            </div>
                        </div>

                        <div class="flex flex-1 flex-col justify-between p-6">
                            @php
                                $lbBarColors = ['bg-[#8FA36B]', 'bg-[#E87B5A]', 'bg-[#69A1D4]'];
                                $lbRankStyles = [
                                    'bg-[#EDF3E4] text-[#4E6330] border-[#C5D6B0]',
                                    'bg-[#FCEAE3] text-[#A84628] border-[#F2C2B0]',
                                    'bg-[#E7F1FC] text-[#346392] border-[#B9D4F1]',
                                ];
                            @endphp
                            <div id="home-lb-panel-rombel" data-lb-panel="rombel" class="space-y-5">
                                @forelse ($rombelLeaderboard as $idx => $row)
                                    @php
                                        $rankNum = str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT);
                                        $rankBg = $lbRankStyles[$idx] ?? 'bg-[#FAF5EB] text-[#4E565E] border-[#DDD5C7]';
                                        $barCol = $lbBarColors[$idx % 3];
                                    @endphp
                                    <div id="home-lb-rombel-item-{{ $idx }}">
                                        <div class="flex items-center justify-between gap-3">
                                            <div class="flex items-center gap-3">
                                                <span id="home-lb-rombel-rank-{{ $idx }}" class="tabular-nums flex h-7 w-7 items-center justify-center rounded-lg border text-xs font-extrabold {{ $rankBg }}">{{ $rankNum }}</span>
                                                <span id="home-lb-rombel-name-{{ $idx }}" class="text-sm font-bold text-[#1E252B]">{{ $row['name'] }}</span>
                                            </div>
                                            <div class="flex items-center gap-2.5">
                                                @if ($row['satu_kelas_kompak'])
                                                    <span id="home-lb-rombel-badge-{{ $idx }}" class="hidden rounded-full border border-[#C5D6B0] bg-[#EDF3E4] px-2.5 py-0.5 text-[11px] font-semibold text-[#4E6330] sm:inline-flex">Satu Kelas Kompak</span>
                                                @endif
                                                <span id="home-lb-rombel-score-{{ $idx }}" class="tabular-nums text-sm font-extrabold text-[#1E252B]">{{ number_format((float) $row['total_points'], 1) }} pts &middot; {{ $row['consistency_pct'] }}%</span>
                                            </div>
                                        </div>
                                        <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-[#EFE8D8]">
                                            <div class="h-full rounded-full {{ $barCol }}" style="width: {{ $row['consistency_pct'] }}%"></div>
                                        </div>
                                    </div>
                                @empty
                                    <p id="home-lb-rombel-empty" class="py-6 text-center text-xs text-[#7C7A72]">Belum ada peringkat rombel terverifikasi.</p>
                                @endforelse
                            </div>

                            <div id="home-lb-panel-rayon" data-lb-panel="rayon" class="hidden space-y-5">
                                @forelse ($rayonLeaderboard as $idx => $row)
                                    @php
                                        $rankNum = str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT);
                                        $rankBg = $lbRankStyles[$idx] ?? 'bg-[#FAF5EB] text-[#4E565E] border-[#DDD5C7]';
                                        $barCol = $lbBarColors[$idx % 3];
                                    @endphp
                                    <div id="home-lb-rayon-item-{{ $idx }}">
                                        <div class="flex items-center justify-between gap-3">
                                            <div class="flex items-center gap-3">
                                                <span id="home-lb-rayon-rank-{{ $idx }}" class="tabular-nums flex h-7 w-7 items-center justify-center rounded-lg border text-xs font-extrabold {{ $rankBg }}">{{ $rankNum }}</span>
                                                <span id="home-lb-rayon-name-{{ $idx }}" class="text-sm font-bold text-[#1E252B]">{{ $row['name'] }}</span>
                                            </div>
                                            <div class="flex items-center gap-2.5">
                                                @if ($row['rayon_teraktif'])
                                                    <span id="home-lb-rayon-badge-{{ $idx }}" class="hidden rounded-full border border-[#C5D6B0] bg-[#EDF3E4] px-2.5 py-0.5 text-[11px] font-semibold text-[#4E6330] sm:inline-flex">Rayon Teraktif</span>
                                                @endif
                                                <span id="home-lb-rayon-score-{{ $idx }}" class="tabular-nums text-sm font-extrabold text-[#1E252B]">{{ number_format((float) $row['total_points'], 1) }} pts &middot; {{ $row['consistency_pct'] }}%</span>
                                            </div>
                                        </div>
                                        <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-[#EFE8D8]">
                                            <div class="h-full rounded-full {{ $barCol }}" style="width: {{ $row['consistency_pct'] }}%"></div>
                                        </div>
                                    </div>
                                @empty
                                    <p id="home-lb-rayon-empty" class="py-6 text-center text-xs text-[#7C7A72]">Belum ada peringkat rayon terverifikasi.</p>
                                @endforelse
                            </div>

                            <div class="mt-6 flex flex-wrap items-center justify-between gap-2 border-t border-[#EFE8D8] pt-3.5 text-xs text-[#7C7A72]">
                                <span>Pemeringkatan berbasis persentase partisipasi rombel &amp; rayon, bukan nominal rupiah.</span>
                                <a id="home-gamifikasi-link-detail" href="{{ route('gamifikasi.index') }}" class="font-semibold text-[#1E252B] transition hover:text-[#E87B5A]">Lihat detail &rarr;</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Seksi 6: Pengajuan Bantuan & Pelacakan Tiket (#FAF5EB) --}}
    <section id="ajukan-bantuan" class="bg-[#FAF5EB] py-16 lg:py-24">
        <div class="mx-auto max-w-6xl px-5 sm:px-8 lg:px-12">
            <div class="grid gap-10 lg:grid-cols-12 lg:items-start">
                {{-- Left Column (6 cols) --}}
                <div class="lg:col-span-6 lg:pr-6">
                    <p id="home-bantuan-eyebrow" class="text-[11px] font-bold uppercase tracking-[0.08em] text-[#E87B5A]">
                        PENGAJUAN BANTUAN &amp; PELACAKAN TIKET
                    </p>
                    <h2 id="home-bantuan-heading" class="mt-2 text-2xl font-bold leading-tight text-[#1E252B] sm:text-[32px]">
                        Butuh Bantuan untuk Siswa atau Warga Sekitar?
                    </h2>
                    <p id="home-bantuan-description" class="mt-3 text-sm leading-relaxed text-[#4E565E]">
                        Siswa, warga sekolah, maupun warga sekitar tanpa akun dapat mengajukan permohonan bantuan dengan melampirkan dokumen pendukung. Setiap pengajuan mendapatkan kode tiket untuk dipantau secara transparan.
                    </p>

                    <div class="mt-6 flex flex-wrap items-center gap-4">
                        <a id="home-bantuan-btn-create" href="{{ route('bantuan.create') }}" class="inline-flex items-center gap-2 rounded-full bg-[#E87B5A] px-6 py-3 text-sm font-semibold text-white transition hover:bg-[#D66A4A]">
                            <span>Ajukan Bantuan</span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                        <span class="text-xs text-[#7C7A72]">Tanpa perlu akun untuk warga</span>
                    </div>
                </div>

                {{-- Right Column (6 cols): Ticket Tracker --}}
                <div id="lacak-tiket" class="lg:col-span-6 lg:border-l lg:border-[#DDD5C7] lg:pl-10">
                    <p id="home-lacak-eyebrow" class="text-[11px] font-bold uppercase tracking-[0.08em] text-[#7C7A72]">
                        SUDAH MENGAJUKAN? LACAK STATUS DENGAN KODE TIKET
                    </p>

                    <form id="home-lacak-form" method="GET" action="{{ route('bantuan.track') }}" class="mt-3 flex flex-col gap-2.5 sm:flex-row">
                        <input
                            id="home-lacak-input-ticket"
                            type="text"
                            name="ticket_code"
                            placeholder="Contoh: PB-TIKET-2026-AB3K9M"
                            class="w-full rounded-full border border-[#D5CEC0] bg-white px-4 py-2.5 text-sm text-[#1E252B] placeholder:text-[#7C7A72] focus:border-[#232F3A] focus:outline-none"
                        >
                        <button id="home-lacak-btn-submit" type="submit" class="shrink-0 cursor-pointer rounded-full bg-[#232F3A] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#161F27]">
                            Lacak Tiket
                        </button>
                    </form>

                    {{-- Vertical 4-Stage Status Preview --}}
                    <div id="home-lacak-stages" class="mt-6 space-y-4">
                        <div id="home-lacak-stage-1" class="flex items-start gap-3">
                            <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#8FA36B] text-[10px] font-bold text-white">✓</span>
                            <div>
                                <p class="text-xs font-bold text-[#1E252B]">Pengajuan Diterima Sistem</p>
                                <p class="text-[11px] text-[#7C7A72]">Kode tiket terbit otomatis setelah formulir dikirim</p>
                            </div>
                        </div>

                        <div id="home-lacak-stage-2" class="flex items-start gap-3">
                            <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#8FA36B] text-[10px] font-bold text-white">✓</span>
                            <div>
                                <p class="text-xs font-bold text-[#1E252B]">Pemeriksaan Kelayakan oleh Guru PJ</p>
                                <p class="text-[11px] text-[#7C7A72]">Verifikasi dokumen &amp; alasan permohonan bantuan</p>
                            </div>
                        </div>

                        <div id="home-lacak-stage-3" class="flex items-start gap-3">
                            <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#E87B5A] text-[10px] font-bold text-white">3</span>
                            <div>
                                <p class="text-xs font-bold text-[#1E252B]">Keputusan Kepala Sekolah</p>
                                <p class="text-[11px] text-[#7C7A72]">Persetujuan nominal &amp; sumber dana bantuan</p>
                            </div>
                        </div>

                        <div id="home-lacak-stage-4" class="flex items-start gap-3">
                            <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full border border-[#C5BEB0] bg-white text-[10px] font-bold text-[#7C7A72]">4</span>
                            <div>
                                <p class="text-xs font-bold text-[#1E252B]">Dana Disalurkan &amp; Nota Terbit</p>
                                <p class="text-[11px] text-[#7C7A72]">Tercatat resmi pada laporan pengeluaran sekolah</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Seksi 7: Footer Pastoral --}}
    <x-footer />
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('[data-fund-filter]').forEach((btn) => {
    btn.addEventListener('click', () => {
        const filter = btn.getAttribute('data-fund-filter');
        document.querySelectorAll('[data-fund-filter]').forEach((tab) => {
            tab.classList.remove('border-[#1E252B]', 'text-[#1E252B]');
            tab.classList.add('border-transparent', 'text-[#7C7A72]');
        });
        btn.classList.add('border-[#1E252B]', 'text-[#1E252B]');
        btn.classList.remove('border-transparent', 'text-[#7C7A72]');

        document.querySelectorAll('[data-fund-type]').forEach((row) => {
            const type = row.getAttribute('data-fund-type');
            row.style.display = (filter === 'all' || type === filter) ? '' : 'none';
        });
    });
});

const lbTitles = {
    rombel: 'Rombel Paling Konsisten',
    rayon: 'Rayon Paling Konsisten',
};

document.querySelectorAll('[data-lb-tab]').forEach((tab) => {
    tab.addEventListener('click', () => {
        const target = tab.getAttribute('data-lb-tab');
        document.querySelectorAll('[data-lb-tab]').forEach((btn) => {
            btn.classList.remove('border-[#1E252B]', 'text-[#1E252B]');
            btn.classList.add('border-transparent', 'text-[#7C7A72]');
        });
        tab.classList.add('border-[#1E252B]', 'text-[#1E252B]');
        tab.classList.remove('border-transparent', 'text-[#7C7A72]');

        const heading = document.getElementById('lb-heading');
        if (heading && lbTitles[target]) {
            heading.textContent = lbTitles[target];
        }

        document.querySelectorAll('[data-lb-panel]').forEach((panel) => {
            panel.classList.toggle('hidden', panel.getAttribute('data-lb-panel') !== target);
        });
    });
});
</script>
@endpush
