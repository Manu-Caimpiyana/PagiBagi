@extends('layouts.app')

@section('title', 'Buat Laporan Pengeluaran — Pagi Berbagi')

@section('header_hero')
    <div id="guru-pengeluaran-create-hero" class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p id="guru-pengeluaran-create-eyebrow" class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#E8F2FC]">
                PENGELOLAAN DANA
            </p>
            <h1 id="guru-pengeluaran-create-heading" class="mt-1 text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                Buat Laporan Pengeluaran
            </h1>
            <p id="guru-pengeluaran-create-subtitle" class="mt-1.5 text-sm text-[#E8F2FC]">
                Simpan rancangan sebagai Draft atau langsung ajukan persetujuan ke Kepala Sekolah.
            </p>
        </div>

        <a id="guru-pengeluaran-create-btn-back" href="{{ route('guru-pj.pengeluaran.index') }}" class="inline-flex items-center gap-1.5 rounded-full bg-white px-5 py-2.5 text-sm font-bold text-[#1E252B] shadow-xs transition hover:bg-[#FAF5EB]">
            <span aria-hidden="true">&larr;</span>
            <span>Kembali ke Daftar</span>
        </a>
    </div>
@endsection

@section('content')
    <div id="guru-pengeluaran-create-content" class="space-y-6">
        @if ($errors->any())
            <section id="guru-pengeluaran-create-errors" class="rounded-xl border border-[#F2C2B0] bg-[#FCEAE3] px-5 py-4 text-xs text-[#A84628]" role="alert">
                <ul class="list-disc space-y-1 pl-4">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </section>
        @endif

        <section id="guru-pengeluaran-create-form-section" class="pb-notebook-card overflow-hidden">
            <div class="border-b border-[#EFE8D8] bg-[#FAF3E5] px-6 py-4">
                <h2 id="guru-pengeluaran-create-form-heading" class="text-sm font-extrabold text-[#1E252B]">Formulir Laporan Pengeluaran</h2>
            </div>

            <form id="guru-pengeluaran-create-form" method="POST" action="{{ route('guru-pj.pengeluaran.store') }}" enctype="multipart/form-data" class="p-6">
                @csrf
                @include('guru-pj.pengeluaran.partials.form-fields')
            </form>
        </section>
    </div>
@endsection
