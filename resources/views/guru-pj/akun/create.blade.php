@extends('layouts.app')

@section('title', 'Tambah Akun Siswa — Pagi Berbagi')

@section('nav_links')
    <a id="akun-create-nav-verifikasi" href="{{ route('guru-pj.verifikasi.index') }}" class="text-white/85 transition hover:text-white">Verifikasi Setoran</a>
    <a id="akun-create-nav-akun" href="{{ route('guru-pj.akun.index') }}" class="border-b-2 border-white pb-1 font-semibold text-white">Kelola Akun</a>
    <a id="akun-create-nav-rombel" href="{{ route('guru-pj.rombel.index') }}" class="text-white/85 transition hover:text-white">Rombel &amp; Rayon</a>
@endsection

@section('hero_eyebrow', 'MANAJEMEN AKUN')
@section('hero_title', 'Tambah Akun Siswa Baru')
@section('hero_subtitle', 'Kata sandi awal acak 8 karakter akan dibuat otomatis dan wajib diganti saat login pertama.')

@section('hero_actions')
    <a id="akun-create-btn-back" href="{{ route('guru-pj.akun.index') }}" class="inline-flex items-center gap-1.5 rounded-full bg-white px-5 py-2.5 text-sm font-bold text-[#1E252B] shadow-xs transition hover:bg-[#FAF5EB]">
        <span aria-hidden="true">&larr;</span>
        <span>Kembali ke Daftar</span>
    </a>
@endsection

@section('content')
    <div id="akun-create-container" class="mx-auto max-w-2xl">
        <section id="akun-create-card" class="pb-notebook-card p-6 sm:p-8">
            <p id="akun-create-eyebrow" class="text-[11px] font-bold uppercase tracking-[0.1em] text-[#E87B5A]">
                FORMULIR AKUN SISWA
            </p>
            <h2 id="akun-create-heading" class="mt-1.5 text-xl font-extrabold text-[#1E252B]">Data Pokok Siswa</h2>

            @if ($errors->any())
                <div id="akun-create-errors" class="mt-5 rounded-xl border border-[#F2C2B0] bg-[#FCEAE3] px-4 py-3 text-xs font-medium text-[#A84628]" role="alert">
                    <ul class="list-disc space-y-1 pl-4">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form id="akun-create-form" method="POST" action="{{ route('guru-pj.akun.store') }}" class="mt-6 space-y-5">
                @csrf

                <div>
                    <label for="nis" class="block text-xs font-bold text-[#1E252B]">NIS</label>
                    <input
                        id="nis"
                        name="nis"
                        type="text"
                        value="{{ old('nis') }}"
                        required
                        maxlength="50"
                        placeholder="Contoh: 12408912"
                        class="tabular-nums mt-1.5 w-full rounded-xl border bg-white px-4 py-2.5 text-sm text-[#1E252B] placeholder-[#9B968C] focus:border-[#5A90C2] focus:outline-none {{ $errors->has('nis') ? 'border-[#E87B5A]' : 'border-[#DDD5C7]' }}"
                    >
                </div>

                <div>
                    <label for="name" class="block text-xs font-bold text-[#1E252B]">Nama Lengkap</label>
                    <input
                        id="name"
                        name="name"
                        type="text"
                        value="{{ old('name') }}"
                        required
                        maxlength="255"
                        placeholder="Nama lengkap sesuai absen sekolah"
                        class="mt-1.5 w-full rounded-xl border bg-white px-4 py-2.5 text-sm text-[#1E252B] placeholder-[#9B968C] focus:border-[#5A90C2] focus:outline-none {{ $errors->has('name') ? 'border-[#E87B5A]' : 'border-[#DDD5C7]' }}"
                    >
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="rombel_id" class="block text-xs font-bold text-[#1E252B]">Rombel</label>
                        <select
                            id="rombel_id"
                            name="rombel_id"
                            required
                            class="mt-1.5 w-full rounded-xl border bg-white px-3.5 py-2.5 text-sm text-[#1E252B] focus:border-[#5A90C2] focus:outline-none {{ $errors->has('rombel_id') ? 'border-[#E87B5A]' : 'border-[#DDD5C7]' }}"
                        >
                            <option value="">-- Pilih Rombel --</option>
                            @foreach ($rombels as $rombel)
                                <option value="{{ $rombel->id }}" @selected((string) old('rombel_id') === (string) $rombel->id)>
                                    {{ $rombel->name }} ({{ $rombel->academic_year }}){{ $rombel->is_active ? '' : ' [Nonaktif]' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="rayon_id" class="block text-xs font-bold text-[#1E252B]">Rayon</label>
                        <select
                            id="rayon_id"
                            name="rayon_id"
                            required
                            class="mt-1.5 w-full rounded-xl border bg-white px-3.5 py-2.5 text-sm text-[#1E252B] focus:border-[#5A90C2] focus:outline-none {{ $errors->has('rayon_id') ? 'border-[#E87B5A]' : 'border-[#DDD5C7]' }}"
                        >
                            <option value="">-- Pilih Rayon --</option>
                            @foreach ($rayons as $rayon)
                                <option value="{{ $rayon->id }}" @selected((string) old('rayon_id') === (string) $rayon->id)>
                                    {{ $rayon->name }} ({{ $rayon->code }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div id="akun-create-info-box" class="rounded-xl border border-[#B9D4F1] bg-[#E7F1FC] px-4 py-3 text-xs leading-relaxed text-[#346392]">
                    Akun baru dibuat dengan peran <strong>Siswa</strong>, status <strong>Aktif</strong>, dan kata sandi awal acak 8 karakter yang ditampilkan sekali setelah disimpan.
                </div>

                <div class="flex flex-wrap items-center justify-end gap-3 pt-2">
                    <a id="akun-create-btn-cancel" href="{{ route('guru-pj.akun.index') }}" class="rounded-full border border-[#DDD5C7] bg-white px-5 py-2.5 text-sm font-semibold text-[#4E565E] transition hover:bg-[#FAF5EB]">
                        Batal
                    </a>
                    <button id="akun-create-btn-submit" type="submit" class="cursor-pointer rounded-full bg-[#E87B5A] px-6 py-2.5 text-sm font-bold text-white transition hover:bg-[#D66A4A]">
                        Simpan Akun Siswa
                    </button>
                </div>
            </form>
        </section>
    </div>
@endsection
