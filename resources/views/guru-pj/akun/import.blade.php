@extends('layouts.app')

@section('title', 'Impor Akun Siswa via Excel — Pagi Berbagi')

@section('nav_links')
    <a id="akun-import-nav-verifikasi" href="{{ route('guru-pj.verifikasi.index') }}" class="text-white/85 transition hover:text-white">Verifikasi Setoran</a>
    <a id="akun-import-nav-akun" href="{{ route('guru-pj.akun.index') }}" class="border-b-2 border-white pb-1 font-semibold text-white">Kelola Akun</a>
    <a id="akun-import-nav-rombel" href="{{ route('guru-pj.rombel.index') }}" class="text-white/85 transition hover:text-white">Rombel &amp; Rayon</a>
@endsection

@section('hero_eyebrow', 'IMPOR MASSAL EXCEL')
@section('hero_title', 'Impor Akun Siswa (.xlsx)')
@section('hero_subtitle', 'Unggah file Excel untuk memeriksa pratinjau validasi sebelum disimpan ke database.')

@section('hero_actions')
    <a id="akun-import-hero-template" href="{{ route('guru-pj.akun.import.template') }}" class="inline-flex items-center gap-2 rounded-full border border-[#2C343C] bg-white px-5 py-2.5 text-sm font-bold text-[#1E252B] shadow-xs transition hover:bg-[#FAF5EB]">
        Unduh Template Excel (.xlsx)
    </a>
    <a id="akun-import-hero-back" href="{{ route('guru-pj.akun.index') }}" class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-white/25">
        <span aria-hidden="true">&larr;</span>
        <span>Kembali</span>
    </a>
@endsection

@section('content')
    <div id="akun-import-container" class="mx-auto max-w-3xl space-y-6">
        {{-- Panduan Format Kolom & Kebijakan All-or-Nothing --}}
        <section id="akun-import-guide-section" class="pb-dashboard-card p-6 sm:p-7">
            <p id="akun-import-guide-eyebrow" class="text-[11px] font-bold uppercase tracking-[0.1em] text-[#4A80B0]">PANDUAN IMPOR EXCEL</p>
            <h2 id="akun-import-guide-heading" class="mt-1.5 text-lg font-extrabold text-[#1E252B]">Ketentuan Template &amp; Validasi All-or-Nothing</h2>

            <ul id="akun-import-guide-list" class="mt-4 space-y-2 text-sm text-[#4E565E]">
                <li>1. Gunakan template resmi berformat <code class="font-mono text-xs text-[#1E252B]">.xlsx</code> dengan header kolom: <code class="font-mono text-xs text-[#1E252B]">nis</code>, <code class="font-mono text-xs text-[#1E252B]">nama</code>, <code class="font-mono text-xs text-[#1E252B]">rombel</code>, <code class="font-mono text-xs text-[#1E252B]">tahun_ajaran</code>, <code class="font-mono text-xs text-[#1E252B]">rayon</code>.</li>
                <li>2. Sheet 2 (<strong>Referensi</strong>) pada template memuat daftar Rombel dan Rayon yang aktif di database agar penulisan nama cocok.</li>
                <li>3. Kebijakan <strong>all-or-nothing</strong>: jika terdapat minimal 1 baris bermasalah pada pratinjau, seluruh impor ditahan sampai file diperbaiki.</li>
                <li>4. Batas unggahan maksimal <strong>2 MB</strong> dan <strong>500 baris</strong> data siswa per unggahan.</li>
            </ul>
        </section>

        {{-- Form Unggah File Excel --}}
        <section id="akun-import-upload-section" class="pb-notebook-card p-6 sm:p-8">
            <h2 id="akun-import-upload-heading" class="text-lg font-extrabold text-[#1E252B]">Unggah File Excel Siswa</h2>
            <p id="akun-import-upload-subtitle" class="mt-1 text-xs text-[#7C7A72]">Setelah diunggah, sistem akan menampilkan tabel pratinjau seluruh baris sebelum menyimpan apa pun.</p>

            @if ($errors->any())
                <div id="akun-import-errors" class="mt-5 rounded-xl border border-[#F2C2B0] bg-[#FCEAE3] px-4 py-3 text-xs font-medium text-[#A84628]" role="alert">
                    <ul class="list-disc space-y-1 pl-4">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form id="akun-import-form" method="POST" action="{{ route('guru-pj.akun.import.preview') }}" enctype="multipart/form-data" class="mt-6 space-y-5">
                @csrf

                <div>
                    <label for="file" class="block text-xs font-bold text-[#1E252B]">Pilih File Excel (.xlsx)</label>
                    <input
                        id="file"
                        name="file"
                        type="file"
                        accept=".xlsx"
                        required
                        class="mt-2 block w-full cursor-pointer rounded-xl border border-dashed border-[#2C343C] bg-[#FAF5EB] px-4 py-6 text-sm text-[#4E565E] file:mr-4 file:cursor-pointer file:rounded-full file:border-0 file:bg-[#232F3A] file:px-4 file:py-2 file:text-xs file:font-bold file:text-white hover:file:bg-[#161F27]"
                    >
                </div>

                <div class="flex flex-wrap items-center justify-end gap-3">
                    <a id="akun-import-btn-template" href="{{ route('guru-pj.akun.import.template') }}" class="rounded-full border border-[#DDD5C7] bg-white px-5 py-2.5 text-sm font-semibold text-[#1E252B] transition hover:bg-[#FAF5EB]">
                        Unduh Template
                    </a>
                    <button id="akun-import-btn-submit" type="submit" class="cursor-pointer rounded-full bg-[#E87B5A] px-6 py-2.5 text-sm font-bold text-white transition hover:bg-[#D66A4A]">
                        Unggah &amp; Pratinjau
                    </button>
                </div>
            </form>
        </section>
    </div>
@endsection
