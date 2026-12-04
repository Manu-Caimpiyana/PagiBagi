@extends('layouts.app')

@section('title', 'Persetujuan Bantuan ' . $donationRequest->ticket_code . ' — Pagi Berbagi')

@section('header_hero')
    <div id="kepsek-bantuan-show-hero" class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p id="kepsek-bantuan-show-ticket-code" class="tabular-nums font-mono text-xs font-bold uppercase tracking-[0.12em] text-[#E8F2FC]">
                {{ $donationRequest->ticket_code }}
            </p>
            <h1 id="kepsek-bantuan-show-heading" class="mt-1 text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                {{ $donationRequest->title }}
            </h1>
            <p id="kepsek-bantuan-show-subtitle" class="mt-1.5 text-sm text-[#E8F2FC]">
                Diajukan oleh {{ $donationRequest->requester_name }} &middot;
                <span id="kepsek-bantuan-show-created-at" class="tabular-nums">{{ $donationRequest->created_at?->translatedFormat('d F Y, H:i') }}</span>
            </p>
        </div>

        <a id="kepsek-bantuan-show-btn-back" href="{{ route('kepala-sekolah.persetujuan.index') }}" class="inline-flex items-center gap-1.5 rounded-full bg-white px-5 py-2.5 text-sm font-bold text-[#1E252B] shadow-xs transition hover:bg-[#FAF5EB]">
            <span aria-hidden="true">&larr;</span>
            <span>Kembali ke Pusat Persetujuan</span>
        </a>
    </div>
@endsection

