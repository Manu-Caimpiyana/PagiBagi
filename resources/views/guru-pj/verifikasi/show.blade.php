@extends('layouts.app')

@section('title', 'Periksa Setoran ' . ($submission->rombel?->name ?? '') . ' — Pagi Berbagi')

@section('nav_links')
    <a id="verifikasi-show-nav-verifikasi" href="{{ route('guru-pj.verifikasi.index') }}" class="border-b-2 border-white pb-1 font-semibold text-white">Verifikasi Setoran</a>
    <a id="verifikasi-show-nav-akun" href="{{ route('guru-pj.akun.index') }}" class="text-white/85 transition hover:text-white">Kelola Akun</a>
    <a id="verifikasi-show-nav-rombel" href="{{ route('guru-pj.rombel.index') }}" class="text-white/85 transition hover:text-white">Rombel &amp; Rayon</a>
    <span id="verifikasi-show-nav-pengeluaran" class="cursor-default text-white/75" title="Hadir di US-16">Pengeluaran</span>
@endsection

@php
    $statusBadges = [
        'draft' => ['label' => 'Draft', 'class' => 'border-[#D6CFC0] bg-[#EFE8D8] text-[#5C584F]'],
        'submitted' => ['label' => 'Menunggu Verifikasi', 'class' => 'border-[#B9D4F1] bg-[#E7F1FC] text-[#346392]'],
        'revision_requested' => ['label' => 'Perlu Revisi', 'class' => 'border-[#F2C2B0] bg-[#FCEAE3] text-[#A84628]'],
        'verified' => ['label' => 'Terverifikasi', 'class' => 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330]'],
    ];
    $badge = $statusBadges[$submission->status] ?? $statusBadges['draft'];
    $denominations = \App\Services\Collections\CollectionSubmissionService::CASH_DENOMINATIONS;
@endphp

@section('header_hero')
    <div id="verifikasi-show-hero" class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p id="verifikasi-show-eyebrow" class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#E8F2FC]">
                PEMERIKSAAN SETORAN KELAS
            </p>
            <h1 id="verifikasi-show-heading" class="mt-1 text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                Setoran {{ $submission->rombel?->name ?? 'Rombel' }}
            </h1>
            <p id="verifikasi-show-subtitle" class="mt-1.5 text-sm text-[#E8F2FC]">
                <span class="tabular-nums">Jumat, {{ $submission->collection_date?->translatedFormat('d F Y') ?? '-' }}</span>
                &middot; Pengirim: {{ $submission->submitter?->name ?? '-' }}
                @if ($submission->submitted_at)
                    &middot; <span class="tabular-nums">Dikirim {{ $submission->submitted_at->translatedFormat('d M Y, H:i') }}</span>
                @endif
            </p>
        </div>

        <div id="verifikasi-show-hero-actions" class="flex flex-wrap items-center gap-2.5">
            <span id="verifikasi-show-status-badge" class="inline-flex items-center rounded-full border px-3.5 py-1.5 text-xs font-bold {{ $badge['class'] }}">
                {{ $badge['label'] }}
            </span>
            <a id="verifikasi-show-btn-back" href="{{ route('guru-pj.verifikasi.index') }}" class="inline-flex items-center gap-1.5 rounded-full bg-white px-5 py-2.5 text-sm font-bold text-[#1E252B] shadow-xs transition hover:bg-[#FAF5EB]">
                <span aria-hidden="true">&larr;</span>
                <span>Kembali ke Daftar</span>
            </a>
        </div>
    </div>
@endsection

