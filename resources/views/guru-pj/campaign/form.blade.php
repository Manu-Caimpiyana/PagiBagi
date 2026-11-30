@extends('layouts.app')

@section('title', ($fund ? 'Edit Campaign — ' . $fund->name : 'Buat Campaign Baru') . ' — Pagi Berbagi')

@section('header_hero')
    <div id="guru-campaign-form-hero" class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p id="guru-campaign-form-eyebrow" class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#E8F2FC]">
                {{ $fund ? 'PERBARUI CAMPAIGN' : 'GALANG DANA BARU' }}
            </p>
            <h1 id="guru-campaign-form-heading" class="mt-1 text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                {{ $fund ? $fund->name : 'Buat Fundraising Campaign' }}
            </h1>
            <p id="guru-campaign-form-subtitle" class="mt-1.5 text-sm text-[#E8F2FC]">
                {{ $fund?->status === 'active'
                    ? 'Campaign sedang aktif: target & periode terkunci permanen, namun deskripsi dan sampul tetap dapat diperbarui.'
                    : 'Lengkapi informasi campaign lalu simpan sebagai draft atau ajukan persetujuan ke Kepala Sekolah.' }}
            </p>
        </div>

        <a id="guru-campaign-form-btn-back" href="{{ $fund ? route('guru-pj.campaign.show', $fund) : route('guru-pj.campaign.index') }}" class="inline-flex items-center gap-1.5 rounded-full bg-white px-5 py-2.5 text-sm font-bold text-[#1E252B] shadow-xs transition hover:bg-[#FAF5EB]">
            <span aria-hidden="true">&larr;</span>
            <span>Kembali</span>
        </a>
    </div>
@endsection

