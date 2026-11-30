@extends('layouts.app')

@section('title', 'Kelola Rayon & Pembina — Pagi Berbagi')

@section('nav_links')
    <a id="rayon-nav-verifikasi" href="{{ route('guru-pj.verifikasi.index') }}" class="text-white/85 transition hover:text-white">Verifikasi Setoran</a>
    <a id="rayon-nav-akun" href="{{ route('guru-pj.akun.index') }}" class="text-white/85 transition hover:text-white">Kelola Akun</a>
    <a id="rayon-nav-rombel" href="{{ route('guru-pj.rombel.index') }}" class="border-b-2 border-white pb-1 font-semibold text-white">Rombel &amp; Rayon</a>
    <span id="rayon-nav-pengeluaran" class="cursor-default text-white/75" title="Hadir di US-16">Pengeluaran</span>
    <span id="rayon-nav-campaign" class="cursor-default text-white/75" title="Hadir di US-19">Campaign</span>
@endsection

@section('hero_eyebrow', 'DATA MASTER SEKOLAH')
@section('hero_title', 'Kelola Rayon & Pembina')
@section('hero_subtitle', 'Atur daftar rayon siswa beserta kode unik dan nama pembina rayon.')

@section('hero_actions')
    <a id="rayon-btn-rombel" href="{{ route('guru-pj.rombel.index') }}" class="inline-flex items-center gap-1.5 rounded-full bg-white px-5 py-2.5 text-sm font-bold text-[#1E252B] shadow-xs transition hover:bg-[#FAF5EB]">
        <span aria-hidden="true">&larr;</span>
        <span>Kelola Rombel</span>
    </a>
@endsection

