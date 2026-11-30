@extends('layouts.app')

@section('title', 'Pratinjau Impor Siswa — Pagi Berbagi')

@section('nav_links')
    <a id="akun-import-preview-nav-verifikasi" href="{{ route('guru-pj.verifikasi.index') }}" class="text-white/85 transition hover:text-white">Verifikasi Setoran</a>
    <a id="akun-import-preview-nav-akun" href="{{ route('guru-pj.akun.index') }}" class="border-b-2 border-white pb-1 font-semibold text-white">Kelola Akun</a>
    <a id="akun-import-preview-nav-rombel" href="{{ route('guru-pj.rombel.index') }}" class="text-white/85 transition hover:text-white">Rombel &amp; Rayon</a>
@endsection

@section('hero_eyebrow', 'PRATINJAU IMPOR EXCEL')
@section('hero_title', 'Hasil Validasi File Excel')
@section('hero_subtitle', 'Periksa seluruh baris sebelum menyimpan akun ke database.')

@section('hero_actions')
    <a id="akun-import-preview-hero-reupload" href="{{ route('guru-pj.akun.import.form') }}" class="inline-flex items-center gap-1.5 rounded-full bg-white px-5 py-2.5 text-sm font-bold text-[#1E252B] shadow-xs transition hover:bg-[#FAF5EB]">
        Unggah Ulang File
    </a>
@endsection