@section('content')
    @php
        $statusBadges = [
            'pending_guru' => ['label' => 'Menunggu Pemeriksaan Guru PJ', 'class' => 'border-[#B9D4F1] bg-[#E7F1FC] text-[#346392]'],
            'pending_kepsek' => ['label' => 'Menunggu Keputusan Kepala Sekolah', 'class' => 'border-[#B9D4F1] bg-[#E7F1FC] text-[#346392]'],
            'approved' => ['label' => 'Disetujui Kepala Sekolah', 'class' => 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330]'],
            'disbursed' => ['label' => 'Dana Disalurkan', 'class' => 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330]'],
            'rejected' => ['label' => 'Ditolak', 'class' => 'border-[#F2C2B0] bg-[#FCEAE3] text-[#A84628]'],
            'cancelled' => ['label' => 'Dibatalkan Pemohon', 'class' => 'border-[#D6CFC0] bg-[#EFE8D8] text-[#5C584F]'],
        ];
        $badge = $statusBadges[$donationRequest->status] ?? $statusBadges['pending_kepsek'];
        $typeLabels = [
            'siswa' => 'Siswa',
            'warga_sekolah' => 'Warga Sekolah',
            'warga_sekitar' => 'Warga Sekitar',
        ];

        $firstFundItem = $fundBalances->first();
        $defaultFundId = old('fund_id', $firstFundItem['fund']->id ?? '');
        $selectedFundItem = $fundBalances->firstWhere('fund.id', (int) $defaultFundId) ?? $firstFundItem;
        $selectedFundBalance = (int) ($selectedFundItem['balance'] ?? 0);
        $suggestedAmount = $selectedFundBalance > 0
            ? min((int) $donationRequest->amount_requested, $selectedFundBalance)
            : (int) $donationRequest->amount_requested;
    @endphp

    <div id="kepsek-bantuan-show-content" class="space-y-6">
        @if ($errors->any())
            <section id="kepsek-bantuan-show-errors" class="rounded-xl border border-[#F2C2B0] bg-[#FCEAE3] px-5 py-4 text-xs text-[#A84628]" role="alert">
                <ul class="list-disc space-y-1 pl-4">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </section>
        @endif

        <div class="grid gap-6 lg:grid-cols-12">
            {{-- Kiri (7 kolom): Detail Permohonan, Catatan Guru PJ & Dokumen Pendukung --}}
            <div class="space-y-6 lg:col-span-7">
                <section id="kepsek-bantuan-show-detail-section" class="pb-notebook-card overflow-hidden">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#EFE8D8] bg-[#FAF3E5] px-6 py-4">
                        <h2 id="kepsek-bantuan-show-detail-heading" class="text-sm font-extrabold text-[#1E252B]">Identitas &amp; Detail Permohonan</h2>
                        <span id="kepsek-bantuan-show-status-badge" class="inline-flex rounded-full border px-3 py-1 text-xs font-bold {{ $badge['class'] }}">
                            {{ $badge['label'] }}
                        </span>
                    </div>

                    <div class="space-y-4 p-6 text-xs">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Nama Lengkap Pemohon</p>
                                <p id="kepsek-bantuan-show-requester-name" class="mt-1 font-extrabold text-[#1E252B]">{{ $donationRequest->requester_name }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Kategori Pemohon</p>
                                <p id="kepsek-bantuan-show-requester-type" class="mt-1 font-bold text-[#1E252B]">{{ $typeLabels[$donationRequest->requester_type] ?? $donationRequest->requester_type }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">No. HP / WhatsApp</p>
                                <p id="kepsek-bantuan-show-requester-phone" class="tabular-nums mt-1 font-mono font-bold text-[#1E252B]">{{ $donationRequest->requester_phone }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Nominal Diminta</p>
                                <p id="kepsek-bantuan-show-amount-requested" class="tabular-nums mt-1 text-base font-extrabold text-[#E87B5A]">
                                    Rp {{ number_format($donationRequest->amount_requested, 0, ',', '.') }}
                                </p>
                            </div>
                        </div>

                        <div class="border-t border-[#EFE8D8] pt-4">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Alasan &amp; Keterangan</p>
                            <p id="kepsek-bantuan-show-reason" class="mt-1.5 whitespace-pre-line text-sm leading-relaxed text-[#4E565E]">{{ $donationRequest->reason }}</p>
                        </div>

                        <div id="kepsek-bantuan-show-document-card" class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[#DDD5C7] bg-[#FAF5EB]/70 px-4 py-3">
                            <div>
                                <p class="font-bold text-[#1E252B]">Dokumen Pendukung (Private)</p>
                                <p class="text-[11px] text-[#7C7A72]">Tersimpan aman di storage internal sekolah.</p>
                            </div>
                            <a id="kepsek-bantuan-show-btn-document" href="{{ route('bantuan.document', $donationRequest) }}" target="_blank" class="rounded-full bg-[#232F3A] px-4 py-2 text-xs font-bold text-white transition hover:bg-[#161F27]">
                                Buka / Unduh Dokumen &rarr;
                            </a>
                        </div>
                    </div>
                </section>

                {{-- Catatan Hasil Pemeriksaan Guru PJ --}}
                <section id="kepsek-bantuan-show-review-section" class="pb-notebook-card overflow-hidden">
                    <div class="border-b border-[#EFE8D8] bg-[#FAF3E5] px-6 py-4">
                        <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-[#6E824C]">
                            HASIL PEMERIKSAAN GURU PJ
                        </p>
                        <h2 id="kepsek-bantuan-show-review-heading" class="text-sm font-extrabold text-[#1E252B]">Rekomendasi &amp; Catatan Lapangan</h2>
                    </div>

                    <div class="space-y-3 p-6 text-xs">
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Diperiksa Oleh</p>
                                <p id="kepsek-bantuan-show-reviewer-name" class="mt-1 font-bold text-[#1E252B]">{{ $donationRequest->reviewer?->name ?? '-' }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Waktu Pemeriksaan</p>
                                <p id="kepsek-bantuan-show-reviewed-at" class="tabular-nums mt-1 font-semibold text-[#4E565E]">
                                    {{ $donationRequest->reviewed_at?->translatedFormat('d F Y, H:i') ?? '-' }}
                                </p>
                            </div>
                        </div>
                        <div class="rounded-xl border border-[#EFE8D8] bg-[#FAF5EB]/70 px-4 py-3">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Catatan Guru PJ</p>
                            <p id="kepsek-bantuan-show-review-note" class="mt-1 whitespace-pre-line text-sm text-[#1E252B]">
                                {{ $donationRequest->review_note ?: 'Tidak ada catatan tambahan dari Guru PJ.' }}
                            </p>
                        </div>
                    </div>
                </section>
            </div>

            {{-- Kanan (5 kolom): Kartu Keputusan Kepala Sekolah --}}
            <div class="lg:col-span-5">
                <section id="kepsek-bantuan-show-decision-section" class="pb-notebook-card overflow-hidden">
                    <div class="border-b border-[#EFE8D8] bg-[#FAF3E5] px-5 py-4">
                        <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-[#E87B5A]">
                            KEPUTUSAN KEPALA SEKOLAH
                        </p>
                        <h2 id="kepsek-bantuan-show-decision-heading" class="text-base font-extrabold text-[#1E252B]">
                            {{ $donationRequest->status === 'pending_kepsek' ? 'Penetapan Nominal & Dana Sumber' : 'Ringkasan Keputusan' }}
                        </h2>
                    </div>

                    <div class="space-y-5 p-5">
                        @if ($donationRequest->status === 'pending_kepsek')
                            {{-- Form Setujui Pengajuan --}}
                            <form id="kepsek-bantuan-show-form-approve" method="POST" action="{{ route('kepala-sekolah.persetujuan.bantuan.approve', $donationRequest) }}" class="space-y-4">
                                @csrf
                                <div>
                                    <label for="fund_id" class="block text-xs font-bold text-[#1E252B]">
                                        Dana Sumber <span class="text-[#A84628]">*</span>
                                    </label>
                                    <select
                                        id="fund_id"
                                        name="fund_id"
                                        required
                                        class="mt-1.5 w-full rounded-xl border border-[#D5CEC0] bg-white px-3.5 py-2.5 text-xs font-semibold text-[#1E252B] outline-none focus:border-[#69A1D4]"
                                    >
                                        @forelse ($fundBalances as $item)
                                            <option
                                                value="{{ $item['fund']->id }}"
                                                data-balance="{{ $item['balance'] }}"
                                                @selected((int) $defaultFundId === (int) $item['fund']->id)
                                            >
                                                {{ $item['fund']->name }} — Saldo Rp {{ number_format($item['balance'], 0, ',', '.') }}
                                            </option>
                                        @empty
                                            <option value="">Tidak ada dana aktif</option>
                                        @endforelse
                                    </select>
                                    <p class="mt-1.5 text-[11px] text-[#4E565E]">
                                        Saldo tersedia saat ini:
                                        <strong id="selected-fund-balance" class="tabular-nums text-[#4E6330]">
                                            Rp {{ number_format($selectedFundBalance, 0, ',', '.') }}
                                        </strong>
                                    </p>
                                </div>

                                <div>
                                    <label for="amount_approved" class="block text-xs font-bold text-[#1E252B]">
                                        Nominal Disetujui (Rp) <span class="text-[#A84628]">*</span>
                                    </label>
                                    <input
                                        id="amount_approved"
                                        name="amount_approved"
                                        type="number"
                                        min="1"
                                        max="{{ $donationRequest->amount_requested }}"
                                        step="1"
                                        required
                                        value="{{ old('amount_approved', $suggestedAmount) }}"
                                        class="tabular-nums mt-1.5 w-full rounded-xl border border-[#D5CEC0] bg-white px-3.5 py-2.5 text-sm font-extrabold text-[#1E252B] outline-none focus:border-[#69A1D4]"
                                    >
                                    <p class="mt-1 text-[11px] text-[#7C7A72]">
                                        Batas: Rp 1 s/d Rp {{ number_format($donationRequest->amount_requested, 0, ',', '.') }} (tidak boleh melebihi saldo dana).
                                    </p>
                                    <p id="balance-warning" class="mt-1 hidden text-[11px] font-bold text-[#A84628]">
                                        Nominal melebihi saldo dana sumber terpilih.
                                    </p>
                                </div>

                                <p class="rounded-xl border border-[#C5D6B0] bg-[#EDF3E4]/70 px-3.5 py-2.5 text-[11px] leading-relaxed text-[#4E6330]">
                                    Menyetujui pengajuan ini akan langsung mencatat pengeluaran resmi, mengurangi saldo dana sumber, dan menerbitkan <strong>Nota PDF otomatis</strong>.
                                </p>

                                <button
                                    id="kepsek-bantuan-show-btn-approve"
                                    type="submit"
                                    class="w-full cursor-pointer rounded-full bg-[#6E824C] px-5 py-2.5 text-xs font-extrabold text-white transition hover:bg-[#5A6B3E]"
                                >
                                    Setujui &amp; Terbitkan Nota
                                </button>
                            </form>

                            <div class="border-t border-[#EFE8D8] pt-4">
                                {{-- Form Tolak Pengajuan --}}
                                <form id="kepsek-bantuan-show-form-reject" method="POST" action="{{ route('kepala-sekolah.persetujuan.bantuan.reject', $donationRequest) }}" class="space-y-3">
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
                                            placeholder="Tuliskan alasan penolakan (minimal 5 karakter)..."
                                            class="mt-1.5 w-full rounded-xl border border-[#D5CEC0] bg-white px-3.5 py-2.5 text-xs text-[#1E252B] outline-none focus:border-[#E87B5A]"
                                        >{{ old('rejection_note') }}</textarea>
                                    </div>
                                    <button
                                        id="kepsek-bantuan-show-btn-reject"
                                        type="submit"
                                        class="w-full cursor-pointer rounded-full border border-[#F2C2B0] bg-[#FCEAE3] px-5 py-2.5 text-xs font-extrabold text-[#A84628] transition hover:bg-[#F8D8CC]"
                                    >
                                        Tolak Pengajuan
                                    </button>
                                </form>
                            </div>
                        @else
                            <div id="kepsek-bantuan-show-decision-summary" class="space-y-3 rounded-xl border border-[#EFE8D8] bg-[#FAF5EB]/70 p-4 text-xs">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-bold text-[#7C7A72]">Status Saat Ini</span>
                                    <span id="kepsek-bantuan-show-summary-status" class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-bold {{ $badge['class'] }}">
                                        {{ $badge['label'] }}
                                    </span>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-bold text-[#7C7A72]">Diputuskan Oleh</span>
                                    <span id="kepsek-bantuan-show-summary-approver" class="font-bold text-[#1E252B]">{{ $donationRequest->approver?->name ?? $donationRequest->reviewer?->name ?? '-' }}</span>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-bold text-[#7C7A72]">Waktu Keputusan</span>
                                    <span id="kepsek-bantuan-show-summary-approved-at" class="tabular-nums font-semibold text-[#4E565E]">
                                        {{ ($donationRequest->approved_at ?? $donationRequest->reviewed_at)?->translatedFormat('d M Y, H:i') ?? '-' }}
                                    </span>
                                </div>
                                @if ($donationRequest->fund)
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-bold text-[#7C7A72]">Dana Sumber</span>
                                        <span id="kepsek-bantuan-show-summary-fund" class="font-bold text-[#1E252B]">{{ $donationRequest->fund->name }}</span>
                                    </div>
                                @endif
                                @if ($donationRequest->amount_approved)
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-bold text-[#7C7A72]">Nominal Disetujui</span>
                                        <span id="kepsek-bantuan-show-summary-amount" class="tabular-nums font-extrabold text-[#4E6330]">
                                            Rp {{ number_format($donationRequest->amount_approved, 0, ',', '.') }}
                                        </span>
                                    </div>
                                @endif
                                @if ($approvedExpense ?? null)
                                    <div class="flex items-center justify-between gap-2 border-t border-[#DDD5C7] pt-3">
                                        <span class="font-bold text-[#7C7A72]">Nomor Nota Resmi</span>
                                        <span id="kepsek-bantuan-show-summary-receipt" class="tabular-nums font-mono font-extrabold text-[#1E252B]">
                                            {{ $approvedExpense->receipt_number }}
                                        </span>
                                    </div>
                                    <div class="flex flex-wrap gap-2 pt-2">
                                        <a
                                            id="kepsek-bantuan-show-btn-download-nota"
                                            href="{{ route('pengeluaran.nota-pdf', $approvedExpense) }}"
                                            class="inline-flex flex-1 items-center justify-center rounded-full bg-[#E87B5A] px-4 py-2 text-xs font-bold text-white transition hover:bg-[#D66A4A]"
                                        >
                                            Unduh Nota PDF
                                        </a>
                                        <a
                                            id="kepsek-bantuan-show-btn-preview-nota"
                                            href="{{ route('pengeluaran.nota-pdf', [$approvedExpense, 'mode' => 'preview']) }}"
                                            target="_blank"
                                            class="inline-flex items-center justify-center rounded-full border border-[#2C343C] bg-white px-4 py-2 text-xs font-bold text-[#1E252B] transition hover:bg-[#FAF5EB]"
                                        >
                                            Pratinjau
                                        </a>
                                    </div>
                                    <a
                                        id="kepsek-bantuan-show-link-expense"
                                        href="{{ route('kepala-sekolah.persetujuan.pengeluaran.show', $approvedExpense) }}"
                                        class="block pt-1 text-center text-[11px] font-bold text-[#346392] hover:underline"
                                    >
                                        Lihat Detail Laporan Pengeluaran &rarr;
                                    </a>
                                @endif
                                @if ($donationRequest->rejection_note)
                                    <div class="border-t border-[#DDD5C7] pt-3">
                                        <p class="font-bold text-[#A84628]">Alasan Penolakan:</p>
                                        <p id="kepsek-bantuan-show-summary-rejection" class="mt-1 whitespace-pre-line text-[#4E565E]">{{ $donationRequest->rejection_note }}</p>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>
                </section>
            </div>
        </div>
    </div>

    @if ($donationRequest->status === 'pending_kepsek')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const fundSelect = document.getElementById('fund_id');
                const balanceEl = document.getElementById('selected-fund-balance');
                const amountInput = document.getElementById('amount_approved');
                const warningEl = document.getElementById('balance-warning');

                if (!fundSelect || !balanceEl || !amountInput || !warningEl) {
                    return;
                }

                const formatter = new Intl.NumberFormat('id-ID');

                const syncBalance = () => {
                    const option = fundSelect.options[fundSelect.selectedIndex];
                    const balance = Number(option?.dataset.balance ?? 0);
                    const amount = Number(amountInput.value || 0);

                    balanceEl.textContent = `Rp ${formatter.format(balance)}`;
                    warningEl.classList.toggle('hidden', amount <= balance);
                };

                fundSelect.addEventListener('change', syncBalance);
                amountInput.addEventListener('input', syncBalance);
                syncBalance();
            });
        </script>
    @endif
@endsection
