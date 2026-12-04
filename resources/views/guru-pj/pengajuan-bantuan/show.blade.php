@extends('layouts.app')

@section('title', 'Detail Pengajuan ' . $donationRequest->ticket_code . ' — Pagi Berbagi')

@section('header_hero')
    <div id="guru-bantuan-show-hero" class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p id="guru-bantuan-show-ticket-code" class="tabular-nums font-mono text-xs font-bold uppercase tracking-[0.12em] text-[#E8F2FC]">
                {{ $donationRequest->ticket_code }}
            </p>
            <h1 id="guru-bantuan-show-heading" class="mt-1 text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                {{ $donationRequest->title }}
            </h1>
            <p id="guru-bantuan-show-subtitle" class="mt-1.5 text-sm text-[#E8F2FC]">
                Diajukan oleh {{ $donationRequest->requester_name }} &middot;
                <span id="guru-bantuan-show-created-at" class="tabular-nums">{{ $donationRequest->created_at?->translatedFormat('d F Y, H:i') }}</span>
            </p>
        </div>

        <a id="guru-bantuan-show-btn-back" href="{{ route('guru-pj.pengajuan-bantuan.index') }}" class="inline-flex items-center gap-1.5 rounded-full bg-white px-5 py-2.5 text-sm font-bold text-[#1E252B] shadow-xs transition hover:bg-[#FAF5EB]">
            <span aria-hidden="true">&larr;</span>
            <span>Kembali ke Daftar</span>
        </a>
    </div>
@endsection