@section('content')
    @php
        $summary = $preview['summary'] ?? ['total' => 0, 'valid' => 0, 'invalid' => 0];
        $rows = $preview['rows'] ?? [];
        $canConfirm = (bool) ($preview['can_confirm'] ?? false);
    @endphp

    <div id="akun-import-preview-container" class="space-y-6">
        {{-- Ringkasan Angka Pratinjau --}}
        <section id="akun-import-preview-summary" class="grid gap-4 sm:grid-cols-3">
            <div id="akun-import-preview-card-total" class="pb-dashboard-card p-5">
                <p class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Total Baris</p>
                <p id="akun-import-preview-total-count" class="tabular-nums mt-1 text-3xl font-extrabold text-[#1E252B]">{{ $summary['total'] }}</p>
            </div>
            <div id="akun-import-preview-card-valid" class="rounded-2xl border border-[#C5D6B0] bg-[#EDF3E4] p-5">
                <p class="text-[11px] font-bold uppercase tracking-wider text-[#4E6330]">Baris Valid</p>
                <p id="akun-import-preview-valid-count" class="tabular-nums mt-1 text-3xl font-extrabold text-[#4E6330]">{{ $summary['valid'] }}</p>
            </div>
            <div id="akun-import-preview-card-invalid" class="rounded-2xl border p-5 {{ $summary['invalid'] > 0 ? 'border-[#F2C2B0] bg-[#FCEAE3]' : 'border-[#E5DEC9] bg-white' }}">
                <p class="text-[11px] font-bold uppercase tracking-wider {{ $summary['invalid'] > 0 ? 'text-[#A84628]' : 'text-[#7C7A72]' }}">Baris Gagal</p>
                <p id="akun-import-preview-invalid-count" class="tabular-nums mt-1 text-3xl font-extrabold {{ $summary['invalid'] > 0 ? 'text-[#A84628]' : 'text-[#1E252B]' }}">{{ $summary['invalid'] }}</p>
            </div>
        </section>

        {{-- Status All-or-Nothing & Tombol Konfirmasi --}}
        @if ($summary['invalid'] > 0)
            <section id="akun-import-preview-error-banner" class="rounded-2xl border border-[#F2C2B0] bg-[#FCEAE3] px-5 py-4 text-[#A84628]" role="alert">
                <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div>
                        <h2 id="akun-import-preview-error-heading" class="text-sm font-extrabold">
                            Impor tidak dapat dilanjutkan karena masih ada {{ $summary['invalid'] }} baris bermasalah.
                        </h2>
                        <p id="akun-import-preview-error-desc" class="mt-1 text-xs">
                            Sesuai kebijakan <strong>all-or-nothing</strong>, perbaiki baris gagal pada file Excel Anda lalu unggah ulang. Belum ada data yang disimpan.
                        </p>
                    </div>
                    <div class="flex shrink-0 flex-wrap items-center gap-2.5">
                        <button id="akun-import-preview-btn-confirm-disabled" type="button" disabled class="cursor-not-allowed rounded-full bg-[#E87B5A]/45 px-5 py-2.5 text-xs font-bold text-white">
                            Konfirmasi &amp; Simpan Impor
                        </button>
                        <a id="akun-import-preview-btn-reupload" href="{{ route('guru-pj.akun.import.form') }}" class="rounded-full border border-[#F2C2B0] bg-white px-5 py-2.5 text-xs font-bold text-[#A84628] transition hover:bg-[#FAF5EB]">
                            Unggah Ulang File
                        </a>
                    </div>
                </div>
            </section>
        @elseif ($canConfirm)
            <section id="akun-import-preview-ready-banner" class="rounded-2xl border border-[#C5D6B0] bg-[#EDF3E4] px-5 py-4 text-[#4E6330]">
                <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div>
                        <h2 id="akun-import-preview-ready-heading" class="text-sm font-extrabold">
                            Seluruh {{ $summary['valid'] }} baris data siswa valid dan siap disimpan!
                        </h2>
                        <p id="akun-import-preview-ready-desc" class="mt-1 text-xs">
                            Kata sandi awal acak akan dibuat untuk setiap siswa dan dapat diunduh satu kali dalam format Excel setelah konfirmasi.
                        </p>
                    </div>
                    <form id="akun-import-preview-confirm-form" method="POST" action="{{ route('guru-pj.akun.import.confirm') }}" class="shrink-0">
                        @csrf
                        <button id="akun-import-preview-btn-confirm" type="submit" class="cursor-pointer rounded-full bg-[#E87B5A] px-6 py-2.5 text-sm font-bold text-white shadow-xs transition hover:bg-[#D66A4A]">
                            Konfirmasi &amp; Simpan {{ $summary['valid'] }} Akun Siswa
                        </button>
                    </form>
                </div>
            </section>
        @endif

        {{-- Tabel Pratinjau Baris --}}
        <section id="akun-import-preview-table-section" class="pb-dashboard-card overflow-hidden">
            <div class="overflow-x-auto px-6 py-4">
                <table id="akun-import-preview-table" class="w-full border-collapse text-left">
                    <thead id="akun-import-preview-table-head">
                        <tr id="akun-import-preview-table-head-row" class="border-b border-[#DDD5C7] text-[11px] font-semibold uppercase tracking-[0.06em] text-[#7C7A72]">
                            <th class="py-3 pr-4">Baris</th>
                            <th class="py-3 pr-4">NIS</th>
                            <th class="py-3 pr-4">Nama</th>
                            <th class="py-3 pr-4">Rombel</th>
                            <th class="py-3 pr-4">Rayon</th>
                            <th class="py-3 pr-4">Status</th>
                            <th class="py-3">Keterangan / Alasan Error</th>
                        </tr>
                    </thead>
                    <tbody id="akun-import-preview-table-body" class="divide-y divide-[#DDD5C7] text-sm">
                        @foreach ($rows as $row)
                            <tr id="akun-import-preview-row-{{ $loop->index }}" class="{{ ($row['valid'] ?? false) ? '' : 'bg-[#FCEAE3]/45' }}">
                                <td class="tabular-nums py-3.5 pr-4 text-xs font-semibold text-[#7C7A72]">
                                    #{{ $row['row_number'] }}
                                </td>
                                <td class="tabular-nums py-3.5 pr-4 font-mono text-xs font-bold text-[#1E252B]">
                                    {{ $row['nis'] !== '' ? $row['nis'] : '-' }}
                                </td>
                                <td class="py-3.5 pr-4 font-semibold text-[#1E252B]">
                                    {{ $row['name'] !== '' ? $row['name'] : '-' }}
                                </td>
                                <td class="py-3.5 pr-4 text-xs text-[#4E565E]">
                                    {{ $row['rombel_label'] !== '' ? $row['rombel_label'] : '-' }}
                                </td>
                                <td class="py-3.5 pr-4 text-xs text-[#4E565E]">
                                    {{ $row['rayon_label'] !== '' ? $row['rayon_label'] : '-' }}
                                </td>
                                <td class="whitespace-nowrap py-3.5 pr-4">
                                    @if ($row['valid'] ?? false)
                                        <span id="akun-import-preview-status-{{ $loop->index }}" class="inline-flex rounded-full border border-[#C5D6B0] bg-[#EDF3E4] px-2.5 py-0.5 text-[11px] font-bold text-[#4E6330]">
                                            Valid
                                        </span>
                                    @else
                                        <span id="akun-import-preview-status-{{ $loop->index }}" class="inline-flex rounded-full border border-[#F2C2B0] bg-[#FCEAE3] px-2.5 py-0.5 text-[11px] font-bold text-[#A84628]">
                                            Gagal
                                        </span>
                                    @endif
                                </td>
                                <td id="akun-import-preview-message-{{ $loop->index }}" class="py-3.5 text-xs">
                                    @if ($row['valid'] ?? false)
                                        <span class="text-[#6E824C]">Siap disimpan</span>
                                    @else
                                        <ul class="list-disc space-y-0.5 pl-4 font-medium text-[#A84628]">
                                            @foreach ($row['errors'] ?? [] as $err)
                                                <li>{{ $err }}</li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
