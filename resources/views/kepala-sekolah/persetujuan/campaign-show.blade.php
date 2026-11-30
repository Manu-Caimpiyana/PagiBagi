@extends('layouts.app')

@section('title', 'Persetujuan Campaign — ' . $fund->name)

@section('header_hero')
    <div id="kepsek-campaign-show-hero" class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p id="kepsek-campaign-show-code" class="tabular-nums font-mono text-xs font-bold uppercase tracking-[0.12em] text-[#E8F2FC]">
                {{ $fund->code }}
            </p>
            <h1 id="kepsek-campaign-show-heading" class="mt-1 text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                {{ $fund->name }}
            </h1>
            <p id="kepsek-campaign-show-subtitle" class="mt-1.5 text-sm text-[#E8F2FC]">
                Diajukan oleh {{ $fund->creator?->name ?? 'Guru PJ' }} &middot;
                Periode <span id="kepsek-campaign-show-period" class="tabular-nums">{{ $fund->start_date?->translatedFormat('d M Y') }} &ndash; {{ $fund->end_date?->translatedFormat('d M Y') }}</span>
            </p>
        </div>

        <a id="kepsek-campaign-show-btn-back" href="{{ route('kepala-sekolah.persetujuan.index', ['tab' => 'campaign']) }}" class="inline-flex items-center gap-1.5 rounded-full bg-white px-5 py-2.5 text-sm font-bold text-[#1E252B] shadow-xs transition hover:bg-[#FAF5EB]">
            <span aria-hidden="true">&larr;</span>
            <span>Kembali ke Pusat Persetujuan</span>
        </a>
    </div>
@endsection