@section('content')
    @php
        $statusBadges = [
            'pending_guru' => ['label' => 'Menunggu Pemeriksaan Guru PJ', 'class' => 'border-[#B9D4F1] bg-[#E7F1FC] text-[#346392]'],
            'pending_kepsek' => ['label' => 'Diteruskan ke Kepala Sekolah', 'class' => 'border-[#B9D4F1] bg-[#E7F1FC] text-[#346392]'],
            'approved' => ['label' => 'Disetujui Kepala Sekolah', 'class' => 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330]'],
            'disbursed' => ['label' => 'Dana Disalurkan', 'class' => 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330]'],
            'rejected' => ['label' => 'Ditolak', 'class' => 'border-[#F2C2B0] bg-[#FCEAE3] text-[#A84628]'],
            'cancelled' => ['label' => 'Dibatalkan Pemohon', 'class' => 'border-[#D6CFC0] bg-[#EFE8D8] text-[#5C584F]'],
        ];
        $badge = $statusBadges[$donationRequest->status] ?? $statusBadges['pending_guru'];
        $typeLabels = [
            'siswa' => 'Siswa',
            'warga_sekolah' => 'Warga Sekolah',
            'warga_sekitar' => 'Warga Sekitar',
        ];
    @endphp

    <div id="guru-bantuan-show-content" class="space-y-6">
        @if ($errors->any())
            <section id="guru-bantuan-show-errors" class="rounded-xl border border-[#F2C2B0] bg-[#FCEAE3] px-5 py-4 text-xs text-[#A84628]" role="alert">
                <ul class="list-disc space-y-1 pl-4">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </section>
        @endif

        <div class="grid gap-6 lg:grid-cols-12">
            {{-- Kiri (7 kolom): Data Pemohon Lengkap & Dokumen Private --}}
            <div class="space-y-6 lg:col-span-7">
                <section id="guru-bantuan-show-detail-section" class="pb-notebook-card overflow-hidden">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#EFE8D8] bg-[#FAF3E5] px-6 py-4">
                        <h2 id="guru-bantuan-show-detail-heading" class="text-sm font-extrabold text-[#1E252B]">Identitas &amp; Alasan Pemohon</h2>
                        <span id="guru-bantuan-show-status-badge" class="inline-flex rounded-full border px-3 py-1 text-xs font-bold {{ $badge['class'] }}">
                            {{ $badge['label'] }}
                        </span>
                    </div>

                    <div class="space-y-4 p-6 text-xs">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Nama Lengkap Pemohon</p>
                                <p id="guru-bantuan-show-requester-name" class="mt-1 font-extrabold text-[#1E252B]">{{ $donationRequest->requester_name }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Kategori Pemohon</p>
                                <p id="guru-bantuan-show-requester-type" class="mt-1 font-bold text-[#1E252B]">{{ $typeLabels[$donationRequest->requester_type] ?? $donationRequest->requester_type }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">No. HP / WhatsApp</p>
                                <p id="guru-bantuan-show-requester-phone" class="tabular-nums mt-1 font-mono font-bold text-[#1E252B]">{{ $donationRequest->requester_phone }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Nominal Diajukan</p>
                                <p id="guru-bantuan-show-amount-requested" class="tabular-nums mt-1 text-base font-extrabold text-[#E87B5A]">
                                    Rp {{ number_format($donationRequest->amount_requested, 0, ',', '.') }}
                                </p>
                            </div>
                        </div>

                        <div class="border-t border-[#EFE8D8] pt-4">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Alasan &amp; Keterangan</p>
                            <p id="guru-bantuan-show-reason" class="mt-1.5 whitespace-pre-line text-sm leading-relaxed text-[#4E565E]">{{ $donationRequest->reason }}</p>
                        </div>

                        <div id="guru-bantuan-show-document-card" class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[#DDD5C7] bg-[#FAF5EB]/70 px-4 py-3">
                            <div>
                                <p class="font-bold text-[#1E252B]">Dokumen Pendukung (Private)</p>
                                <p class="text-[11px] text-[#7C7A72]">Tersimpan aman di storage internal sekolah.</p>
                            </div>
                            <a id="guru-bantuan-show-btn-document" href="{{ route('bantuan.document', $donationRequest) }}" target="_blank" class="rounded-full bg-[#232F3A] px-4 py-2 text-xs font-bold text-white transition hover:bg-[#161F27]">
                                Buka / Unduh Dokumen &rarr;
                            </a>
                        </div>
                    </div>
                </section>
            </div>

            {{-- Kanan (5 kolom): Panel Keputusan Guru PJ --}}
            <div class="lg:col-span-5">
                <section id="guru-bantuan-show-decision-section" class="pb-notebook-card overflow-hidden">
                    <div class="border-b border-[#EFE8D8] bg-[#FAF3E5] px-5 py-4">
                        <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-[#E87B5A]">
                            KEPUTUSAN GURU PJ
                        </p>
                        <h2 id="guru-bantuan-show-decision-heading" class="text-base font-extrabold text-[#1E252B]">
                            {{ $donationRequest->status === 'pending_guru' ? 'Pemeriksaan Kelayakan' : 'Status Pemeriksaan' }}
                        </h2>
                    </div>

                    <div class="space-y-5 p-5">
                        @if ($donationRequest->status === 'pending_guru')
                            {{-- Form Teruskan ke Kepala Sekolah --}}
                            <form id="guru-bantuan-show-form-forward" method="POST" action="{{ route('guru-pj.pengajuan-bantuan.forward', $donationRequest) }}" class="space-y-3">
                                @csrf
                                <div>
                                    <label for="review_note" class="block text-xs font-bold text-[#1E252B]">
                                        Catatan Kelayakan <span class="font-normal text-[#7C7A72]">(opsional)</span>
                                    </label>
                                    <textarea
                                        id="review_note"
                                        name="review_note"
                                        rows="3"
                                        placeholder="Rekomendasi hasil verifikasi dokumen / survei singkat untuk Kepala Sekolah..."
                                        class="mt-1.5 w-full rounded-xl border border-[#D5CEC0] bg-[#FAF5EB]/60 p-3 text-xs text-[#1E252B] outline-none focus:border-[#69A1D4] focus:bg-white"
                                    >{{ old('review_note') }}</textarea>
                                </div>

                                <button id="guru-bantuan-show-btn-forward" type="submit" class="w-full cursor-pointer rounded-full bg-[#8FA36B] px-5 py-2.5 text-xs font-bold text-white shadow-xs transition hover:bg-[#6E824C]">
                                    Teruskan ke Kepala Sekolah &rarr;
                                </button>
                            </form>

                            <hr class="border-[#DDD5C7]">

                            {{-- Form Tolak Pengajuan --}}
                            <form id="guru-bantuan-show-form-reject" method="POST" action="{{ route('guru-pj.pengajuan-bantuan.reject', $donationRequest) }}" class="space-y-3">
                                @csrf
                                <div>
                                    <label for="rejection_note" class="block text-xs font-bold text-[#A84628]">
                                        Alasan Penolakan <span class="text-[#E87B5A]">*</span>
                                    </label>
                                    <textarea
                                        id="rejection_note"
                                        name="rejection_note"
                                        rows="3"
                                        required
                                        placeholder="Jelaskan alasan penolakan (minimal 5 karakter)..."
                                        class="mt-1.5 w-full rounded-xl border border-[#F2C2B0] bg-[#FCEAE3]/40 p-3 text-xs text-[#1E252B] outline-none focus:border-[#E87B5A] focus:bg-white"
                                    ></textarea>
                                </div>

                                <button id="guru-bantuan-show-btn-reject" type="submit" class="w-full cursor-pointer rounded-full bg-[#232F3A] px-5 py-2.5 text-xs font-bold text-white shadow-xs transition hover:bg-[#161F27]">
                                    Tolak Pengajuan
                                </button>
                            </form>
                        @else
                            <div id="guru-bantuan-show-status-summary" class="space-y-3 text-xs">
                                <div class="rounded-xl border border-[#DDD5C7] bg-[#FAF5EB] px-4 py-3">
                                    <p id="guru-bantuan-show-summary-status" class="font-bold text-[#1E252B]">Status: {{ $badge['label'] }}</p>
                                    @if ($donationRequest->reviewer)
                                        <p id="guru-bantuan-show-summary-reviewer" class="mt-1 text-[#4E565E]">
                                            Diperiksa oleh: <strong>{{ $donationRequest->reviewer->name }}</strong>
                                            @if ($donationRequest->reviewed_at)
                                                &middot; <span class="tabular-nums">{{ $donationRequest->reviewed_at->translatedFormat('d M Y, H:i') }}</span>
                                            @endif
                                        </p>
                                    @endif
                                </div>

                                @if ($donationRequest->review_note)
                                    <div id="guru-bantuan-show-review-note-box" class="rounded-xl border border-[#B9D4F1] bg-[#E7F1FC]/60 px-4 py-3 text-[#346392]">
                                        <strong>Catatan Guru PJ:</strong> {{ $donationRequest->review_note }}
                                    </div>
                                @endif

                                @if ($donationRequest->rejection_note)
                                    <div id="guru-bantuan-show-rejection-note-box" class="rounded-xl border border-[#F2C2B0] bg-[#FCEAE3] px-4 py-3 text-[#A84628]">
                                        <strong>Alasan Penolakan:</strong> {{ $donationRequest->rejection_note }}
                                    </div>
                                @endif

                                @if (in_array($donationRequest->status, ['approved', 'disbursed'], true) && $donationRequest->amount_approved)
                                    <div id="guru-bantuan-show-approved-info" class="space-y-2.5 rounded-xl border border-[#C5D6B0] bg-[#EDF3E4]/70 px-4 py-3 text-[#4E6330]">
                                        <p>
                                            Disetujui sebesar <strong class="tabular-nums text-[#1E252B]">Rp {{ number_format((int) $donationRequest->amount_approved, 0, ',', '.') }}</strong>
                                            @if ($donationRequest->fund)
                                                dari <strong>{{ $donationRequest->fund->name }}</strong>
                                            @endif
                                        </p>
                                        @if ($approvedExpense ?? null)
                                            <p class="text-[11px]">
                                                No. Nota: <strong id="guru-bantuan-show-receipt-number" class="tabular-nums font-mono text-[#1E252B]">{{ $approvedExpense->receipt_number }}</strong>
                                            </p>
                                            <div class="flex flex-wrap gap-2 pt-1">
                                                <a
                                                    id="guru-bantuan-show-btn-download-nota"
                                                    href="{{ route('pengeluaran.nota-pdf', $approvedExpense) }}"
                                                    class="inline-flex items-center rounded-full bg-[#E87B5A] px-4 py-1.5 text-[11px] font-bold text-white transition hover:bg-[#D66A4A]"
                                                >
                                                    Unduh Nota PDF
                                                </a>
                                                <a
                                                    id="guru-bantuan-show-link-expense"
                                                    href="{{ route('guru-pj.pengeluaran.show', $approvedExpense) }}"
                                                    class="inline-flex items-center rounded-full border border-[#2C343C] bg-white px-4 py-1.5 text-[11px] font-bold text-[#1E252B] transition hover:bg-[#FAF5EB]"
                                                >
                                                    Lihat Pengeluaran &rarr;
                                                </a>
                                            </div>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>
                </section>
            </div>
        </div>
    </div>
@endsection