@section('content')
    <div id="verifikasi-show-container" class="space-y-6">
        {{-- Banner Status Penyerahan Map Fisik --}}
        @if ($submission->status === 'submitted' && ! $submission->physical_form_handed_over)
            <section id="verifikasi-show-handover-warning" class="rounded-xl border-[1.5px] border-[#A84628] bg-[#FCEAE3] px-5 py-4 text-xs font-semibold text-[#A84628]" role="alert">
                Sekretaris belum menandai map fisik diserahkan. Pastikan uang fisik &amp; map telah diterima sebelum mengesahkan.
            </section>
        @elseif ($submission->physical_form_handed_over)
            <section id="verifikasi-show-handover-ok" class="rounded-xl border border-[#C5D6B0] bg-[#EDF3E4] px-5 py-3 text-xs font-bold text-[#4E6330]">
                &#10003; Map fisik ditandai sudah diserahkan oleh sekretaris.
            </section>
        @endif

        @if ($errors->any())
            <section id="verifikasi-show-errors" class="rounded-xl border border-[#F2C2B0] bg-[#FCEAE3] px-5 py-4 text-xs text-[#A84628]" role="alert">
                <p id="verifikasi-show-errors-title" class="font-extrabold">Periksa kembali input verifikasi Anda:</p>
                <ul class="mt-1.5 list-disc space-y-1 pl-4">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </section>
        @endif

        <div class="grid gap-6 lg:grid-cols-12">
            {{-- Kolom Kiri (7 kolom): Pecahan Uang & Rincian Kontribusi Siswa --}}
            <div class="space-y-6 lg:col-span-7">
                {{-- Ringkasan Setoran Gabungan & Rincian 8 Pecahan Smart Cash Counter --}}
                @php
                    $totalDigitalSubmission = (int) $submission->fundTotals->sum('digital_amount');
                    $totalPhysicalSubmission = (int) $submission->physical_amount;
                    $submissionDiscrepancy = $totalPhysicalSubmission - $totalDigitalSubmission;
                    $breakdown = is_array($submission->cash_breakdown) ? $submission->cash_breakdown : [];
                @endphp
                <section id="verifikasi-show-funds-section" class="space-y-4">
                    <div id="verifikasi-show-cash-card" class="pb-dashboard-card overflow-hidden">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#EFE8D8] bg-[#FAF3E5] px-5 py-3.5">
                            <div>
                                <p class="text-[10px] font-bold uppercase tracking-[0.08em] text-[#E87B5A]">SMART CASH COUNTER ROMBEL</p>
                                <h2 id="verifikasi-show-cash-title" class="text-sm font-extrabold text-[#1E252B]">
                                    Rincian 8 Pecahan Uang Fisik
                                </h2>
                            </div>
                            <div class="tabular-nums flex flex-wrap items-center gap-4 text-xs">
                                <span class="text-[#4E565E]">
                                    Digital: <strong id="verifikasi-show-total-digital" class="text-[#1E252B]">Rp {{ number_format($totalDigitalSubmission, 0, ',', '.') }}</strong>
                                </span>
                                <span class="text-[#4E565E]">
                                    Fisik: <strong id="verifikasi-show-total-physical" class="text-[#1E252B]">Rp {{ number_format($totalPhysicalSubmission, 0, ',', '.') }}</strong>
                                </span>
                                <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-bold {{ $submissionDiscrepancy === 0 ? 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330]' : 'border-[#F2C2B0] bg-[#FCEAE3] text-[#A84628]' }}">
                                    {{ $submissionDiscrepancy === 0 ? 'Cocok' : 'Selisih ' . ($submissionDiscrepancy > 0 ? '+' : '-') . 'Rp ' . number_format(abs($submissionDiscrepancy), 0, ',', '.') }}
                                </span>
                            </div>
                        </div>

                        <div class="space-y-4 p-4">
                            <div class="flex flex-wrap gap-2">
                                @foreach ($submission->fundTotals as $fundTotal)
                                    <div id="verifikasi-show-fund-pill-{{ $fundTotal->fund_id }}" class="tabular-nums inline-flex items-center gap-2 rounded-lg border border-[#EFE8D8] bg-[#FAF5EB]/70 px-3 py-1.5 text-xs">
                                        <span class="font-bold text-[#4E565E]">{{ $fundTotal->fund?->name ?? 'Dana' }}:</span>
                                        <strong id="verifikasi-show-fund-digital-{{ $fundTotal->fund_id }}" class="text-[#1E252B]">Rp {{ number_format($fundTotal->digital_amount, 0, ',', '.') }}</strong>
                                    </div>
                                @endforeach
                            </div>

                            <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                                @foreach ($denominations as $denom)
                                    @php
                                        $count = (int) ($breakdown[(string) $denom] ?? 0);
                                    @endphp
                                    <div id="verifikasi-show-denom-{{ $denom }}" class="rounded-lg border border-[#EFE8D8] bg-[#FAF5EB]/60 px-2.5 py-2 text-[11px]">
                                        <span class="tabular-nums block font-bold text-[#1E252B]">Rp {{ number_format($denom, 0, ',', '.') }}</span>
                                        <span id="verifikasi-show-denom-count-{{ $denom }}" class="tabular-nums text-[#4E565E]">{{ $count }} lbr/kpg</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </section>

                {{-- Tabel Editorial Rincian Kontribusi Siswa --}}
                <section id="verifikasi-show-students-section" class="pb-notebook-card overflow-hidden">
                    <div class="border-b border-[#EFE8D8] bg-[#FAF3E5] px-5 py-4">
                        <h2 id="verifikasi-show-students-heading" class="text-sm font-extrabold text-[#1E252B]">Rincian Kontribusi Siswa</h2>
                        <p id="verifikasi-show-students-subtitle" class="text-[11px] text-[#7C7A72]">
                            Menampilkan {{ $students->count() }} siswa aktif di {{ $submission->rombel?->name }}.
                        </p>
                    </div>

                    <div class="overflow-x-auto">
                        <table id="verifikasi-show-students-table" class="w-full border-collapse text-left text-xs">
                            <thead id="verifikasi-show-students-thead">
                                <tr id="verifikasi-show-students-head-row" class="border-b border-[#DDD5C7] bg-white text-[11px] font-semibold uppercase tracking-[0.06em] text-[#7C7A72]">
                                    <th class="py-3 pl-5 pr-3">No</th>
                                    <th class="px-3 py-3">Siswa (NIS)</th>
                                    @foreach ($submission->fundTotals as $fundTotal)
                                        <th class="px-3 py-3 text-right">{{ $fundTotal->fund?->name }}</th>
                                    @endforeach
                                    <th class="py-3 pl-3 pr-5 text-right">Total</th>
                                </tr>
                            </thead>
                            <tbody id="verifikasi-show-students-tbody" class="divide-y divide-[#DDD5C7]">
                                @forelse ($students as $idx => $student)
                                    @php
                                        $rowTotal = 0;
                                    @endphp
                                    <tr id="verifikasi-show-student-row-{{ $student->id }}">
                                        <td class="tabular-nums py-2.5 pl-5 pr-3 font-semibold text-[#7C7A72]">{{ $idx + 1 }}</td>
                                        <td class="px-3 py-2.5">
                                            <span id="verifikasi-show-student-name-{{ $student->id }}" class="font-bold text-[#1E252B]">{{ $student->name }}</span>
                                            <span id="verifikasi-show-student-nis-{{ $student->id }}" class="tabular-nums block font-mono text-[10px] text-[#7C7A72]">{{ $student->nis ?? '-' }}</span>
                                        </td>
                                        @foreach ($submission->fundTotals as $fundTotal)
                                            @php
                                                $amt = (int) ($contributionsMap[$student->id][$fundTotal->fund_id] ?? 0);
                                                $rowTotal += $amt;
                                            @endphp
                                            <td id="verifikasi-show-student-{{ $student->id }}-fund-{{ $fundTotal->fund_id }}" class="tabular-nums px-3 py-2.5 text-right {{ $amt > 0 ? 'font-semibold text-[#1E252B]' : 'text-[#7C7A72]' }}">
                                                Rp {{ number_format($amt, 0, ',', '.') }}
                                            </td>
                                        @endforeach
                                        <td id="verifikasi-show-student-total-{{ $student->id }}" class="tabular-nums py-2.5 pl-3 pr-5 text-right font-extrabold text-[#1E252B]">
                                            Rp {{ number_format($rowTotal, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr id="verifikasi-show-students-empty-row">
                                        <td colspan="{{ 3 + $submission->fundTotals->count() }}" class="py-8 text-center text-[#7C7A72]">
                                            Tidak ada siswa aktif di rombel ini.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

            {{-- Kolom Kanan (5 kolom): Panel Keputusan Guru PJ & Timeline --}}
            <div class="space-y-6 lg:col-span-5">
                <section id="verifikasi-show-decision-section" class="pb-notebook-card overflow-hidden">
                    <div class="border-b border-[#EFE8D8] bg-[#FAF3E5] px-5 py-4">
                        <p id="verifikasi-show-decision-eyebrow" class="text-[11px] font-bold uppercase tracking-[0.08em] text-[#E87B5A]">
                            KEPUTUSAN VERIFIKASI
                        </p>
                        <h2 id="verifikasi-show-decision-heading" class="text-base font-extrabold text-[#1E252B]">
                            {{ $submission->status === 'submitted' ? 'Sahkan atau Minta Revisi' : 'Ringkasan Keputusan' }}
                        </h2>
                    </div>

                    <div class="space-y-5 p-5">
                        @if ($submission->status === 'submitted')
                            {{-- Form 1: Sahkan & Verifikasi Setoran --}}
                            <form id="verifikasi-show-verify-form" method="POST" action="{{ route('guru-pj.verifikasi.verify', $submission) }}" class="space-y-4">
                                @csrf
                                <div class="space-y-3">
                                    @foreach ($submission->fundTotals as $fundTotal)
                                        @php
                                            $defaultVerified = old("verified_amounts.{$fundTotal->fund_id}", (int) $fundTotal->digital_amount);
                                        @endphp
                                        <div id="verifikasi-show-verify-fund-{{ $fundTotal->fund_id }}" class="rounded-xl border border-[#DDD5C7] bg-[#FAF5EB]/55 p-3.5">
                                            <div class="flex items-center justify-between text-xs">
                                                <label for="verified-{{ $fundTotal->fund_id }}" class="font-extrabold text-[#1E252B]">
                                                    {{ $fundTotal->fund?->name ?? 'Dana' }}
                                                </label>
                                                <span class="tabular-nums text-[11px] text-[#7C7A72]">
                                                    Digital: Rp {{ number_format($fundTotal->digital_amount, 0, ',', '.') }}
                                                </span>
                                            </div>

                                            <div class="relative mt-2">
                                                <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs font-semibold text-[#7C7A72]">Rp</span>
                                                <input
                                                    id="verified-{{ $fundTotal->fund_id }}"
                                                    type="number"
                                                    min="0"
                                                    step="1"
                                                    name="verified_amounts[{{ $fundTotal->fund_id }}]"
                                                    value="{{ $defaultVerified }}"
                                                    required
                                                    data-verify-amount
                                                    data-digital-amount="{{ (int) $fundTotal->digital_amount }}"
                                                    class="tabular-nums w-full rounded-lg border border-[#D5CEC0] bg-white py-2 pl-9 pr-3 text-right text-xs font-extrabold text-[#1E252B] outline-none focus:border-[#69A1D4]"
                                                >
                                            </div>
                                        </div>
                                    @endforeach
                                </div>

                                <div>
                                    <label for="verify-note" class="block text-xs font-bold text-[#1E252B]">
                                        Catatan Verifikasi <span class="font-normal text-[#7C7A72]">(wajib jika nominal berbeda dari digital)</span>
                                    </label>
                                    <textarea
                                        id="verify-note"
                                        name="verification_note"
                                        rows="2"
                                        placeholder="Opsional bila nominal sama; wajib diisi bila ada perbedaan."
                                        class="mt-1.5 w-full rounded-xl border border-[#D5CEC0] bg-[#FAF5EB]/55 p-3 text-xs text-[#1E252B] outline-none focus:border-[#69A1D4] focus:bg-white"
                                    >{{ old('verification_note') }}</textarea>
                                </div>

                                <button
                                    id="verifikasi-show-btn-verify"
                                    type="submit"
                                    class="w-full cursor-pointer rounded-full bg-[#8FA36B] px-5 py-2.5 text-xs font-bold text-white shadow-xs transition hover:bg-[#6E824C]"
                                >
                                    Sahkan &amp; Verifikasi Setoran
                                </button>
                            </form>

                            <hr class="border-[#DDD5C7]">

                            {{-- Form 2: Minta Revisi ke Sekretaris --}}
                            <form id="verifikasi-show-revision-form" method="POST" action="{{ route('guru-pj.verifikasi.revision', $submission) }}" class="space-y-3">
                                @csrf
                                <div>
                                    <label for="revision-note" class="block text-xs font-bold text-[#A84628]">
                                        Alasan Permintaan Revisi <span class="text-[#E87B5A]">*</span>
                                    </label>
                                    <textarea
                                        id="revision-note"
                                        name="verification_note"
                                        rows="2"
                                        required
                                        placeholder="Contoh: Uang fisik Infak Masjid kurang Rp 10.000 dari catatan."
                                        class="mt-1.5 w-full rounded-xl border border-[#F2C2B0] bg-[#FCEAE3]/40 p-3 text-xs text-[#1E252B] outline-none focus:border-[#E87B5A] focus:bg-white"
                                    ></textarea>
                                </div>

                                <button
                                    id="verifikasi-show-btn-revision"
                                    type="submit"
                                    class="w-full cursor-pointer rounded-full bg-[#232F3A] px-5 py-2.5 text-xs font-bold text-white shadow-xs transition hover:bg-[#161F27]"
                                >
                                    Minta Revisi ke Sekretaris
                                </button>
                            </form>
                        @elseif ($submission->status === 'verified')
                            <div id="verifikasi-show-verified-summary" class="space-y-3">
                                <div id="verifikasi-show-verified-banner" class="rounded-xl border border-[#C5D6B0] bg-[#EDF3E4] px-4 py-3 text-xs text-[#4E6330]">
                                    <p class="font-extrabold">Setoran Telah Disahkan (Immutable)</p>
                                    <p class="mt-0.5">
                                        Oleh {{ $submission->verifier?->name ?? '-' }}
                                        @if ($submission->verified_at)
                                            &middot; <span class="tabular-nums">{{ $submission->verified_at->translatedFormat('d M Y, H:i') }}</span>
                                        @endif
                                    </p>
                                </div>

                                <div class="divide-y divide-[#DDD5C7] rounded-xl border border-[#DDD5C7] text-xs">
                                    @foreach ($submission->fundTotals as $fundTotal)
                                        <div id="verifikasi-show-verified-fund-{{ $fundTotal->fund_id }}" class="flex items-center justify-between px-4 py-2.5">
                                            <span class="font-bold text-[#1E252B]">{{ $fundTotal->fund?->name }}</span>
                                            <span id="verifikasi-show-verified-amount-{{ $fundTotal->fund_id }}" class="tabular-nums font-extrabold text-[#4E6330]">
                                                Sah: Rp {{ number_format((int) $fundTotal->verified_amount, 0, ',', '.') }}
                                            </span>
                                        </div>
                                    @endforeach
                                </div>

                                @if ($submission->verification_note)
                                    <p id="verifikasi-show-verified-note" class="rounded-xl border border-[#EFE8D8] bg-[#FAF5EB] px-4 py-3 text-xs text-[#4E565E]">
                                        <strong>Catatan:</strong> {{ $submission->verification_note }}
                                    </p>
                                @endif
                            </div>
                        @else
                            <div id="verifikasi-show-non-submitted-info" class="rounded-xl border border-[#D6CFC0] bg-[#EFE8D8] px-4 py-3 text-xs text-[#5C584F]">
                                <p class="font-bold">Setoran berstatus {{ $badge['label'] }}</p>
                                <p class="mt-1">Keputusan verifikasi hanya dapat dilakukan ketika sekretaris telah mengirim setoran (`submitted`).</p>
                                @if ($submission->verification_note)
                                    <p id="verifikasi-show-last-note" class="mt-2"><strong>Catatan terakhir:</strong> {{ $submission->verification_note }}</p>
                                @endif
                            </div>
                        @endif
                    </div>
                </section>

                @include('sekretaris.setoran.partials.status-timeline', ['submission' => $submission])
            </div>
        </div>
    </div>
@endsection