@section('content')
    @php
        $statusBadges = [
            'draft' => ['label' => 'Draft', 'class' => 'border-[#D6CFC0] bg-[#EFE8D8] text-[#5C584F]'],
            'pending_approval' => ['label' => 'Menunggu Persetujuan Kepala Sekolah', 'class' => 'border-[#B9D4F1] bg-[#E7F1FC] text-[#346392]'],
            'active' => ['label' => 'Aktif & Terbuka', 'class' => 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330]'],
            'rejected' => ['label' => 'Ditolak Kepala Sekolah', 'class' => 'border-[#F2C2B0] bg-[#FCEAE3] text-[#A84628]'],
            'completed' => ['label' => 'Selesai (Ditutup)', 'class' => 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330]'],
            'cancelled' => ['label' => 'Dibatalkan', 'class' => 'border-[#D6CFC0] bg-[#EFE8D8] text-[#5C584F]'],
        ];
        $badge = $statusBadges[$fund->status] ?? $statusBadges['pending_approval'];
    @endphp

    <div id="kepsek-campaign-show-content" class="space-y-6">
        @if ($errors->any())
            <section id="kepsek-campaign-show-errors" class="rounded-xl border border-[#F2C2B0] bg-[#FCEAE3] px-5 py-4 text-xs text-[#A84628]" role="alert">
                <ul class="list-disc space-y-1 pl-4">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </section>
        @endif

        <div class="grid gap-6 lg:grid-cols-12">
            {{-- Kiri (7 kolom): Sampul & Detail Campaign --}}
            <div class="space-y-6 lg:col-span-7">
                <section id="kepsek-campaign-show-detail-section" class="pb-notebook-card overflow-hidden">
                    @if ($fund->cover_path)
                        <img src="{{ asset('storage/'.$fund->cover_path) }}" alt="{{ $fund->name }}" class="h-60 w-full object-cover">
                    @else
                        <div class="flex h-48 flex-col items-center justify-center bg-gradient-to-br from-[#FAF3E5] via-[#EFE8D8] to-[#E7F1FC] px-6 text-center">
                            <span class="rounded-full border border-[#2C343C] bg-white px-3 py-1 text-[11px] font-extrabold text-[#1E252B]">
                                PROGRAM KEBAIKAN PAGI BERBAGI
                            </span>
                            <p class="mt-2 text-lg font-extrabold text-[#1E252B]">{{ $fund->name }}</p>
                        </div>
                    @endif

                    <div class="space-y-4 p-6 text-xs">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#EFE8D8] pb-3">
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Kode &amp; Slug</p>
                                <p id="kepsek-campaign-show-slug" class="font-mono font-semibold text-[#4E565E]">{{ $fund->code }} &middot; /campaign/{{ $fund->slug }}</p>
                            </div>
                            <span id="kepsek-campaign-show-status-badge" class="inline-flex rounded-full border px-3 py-1 text-xs font-bold {{ $badge['class'] }}">
                                {{ $badge['label'] }}
                            </span>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Target Dana</p>
                                <p id="kepsek-campaign-show-target" class="tabular-nums mt-1 text-base font-extrabold text-[#E87B5A]">
                                    Rp {{ number_format((int) $fund->target_amount, 0, ',', '.') }}
                                </p>
                            </div>
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Periode Penggalangan</p>
                                <p id="kepsek-campaign-show-dates" class="tabular-nums mt-1 font-bold text-[#1E252B]">
                                    {{ $fund->start_date?->translatedFormat('d F Y') }} &ndash; {{ $fund->end_date?->translatedFormat('d F Y') }}
                                </p>
                            </div>
                        </div>

                        <div class="border-t border-[#EFE8D8] pt-4">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Deskripsi &amp; Rencana Penyaluran</p>
                            <p id="kepsek-campaign-show-description" class="mt-1.5 whitespace-pre-line text-sm leading-relaxed text-[#4E565E]">{{ $fund->description }}</p>
                        </div>
                    </div>
                </section>
            </div>

            {{-- Kanan (5 kolom): Kartu Keputusan Kepala Sekolah --}}
            <div class="lg:col-span-5">
                <section id="kepsek-campaign-show-decision-section" class="pb-notebook-card overflow-hidden">
                    <div class="border-b border-[#EFE8D8] bg-[#FAF3E5] px-5 py-4">
                        <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-[#E87B5A]">
                            KEPUTUSAN KEPALA SEKOLAH
                        </p>
                        <h2 id="kepsek-campaign-show-decision-heading" class="text-base font-extrabold text-[#1E252B]">
                            {{ $fund->status === 'pending_approval' ? 'Aktivasi Campaign Fundraising' : 'Ringkasan Keputusan' }}
                        </h2>
                    </div>

                    <div class="space-y-5 p-5 text-xs">
                        @if ($fund->status === 'pending_approval')
                            <div id="kepsek-campaign-show-approval-note" class="rounded-xl border border-[#C5D6B0] bg-[#EDF3E4] p-4 text-[#4E6330]">
                                <p class="font-bold">Catatan Pengesahan</p>
                                <p class="mt-1 text-[11px]">
                                    Setelah disetujui, target dan periode terkunci permanen serta campaign langsung menerima infak.
                                </p>
                            </div>

                            <form id="kepsek-campaign-show-form-approve" method="POST" action="{{ route('kepala-sekolah.persetujuan.campaign.approve', $fund) }}">
                                @csrf
                                <button
                                    id="kepsek-campaign-show-btn-approve"
                                    type="submit"
                                    class="w-full cursor-pointer rounded-full bg-[#6E824C] px-5 py-2.5 text-xs font-extrabold text-white transition hover:bg-[#5A6B3E]"
                                >
                                    Setujui &amp; Aktifkan Campaign
                                </button>
                            </form>

                            <div class="border-t border-[#EFE8D8] pt-4">
                                <form id="kepsek-campaign-show-form-reject" method="POST" action="{{ route('kepala-sekolah.persetujuan.campaign.reject', $fund) }}" class="space-y-3">
                                    @csrf
                                    <div>
                                        <label for="rejection_note" class="block text-xs font-bold text-[#1E252B]">
                                            Alasan Penolakan <span class="text-[#A84628]">*</span>
                                        </label>
                                        <textarea
                                            id="rejection_note"
                                            name="rejection_note"
                                            rows="3"
                                            required
                                            minlength="5"
                                            maxlength="1000"
                                            placeholder="Tuliskan alasan penolakan agar Guru PJ dapat merevisi (minimal 5 karakter)..."
                                            class="mt-1.5 w-full rounded-xl border border-[#D5CEC0] bg-white px-3.5 py-2.5 text-xs text-[#1E252B] outline-none focus:border-[#E87B5A]"
                                        >{{ old('rejection_note') }}</textarea>
                                    </div>
                                    <button
                                        id="kepsek-campaign-show-btn-reject"
                                        type="submit"
                                        class="w-full cursor-pointer rounded-full border border-[#F2C2B0] bg-[#FCEAE3] px-5 py-2.5 text-xs font-extrabold text-[#A84628] transition hover:bg-[#F8D8CC]"
                                    >
                                        Tolak Campaign
                                    </button>
                                </form>
                            </div>
                        @else
                            <div id="kepsek-campaign-show-decision-summary" class="space-y-3 rounded-xl border border-[#EFE8D8] bg-[#FAF5EB]/70 p-4">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-bold text-[#7C7A72]">Status Saat Ini</span>
                                    <span id="kepsek-campaign-show-summary-status" class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-bold {{ $badge['class'] }}">
                                        {{ $badge['label'] }}
                                    </span>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-bold text-[#7C7A72]">Diputuskan Oleh</span>
                                    <span id="kepsek-campaign-show-summary-approver" class="font-bold text-[#1E252B]">{{ $fund->approver?->name ?? '-' }}</span>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-bold text-[#7C7A72]">Waktu Persetujuan</span>
                                    <span id="kepsek-campaign-show-summary-approved-at" class="tabular-nums font-semibold text-[#4E565E]">
                                        {{ $fund->approved_at?->translatedFormat('d M Y, H:i') ?? '-' }}
                                    </span>
                                </div>
                                @if ($fund->rejection_note)
                                    <div class="border-t border-[#DDD5C7] pt-3">
                                        <p class="font-bold text-[#A84628]">Alasan Penolakan:</p>
                                        <p id="kepsek-campaign-show-summary-rejection" class="mt-1 whitespace-pre-line text-[#4E565E]">{{ $fund->rejection_note }}</p>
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
