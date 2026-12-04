@extends('layouts.app')

@section('title', 'Ajukan Penerimaan Bantuan — Pagi Berbagi')

@section('public_layout')
    <div id="bantuan-create-page" class="flex min-h-screen flex-col bg-[#FAF5EB]">
        <header id="bantuan-create-header" class="pb-sky-gradient relative pb-20 sm:pb-24">
            <x-navbar mode="public" />

            <div id="bantuan-create-hero-content" class="relative z-10 mx-auto max-w-4xl px-5 pt-8 sm:px-8">
                <p id="bantuan-create-hero-eyebrow" class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#E8F2FC]">
                    LAYANAN BANTUAN SOSIAL PAGI BERBAGI
                </p>
                <h1 id="bantuan-create-heading" class="mt-1.5 text-2xl font-extrabold tracking-tight text-white sm:text-4xl">
                    Formulir Pengajuan Penerimaan Bantuan
                </h1>
                <p id="bantuan-create-description" class="mt-2 max-w-2xl text-sm leading-relaxed text-[#E8F2FC]">
                    Terbuka bagi siswa, warga sekolah, dan warga sekitar sekolah yang membutuhkan. Dokumen pendukung disimpan secara privat dan setiap pengajuan mendapat kode tiket pelacakan.
                </p>
            </div>

            <svg class="pointer-events-none absolute -bottom-px left-0 h-14 w-full text-[#FAF5EB]" viewBox="0 0 1440 90" preserveAspectRatio="none" fill="currentColor" aria-hidden="true">
                <path d="M0,40 C260,-10 520,18 760,26 C1030,36 1250,4 1440,24 L1440,90 L0,90 Z"/>
            </svg>
        </header>

        <main id="bantuan-create-main" class="relative z-10 mx-auto -mt-10 w-full max-w-4xl flex-1 px-5 pb-20 sm:px-8">
            @if ($errors->any())
                <div id="bantuan-create-errors-alert" class="mb-6 rounded-xl border border-[#F2C2B0] bg-[#FCEAE3] px-5 py-4 text-xs text-[#A84628]" role="alert">
                    <p id="bantuan-create-errors-heading" class="font-extrabold">Periksa kembali data pengajuan Anda:</p>
                    <ul class="mt-1.5 list-disc space-y-1 pl-4">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <section id="bantuan-create-form-section" class="pb-notebook-card overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#EFE8D8] bg-[#FAF3E5] px-6 py-4">
                    <h2 id="bantuan-create-form-heading" class="text-base font-extrabold text-[#1E252B]">Data Pemohon &amp; Kebutuhan Bantuan</h2>
                    <a id="bantuan-create-link-track" href="{{ route('bantuan.track') }}" class="text-xs font-bold text-[#4A80B0] hover:underline">
                        Sudah punya kode tiket? Lacak di sini &rarr;
                    </a>
                </div>

                <form id="bantuan-create-form" method="POST" action="{{ route('bantuan.store') }}" enctype="multipart/form-data" class="space-y-5 p-6">
                    @csrf

                    {{-- Honeypot anti-spam --}}
                    <div class="sr-only" aria-hidden="true">
                        <label for="website_url">Website</label>
                        <input id="website_url" type="text" name="website_url" value="" tabindex="-1" autocomplete="off">
                    </div>

                    @if ($isStudentRole)
                        <div id="bantuan-create-student-notice" class="rounded-xl border border-[#B9D4F1] bg-[#E7F1FC]/70 px-4 py-3 text-xs text-[#346392]">
                            Masuk sebagai siswa/sekretaris: pengajuan tercatat atas nama <strong>{{ $user->name }}</strong> dan dapat dipantau serta dibatalkan di menu <strong>Pengajuan Saya</strong>.
                        </div>
                    @endif

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="requester_type" class="block text-xs font-bold text-[#1E252B]">Kategori Pemohon <span class="text-[#E87B5A]">*</span></label>
                            @if ($isStudentRole)
                                <input id="bantuan-create-requester-type-display" type="text" value="Siswa Sekolah" disabled class="mt-1.5 w-full cursor-not-allowed rounded-xl border border-[#E5DEC9] bg-[#EFE8D8] px-3.5 py-2.5 text-xs font-bold text-[#5C584F]">
                                <input id="bantuan-create-requester-type-hidden" type="hidden" name="requester_type" value="siswa">
                            @else
                                <select id="requester_type" name="requester_type" required class="mt-1.5 w-full rounded-xl border border-[#D5CEC0] bg-[#FAF5EB]/60 px-3.5 py-2.5 text-xs font-semibold text-[#1E252B] outline-none focus:border-[#69A1D4] focus:bg-white">
                                    <option value="siswa" @selected(old('requester_type') === 'siswa')>Siswa</option>
                                    <option value="warga_sekolah" @selected(old('requester_type') === 'warga_sekolah')>Warga Sekolah (Guru/Staf)</option>
                                    <option value="warga_sekitar" @selected(old('requester_type', 'warga_sekitar') === 'warga_sekitar')>Warga Sekitar Sekolah</option>
                                </select>
                            @endif
                        </div>

                        <div>
                            <label for="requester_name" class="block text-xs font-bold text-[#1E252B]">Nama Lengkap Pemohon <span class="text-[#E87B5A]">*</span></label>
                            @if ($isStudentRole)
                                <input id="requester_name" type="text" value="{{ $user->name }}" disabled class="mt-1.5 w-full cursor-not-allowed rounded-xl border border-[#E5DEC9] bg-[#EFE8D8] px-3.5 py-2.5 text-xs font-bold text-[#5C584F]">
                            @else
                                <input id="requester_name" type="text" name="requester_name" value="{{ old('requester_name') }}" required placeholder="Contoh: Ibu Siti Aminah" class="mt-1.5 w-full rounded-xl border border-[#D5CEC0] bg-[#FAF5EB]/60 px-3.5 py-2.5 text-xs font-semibold text-[#1E252B] outline-none focus:border-[#69A1D4] focus:bg-white">
                            @endif
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="requester_phone" class="block text-xs font-bold text-[#1E252B]">Nomor HP / WhatsApp Aktif <span class="text-[#E87B5A]">*</span></label>
                            <input id="requester_phone" type="text" name="requester_phone" value="{{ old('requester_phone', $user?->phone) }}" required placeholder="Contoh: 081234567890" class="tabular-nums mt-1.5 w-full rounded-xl border border-[#D5CEC0] bg-[#FAF5EB]/60 px-3.5 py-2.5 text-xs font-semibold text-[#1E252B] outline-none focus:border-[#69A1D4] focus:bg-white">
                            <p id="bantuan-create-phone-hint" class="mt-1 text-[10px] text-[#7C7A72]">Hanya terlihat oleh Guru PJ &amp; Kepala Sekolah, disembunyikan dari halaman lacak publik.</p>
                        </div>

                        <div>
                            <label for="amount_requested" class="block text-xs font-bold text-[#1E252B]">Nominal Bantuan Diajukan (Rp) <span class="text-[#E87B5A]">*</span></label>
                            <input id="amount_requested" type="number" name="amount_requested" min="10000" max="100000000" step="1" value="{{ old('amount_requested') }}" required placeholder="Minimal 10000" class="tabular-nums mt-1.5 w-full rounded-xl border border-[#D5CEC0] bg-[#FAF5EB]/60 px-3.5 py-2.5 text-xs font-bold text-[#1E252B] outline-none focus:border-[#69A1D4] focus:bg-white">
                        </div>
                    </div>

                    <div>
                        <label for="title" class="block text-xs font-bold text-[#1E252B]">Judul Permohonan Bantuan <span class="text-[#E87B5A]">*</span></label>
                        <input id="title" type="text" name="title" value="{{ old('title') }}" required placeholder="Contoh: Bantuan Biaya Pengobatan Orang Tua" class="mt-1.5 w-full rounded-xl border border-[#D5CEC0] bg-[#FAF5EB]/60 px-3.5 py-2.5 text-xs font-semibold text-[#1E252B] outline-none focus:border-[#69A1D4] focus:bg-white">
                    </div>

                    <div>
                        <label for="reason" class="block text-xs font-bold text-[#1E252B]">Alasan &amp; Keterangan Kebutuhan <span class="text-[#E87B5A]">*</span></label>
                        <textarea id="reason" name="reason" rows="4" required placeholder="Jelaskan kondisi dan kebutuhan bantuan secara singkat dan jelas (minimal 20 karakter)..." class="mt-1.5 w-full rounded-xl border border-[#D5CEC0] bg-[#FAF5EB]/60 p-3.5 text-xs leading-relaxed text-[#1E252B] outline-none focus:border-[#69A1D4] focus:bg-white">{{ old('reason') }}</textarea>
                    </div>

                    <div>
                        <label for="document" class="block text-xs font-bold text-[#1E252B]">Dokumen Pendukung Wajib (PDF, JPG, PNG &middot; Maks 5 MB) <span class="text-[#E87B5A]">*</span></label>
                        <input id="document" type="file" name="document" accept=".pdf,.jpg,.jpeg,.png" required class="mt-1.5 block w-full cursor-pointer rounded-xl border border-dashed border-[#CFC6B4] bg-[#FAF5EB]/60 px-4 py-3 text-xs text-[#4E565E] file:mr-3 file:cursor-pointer file:rounded-full file:border-0 file:bg-[#232F3A] file:px-4 file:py-1.5 file:text-xs file:font-bold file:text-white hover:file:bg-[#161F27]">
                    </div>

                    <div id="bantuan-create-ticket-warning" role="alert" class="flex items-start gap-3 rounded-xl border border-[#F2C2B0] bg-[#FCEAE3] px-4 py-3.5 text-left text-xs text-[#A84628]">
                        <span class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#E87B5A] text-[11px] font-extrabold text-white">!</span>
                        <div class="space-y-0.5">
                            <p id="bantuan-create-ticket-warning-title" class="font-extrabold">Perhatian: Jangan Lupa Salin &amp; Simpan Kode Tiket Setelah Mengirim</p>
                            <p id="bantuan-create-ticket-warning-desc" class="leading-relaxed">
                                Setelah menekan tombol kirim, sistem akan menampilkan <strong>kode tiket unik satu kali</strong>. Segera salin (<em>copy</em>) dan simpan kode tersebut agar Anda dapat terus melacak perkembangan status pengajuan bantuan Anda.
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-[#EFE8D8] pt-5">
                        <a id="bantuan-create-btn-back" href="{{ route('home') }}" class="text-xs font-bold text-[#7C7A72] hover:text-[#1E252B]">
                            &larr; Kembali ke Beranda
                        </a>
                        <button id="bantuan-create-btn-submit" type="submit" class="inline-flex cursor-pointer items-center gap-2 rounded-full bg-[#E87B5A] px-6 py-3 text-xs font-bold text-white shadow-xs transition hover:bg-[#D66A4A]">
                            <span>Kirim Pengajuan Bantuan</span>
                            <span aria-hidden="true">&rarr;</span>
                        </button>
                    </div>
                </form>
            </section>
        </main>

        <x-footer />
    </div>
@endsection