@section('content')
    @php
        $isActiveLocked = $fund?->status === 'active';
    @endphp

    <div id="guru-campaign-form-content" class="space-y-6">
        @if ($fund?->status === 'rejected' && $fund?->rejection_note)
            <section id="guru-campaign-form-rejection-alert" class="rounded-xl border border-[#F2C2B0] bg-[#FCEAE3] px-5 py-4 text-xs text-[#A84628]">
                <p class="font-extrabold uppercase tracking-wider">Alasan Penolakan Kepala Sekolah</p>
                <p id="guru-campaign-form-rejection-note" class="mt-1 whitespace-pre-line text-sm">{{ $fund->rejection_note }}</p>
            </section>
        @endif

        @if ($errors->any())
            <section id="guru-campaign-form-errors" class="rounded-xl border border-[#F2C2B0] bg-[#FCEAE3] px-5 py-4 text-xs text-[#A84628]" role="alert">
                <ul class="list-disc space-y-1 pl-4">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </section>
        @endif

        <section id="guru-campaign-form-section" class="pb-notebook-card overflow-hidden">
            <div class="border-b border-[#EFE8D8] bg-[#FAF3E5] px-6 py-4">
                <h2 id="guru-campaign-form-section-heading" class="text-sm font-extrabold text-[#1E252B]">Formulir Campaign</h2>
            </div>

            <form
                id="guru-campaign-form"
                method="POST"
                action="{{ $fund ? route('guru-pj.campaign.update', $fund) : route('guru-pj.campaign.store') }}"
                enctype="multipart/form-data"
                class="space-y-5 p-6"
            >
                @csrf
                @if ($fund)
                    @method('PUT')
                @endif

                <div>
                    <div class="flex items-center justify-between gap-2">
                        <label for="name" class="block text-xs font-bold text-[#1E252B]">
                            Judul Campaign <span class="text-[#A84628]">*</span>
                        </label>
                        @if ($isActiveLocked)
                            <span class="rounded-full border border-[#D6CFC0] bg-[#EFE8D8] px-2.5 py-0.5 text-[10px] font-bold text-[#5C584F]">
                                Terkunci setelah disetujui Kepala Sekolah
                            </span>
                        @endif
                    </div>
                    <input
                        id="name"
                        name="name"
                        type="text"
                        required
                        minlength="5"
                        maxlength="150"
                        @disabled($isActiveLocked)
                        value="{{ old('name', $fund?->name) }}"
                        placeholder="Contoh: Peduli Bencana Banjir Bogor"
                        class="mt-1.5 w-full rounded-xl border border-[#D5CEC0] px-3.5 py-2.5 text-xs font-semibold text-[#1E252B] outline-none focus:border-[#69A1D4] {{ $isActiveLocked ? 'cursor-not-allowed bg-[#EFE8D8]/60 text-[#7C7A72]' : 'bg-white' }}"
                    >
                </div>

                <div class="grid gap-5 sm:grid-cols-3">
                    <div>
                        <label for="target_amount" class="block text-xs font-bold text-[#1E252B]">
                            Target Dana (Rp) <span class="text-[#A84628]">*</span>
                        </label>
                        <input
                            id="target_amount"
                            name="target_amount"
                            type="number"
                            min="10000"
                            step="1000"
                            required
                            @disabled($isActiveLocked)
                            value="{{ old('target_amount', $fund?->target_amount) }}"
                            placeholder="5000000"
                            class="tabular-nums mt-1.5 w-full rounded-xl border border-[#D5CEC0] px-3.5 py-2.5 text-xs font-semibold text-[#1E252B] outline-none focus:border-[#69A1D4] {{ $isActiveLocked ? 'cursor-not-allowed bg-[#EFE8D8]/60 text-[#7C7A72]' : 'bg-white' }}"
                        >
                        @if ($isActiveLocked)
                            <p class="mt-1 text-[10px] font-bold text-[#7C7A72]">Terkunci setelah disetujui Kepala Sekolah.</p>
                        @endif
                    </div>

                    <div>
                        <label for="start_date" class="block text-xs font-bold text-[#1E252B]">
                            Tanggal Mulai <span class="text-[#A84628]">*</span>
                        </label>
                        <input
                            id="start_date"
                            name="start_date"
                            type="date"
                            required
                            @disabled($isActiveLocked)
                            value="{{ old('start_date', $fund?->start_date?->format('Y-m-d') ?? now()->toDateString()) }}"
                            class="tabular-nums mt-1.5 w-full rounded-xl border border-[#D5CEC0] px-3.5 py-2.5 text-xs font-semibold text-[#1E252B] outline-none focus:border-[#69A1D4] {{ $isActiveLocked ? 'cursor-not-allowed bg-[#EFE8D8]/60 text-[#7C7A72]' : 'bg-white' }}"
                        >
                    </div>

                    <div>
                        <label for="end_date" class="block text-xs font-bold text-[#1E252B]">
                            Tanggal Selesai <span class="text-[#A84628]">*</span>
                        </label>
                        <input
                            id="end_date"
                            name="end_date"
                            type="date"
                            required
                            @disabled($isActiveLocked)
                            value="{{ old('end_date', $fund?->end_date?->format('Y-m-d') ?? now()->addMonth()->toDateString()) }}"
                            class="tabular-nums mt-1.5 w-full rounded-xl border border-[#D5CEC0] px-3.5 py-2.5 text-xs font-semibold text-[#1E252B] outline-none focus:border-[#69A1D4] {{ $isActiveLocked ? 'cursor-not-allowed bg-[#EFE8D8]/60 text-[#7C7A72]' : 'bg-white' }}"
                        >
                    </div>
                </div>

                <div>
                    <label for="description" class="block text-xs font-bold text-[#1E252B]">
                        Deskripsi &amp; Rencana Penyaluran <span class="text-[#A84628]">*</span>
                    </label>
                    <textarea
                        id="description"
                        name="description"
                        rows="5"
                        required
                        minlength="20"
                        maxlength="5000"
                        placeholder="Jelaskan tujuan campaign, penerima manfaat, dan rencana penggunaan dana..."
                        class="mt-1.5 w-full rounded-xl border border-[#D5CEC0] bg-white px-3.5 py-2.5 text-xs leading-relaxed text-[#1E252B] outline-none focus:border-[#69A1D4]"
                    >{{ old('description', $fund?->description) }}</textarea>
                </div>

                <div>
                    <label for="cover" class="block text-xs font-bold text-[#1E252B]">
                        Gambar Sampul (Opsional — JPG, PNG, WEBP maks. 3 MB)
                    </label>
                    <input
                        id="cover"
                        name="cover"
                        type="file"
                        accept=".jpg,.jpeg,.png,.webp"
                        class="mt-1.5 block w-full rounded-xl border border-[#D5CEC0] bg-white px-3 py-2 text-xs text-[#1E252B]"
                    >
                    @if ($fund?->cover_path)
                        <p class="mt-1 text-[11px] text-[#4E6330]">
                            Sampul saat ini:
                            <a href="{{ asset('storage/'.$fund->cover_path) }}" target="_blank" class="font-bold underline">Lihat Sampul</a>
                        </p>
                    @else
                        <p class="mt-1 text-[11px] text-[#7C7A72]">Jika dikosongkan, sistem menampilkan ilustrasi Warm Editorial bawaan.</p>
                    @endif
                </div>

                <div class="flex flex-wrap items-center justify-end gap-3 border-t border-[#EFE8D8] pt-4">
                    @if ($isActiveLocked)
                        <button
                            id="guru-campaign-form-btn-update-active"
                            type="submit"
                            class="cursor-pointer rounded-full bg-[#6E824C] px-6 py-2.5 text-xs font-extrabold text-white transition hover:bg-[#5A6B3E]"
                        >
                            Simpan Pembaruan Deskripsi &amp; Sampul
                        </button>
                    @else
                        <button
                            id="guru-campaign-form-btn-draft"
                            type="submit"
                            name="action"
                            value="draft"
                            class="cursor-pointer rounded-full border border-[#2C343C] bg-white px-5 py-2.5 text-xs font-extrabold text-[#1E252B] transition hover:bg-[#FAF5EB]"
                        >
                            Simpan sebagai Draft
                        </button>
                        <button
                            id="guru-campaign-form-btn-submit"
                            type="submit"
                            name="action"
                            value="submit"
                            class="cursor-pointer rounded-full bg-[#E87B5A] px-6 py-2.5 text-xs font-extrabold text-white transition hover:bg-[#D66A4A]"
                        >
                            Ajukan ke Kepala Sekolah
                        </button>
                    @endif
                </div>
            </form>
        </section>
    </div>
@endsection