@section('content')
    <div id="rayon-container" class="space-y-6">
        {{-- Sub-navigasi Data Master --}}
        <div id="rayon-subnav" class="flex items-center gap-6 border-b border-[#DDD5C7] text-xs font-semibold sm:text-sm">
            <a id="rayon-subnav-rombel" href="{{ route('guru-pj.rombel.index') }}" class="border-b-2 border-transparent pb-2.5 text-[#7C7A72] transition hover:text-[#1E252B]">
                Rombel &amp; Tahun Ajaran
            </a>
            <a id="rayon-subnav-rayon" href="{{ route('guru-pj.rayon.index') }}" class="border-b-2 border-[#1E252B] pb-2.5 text-[#1E252B]">
                Rayon &amp; Pembina
            </a>
        </div>

        @if ($errors->any())
            <div id="rayon-errors" class="rounded-2xl border border-[#F2C2B0] bg-[#FCEAE3] px-5 py-4 text-xs font-medium text-[#A84628]" role="alert">
                <ul class="list-disc space-y-1 pl-4">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Form Tambah Rayon --}}
        <section id="rayon-create-section" class="pb-notebook-card p-5 sm:p-6">
            <p id="rayon-create-eyebrow" class="text-[11px] font-bold uppercase tracking-[0.1em] text-[#4A80B0]">TAMBAH RAYON BARU</p>
            <h2 id="rayon-create-heading" class="mt-1 text-base font-extrabold text-[#1E252B]">Data Rayon &amp; Pembina</h2>

            <form id="rayon-create-form" method="POST" action="{{ route('guru-pj.rayon.store') }}" class="mt-4 grid gap-4 md:grid-cols-12 md:items-end">
                @csrf

                <div class="md:col-span-3">
                    <label for="code" class="block text-xs font-bold text-[#1E252B]">Kode Rayon</label>
                    <input
                        id="code"
                        name="code"
                        type="text"
                        value="{{ old('code') }}"
                        required
                        maxlength="50"
                        placeholder="Contoh: CIA-2"
                        class="mt-1.5 w-full rounded-xl border border-[#DDD5C7] bg-white px-3.5 py-2.5 font-mono text-sm uppercase text-[#1E252B] placeholder-[#9B968C] focus:border-[#5A90C2] focus:outline-none"
                    >
                </div>

                <div class="md:col-span-3">
                    <label for="name" class="block text-xs font-bold text-[#1E252B]">Nama Rayon</label>
                    <input
                        id="name"
                        name="name"
                        type="text"
                        value="{{ old('name') }}"
                        required
                        maxlength="100"
                        placeholder="Contoh: Ciawi 2"
                        class="mt-1.5 w-full rounded-xl border border-[#DDD5C7] bg-white px-3.5 py-2.5 text-sm text-[#1E252B] placeholder-[#9B968C] focus:border-[#5A90C2] focus:outline-none"
                    >
                </div>

                <div class="md:col-span-3">
                    <label for="mentor_name" class="block text-xs font-bold text-[#1E252B]">Nama Pembina</label>
                    <input
                        id="mentor_name"
                        name="mentor_name"
                        type="text"
                        value="{{ old('mentor_name') }}"
                        required
                        maxlength="120"
                        placeholder="Nama pembina rayon"
                        class="mt-1.5 w-full rounded-xl border border-[#DDD5C7] bg-white px-3.5 py-2.5 text-sm text-[#1E252B] placeholder-[#9B968C] focus:border-[#5A90C2] focus:outline-none"
                    >
                </div>

                <div class="md:col-span-3">
                    <button id="rayon-create-submit" type="submit" class="w-full cursor-pointer rounded-full bg-[#E87B5A] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#D66A4A]">
                        + Tambah Rayon
                    </button>
                </div>
            </form>
        </section>

        {{-- Tabel Editorial Daftar Rayon --}}
        <section id="rayon-table-section" class="pb-dashboard-card overflow-hidden">
            <div class="overflow-x-auto px-6 py-4">
                <table id="rayon-table" class="w-full border-collapse text-left">
                    <thead id="rayon-table-head">
                        <tr id="rayon-table-head-row" class="border-b border-[#DDD5C7] text-[11px] font-semibold uppercase tracking-[0.06em] text-[#7C7A72]">
                            <th class="py-3 pr-4">Kode</th>
                            <th class="py-3 pr-4">Nama Rayon</th>
                            <th class="py-3 pr-4">Pembina Rayon</th>
                            <th class="py-3 pr-4">Siswa Aktif</th>
                            <th class="py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="rayon-table-body" class="divide-y divide-[#DDD5C7] text-sm">
                        @forelse ($rayons as $rayon)
                            <tr id="rayon-row-{{ $rayon->id }}" class="transition hover:bg-[#FAF5EB]/55">
                                <td id="rayon-code-{{ $rayon->id }}" class="whitespace-nowrap py-4 pr-4 font-mono text-xs font-bold text-[#346392]">
                                    {{ $rayon->code }}
                                </td>
                                <td id="rayon-name-{{ $rayon->id }}" class="py-4 pr-4 font-bold text-[#1E252B]">
                                    {{ $rayon->name }}
                                </td>
                                <td id="rayon-mentor-{{ $rayon->id }}" class="py-4 pr-4 text-xs text-[#4E565E]">
                                    {{ $rayon->mentor_name }}
                                </td>
                                <td id="rayon-students-count-{{ $rayon->id }}" class="tabular-nums whitespace-nowrap py-4 pr-4 text-xs font-bold text-[#1E252B]">
                                    {{ $rayon->active_students_count }} siswa
                                </td>
                                <td class="py-4 text-right">
                                    <div class="flex flex-wrap justify-end gap-1.5 text-[11px] font-semibold">
                                        <button
                                            id="rayon-btn-edit-{{ $rayon->id }}"
                                            type="button"
                                            data-edit-rayon="{{ $rayon->id }}"
                                            class="cursor-pointer rounded-lg border border-[#DDD5C7] bg-white px-2.5 py-1 text-[#1E252B] transition hover:bg-[#FAF5EB]"
                                        >
                                            Edit
                                        </button>

                                        <form id="rayon-form-delete-{{ $rayon->id }}" method="POST" action="{{ route('guru-pj.rayon.destroy', $rayon) }}" class="inline" onsubmit="return confirm('Hapus rayon {{ addslashes($rayon->name) }}? Hanya berhasil jika tidak direferensikan siswa.');">
                                            @csrf
                                            @method('DELETE')
                                            <button id="rayon-btn-delete-{{ $rayon->id }}" type="submit" class="cursor-pointer rounded-lg border border-[#F2C2B0] bg-white px-2.5 py-1 text-[#A84628] transition hover:bg-[#FCEAE3]">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>

                            {{-- Inline Edit Row --}}
                            <tr id="edit-rayon-row-{{ $rayon->id }}" class="hidden bg-[#FAF5EB]">
                                <td colspan="5" class="px-4 py-4">
                                    <form id="rayon-edit-form-{{ $rayon->id }}" method="POST" action="{{ route('guru-pj.rayon.update', $rayon) }}" class="grid gap-3 md:grid-cols-12 md:items-end">
                                        @csrf
                                        @method('PUT')
                                        <div class="md:col-span-3">
                                            <label for="rayon-edit-code-{{ $rayon->id }}" class="block text-[11px] font-bold text-[#1E252B]">Kode</label>
                                            <input id="rayon-edit-code-{{ $rayon->id }}" type="text" name="code" value="{{ $rayon->code }}" required maxlength="50" class="mt-1 w-full rounded-lg border border-[#DDD5C7] bg-white px-3 py-2 font-mono text-xs uppercase">
                                        </div>
                                        <div class="md:col-span-3">
                                            <label for="rayon-edit-name-{{ $rayon->id }}" class="block text-[11px] font-bold text-[#1E252B]">Nama Rayon</label>
                                            <input id="rayon-edit-name-{{ $rayon->id }}" type="text" name="name" value="{{ $rayon->name }}" required maxlength="100" class="mt-1 w-full rounded-lg border border-[#DDD5C7] bg-white px-3 py-2 text-xs">
                                        </div>
                                        <div class="md:col-span-3">
                                            <label for="rayon-edit-mentor-{{ $rayon->id }}" class="block text-[11px] font-bold text-[#1E252B]">Pembina</label>
                                            <input id="rayon-edit-mentor-{{ $rayon->id }}" type="text" name="mentor_name" value="{{ $rayon->mentor_name }}" required maxlength="120" class="mt-1 w-full rounded-lg border border-[#DDD5C7] bg-white px-3 py-2 text-xs">
                                        </div>
                                        <div class="flex gap-2 md:col-span-3">
                                            <button id="rayon-edit-submit-{{ $rayon->id }}" type="submit" class="cursor-pointer rounded-full bg-[#E87B5A] px-4 py-2 text-xs font-bold text-white">Simpan</button>
                                            <button id="rayon-edit-cancel-{{ $rayon->id }}" type="button" data-cancel-rayon="{{ $rayon->id }}" class="cursor-pointer rounded-full border border-[#DDD5C7] bg-white px-4 py-2 text-xs font-semibold text-[#4E565E]">Batal</button>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr id="rayon-table-empty-row">
                                <td colspan="5" class="py-12 text-center text-sm text-[#7C7A72]">
                                    Belum ada data rayon terdaftar.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('[data-edit-rayon]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const row = document.getElementById('edit-rayon-row-' + btn.dataset.editRayon);
            if (row) row.classList.toggle('hidden');
        });
    });

    document.querySelectorAll('[data-cancel-rayon]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const row = document.getElementById('edit-rayon-row-' + btn.dataset.cancelRayon);
            if (row) row.classList.add('hidden');
        });
    });
</script>
@endpush
