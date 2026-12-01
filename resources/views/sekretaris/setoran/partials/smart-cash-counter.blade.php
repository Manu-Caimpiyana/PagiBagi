@php
    $denominations = \App\Services\Collections\CollectionSubmissionService::CASH_DENOMINATIONS;
    $digitalAmount = (int) $displayFundTotals->sum('digital_amount');
    $physicalAmount = (int) $submission->physical_amount;
    $discrepancy = $physicalAmount - $digitalAmount;
    $breakdown = is_array($submission->cash_breakdown) ? $submission->cash_breakdown : [];
    $hasBreakdown = ! empty($breakdown);
@endphp

@if ($displayFundTotals->isNotEmpty())
    <section
        id="smart-cash-counter-section"
        data-cash-counter
        data-editable="{{ $isEditable ? 'true' : 'false' }}"
        data-update-url="{{ route('sekretaris.setoran.cash-counter.update', $submission) }}"
        data-digital-amount="{{ $digitalAmount }}"
        data-physical-amount="{{ $physicalAmount }}"
        data-has-breakdown="{{ $hasBreakdown ? 'true' : 'false' }}"
        class="pb-notebook-card overflow-hidden"
    >
        {{-- Header Kartu --}}
        <div class="flex flex-col justify-between gap-2 border-b border-[#EFE8D8] bg-[#FAF3E5] px-5 py-4 sm:flex-row sm:items-center sm:px-6">
            <div>
                <p id="smart-cash-counter-eyebrow" class="text-[11px] font-bold uppercase tracking-[0.08em] text-[#E87B5A]">
                    SMART CASH COUNTER
                </p>
                <h2 id="smart-cash-counter-heading" class="text-base font-extrabold text-[#1E252B]">
                    Hitung Pecahan Uang Fisik Rombel
                </h2>
            </div>

            @if ($isEditable)
                <span
                    id="smart-cash-save-badge"
                    data-cash-save-badge
                    class="inline-flex items-center gap-1.5 self-start rounded-full border border-[#D6CFC0] bg-[#EFE8D8] px-3 py-1 text-xs font-bold text-[#5C584F] transition sm:self-auto"
                >
                    <span data-cash-save-dot class="h-1.5 w-1.5 rounded-full bg-[#7C7A72]"></span>
                    <span data-cash-save-text>{{ $hasBreakdown ? 'Hitungan fisik tersimpan' : 'Siap menghitung' }}</span>
                </span>
            @endif
        </div>

        {{-- Banner Error Server --}}
        <div
            id="smart-cash-error-banner"
            data-cash-error
            role="alert"
            class="hidden border-b border-[#F2C2B0] bg-[#FCEAE3] px-5 py-2.5 text-xs font-semibold text-[#A84628] sm:px-6"
        ></div>

        <div id="smart-cash-panel" data-cash-panel class="space-y-5 p-5 sm:p-6">
            {{-- 3 Kolom Ringkasan Perbandingan Gabungan --}}
            <div id="smart-cash-summary" class="grid gap-3 rounded-xl border border-[#DDD5C7] bg-[#FAF5EB]/65 p-4 sm:grid-cols-3">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Total Digital (Gabungan)</p>
                    <p id="smart-cash-digital" data-cash-digital class="tabular-nums mt-1 text-lg font-extrabold text-[#1E252B]">
                        Rp {{ number_format($digitalAmount, 0, ',', '.') }}
                    </p>
                    <p id="smart-cash-digital-breakdown" class="tabular-nums mt-1 text-[11px] text-[#7C7A72]">
                        @foreach ($displayFundTotals as $idx => $fundTotal)
                            @if ($idx > 0)
                                &nbsp;+&nbsp;
                            @endif
                            <span>{{ $fundTotal->fund?->name ?? 'Dana' }}: <strong data-cash-fund-digital="{{ $fundTotal->fund_id }}" class="font-semibold text-[#4E565E]">Rp {{ number_format((int) $fundTotal->digital_amount, 0, ',', '.') }}</strong></span>
                        @endforeach
                    </p>
                </div>
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Total Fisik</p>
                    <p id="smart-cash-physical" data-cash-physical class="tabular-nums mt-1 text-lg font-extrabold text-[#1E252B]">
                        Rp {{ number_format($physicalAmount, 0, ',', '.') }}
                    </p>
                    <p class="mt-1 text-[11px] text-[#7C7A72]">Total seluruh uang tunai di kelas</p>
                </div>
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Selisih</p>
                    <p
                        id="smart-cash-discrepancy"
                        data-cash-discrepancy
                        class="tabular-nums mt-1 text-lg font-extrabold {{ $discrepancy === 0 ? 'text-[#4E6330]' : 'text-[#A84628]' }}"
                    >
                        {{ $discrepancy > 0 ? '+' : ($discrepancy < 0 ? '-' : '') }}Rp {{ number_format(abs($discrepancy), 0, ',', '.') }}
                    </p>
                </div>
            </div>

            {{-- Banner Status Cocok / Selisih --}}
            <div
                id="smart-cash-banner"
                data-cash-banner
                class="rounded-xl border px-4 py-3 text-xs font-bold {{ $discrepancy === 0 ? 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330]' : 'border-[#F2C2B0] bg-[#FCEAE3] text-[#A84628]' }}"
            >
                @if ($discrepancy === 0)
                    Cocok &mdash; Total uang fisik sesuai catatan digital gabungan rombel.
                @elseif ($discrepancy > 0)
                    Selisih Lebih +Rp {{ number_format($discrepancy, 0, ',', '.') }} &mdash; Uang fisik lebih besar dari catatan digital.
                @else
                    Selisih Kurang -Rp {{ number_format(abs($discrepancy), 0, ',', '.') }} &mdash; Uang fisik kurang dari catatan digital.
                @endif
            </div>

            {{-- Grid 8 Pecahan Resmi PRD --}}
            <div id="smart-cash-denominations" class="divide-y divide-[#DDD5C7] rounded-xl border border-[#DDD5C7]">
                @foreach ($denominations as $denomination)
                    @php
                        $count = (int) ($breakdown[(string) $denomination] ?? 0);
                        $subtotal = $denomination * $count;
                    @endphp
                    <div id="smart-cash-denom-row-{{ $denomination }}" class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 sm:flex-nowrap">
                        <div class="w-28 shrink-0">
                            <span class="tabular-nums text-xs font-extrabold text-[#1E252B] sm:text-sm">
                                Rp {{ number_format($denomination, 0, ',', '.') }}
                            </span>
                            <span class="block text-[10px] font-semibold text-[#7C7A72]">
                                {{ $denomination >= 1000 ? 'Uang Kertas/Koin' : 'Uang Koin' }}
                            </span>
                        </div>

                        <div class="flex items-center gap-1.5">
                            @if ($isEditable)
                                <button
                                    id="smart-cash-btn-minus-{{ $denomination }}"
                                    type="button"
                                    data-cash-step="-1"
                                    data-denomination="{{ $denomination }}"
                                    aria-label="Kurangi pecahan Rp {{ number_format($denomination, 0, ',', '.') }}"
                                    class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border border-[#D5CEC0] bg-[#FAF5EB] text-sm font-extrabold text-[#1E252B] transition hover:bg-[#EFE8D8]"
                                >
                                    &minus;
                                </button>
                            @endif

                            <input
                                id="smart-cash-input-{{ $denomination }}"
                                type="text"
                                inputmode="numeric"
                                autocomplete="off"
                                value="{{ $count }}"
                                @disabled(! $isEditable)
                                data-cash-input
                                data-denomination="{{ $denomination }}"
                                aria-label="Jumlah lembar/keping pecahan Rp {{ number_format($denomination, 0, ',', '.') }}"
                                class="tabular-nums h-8 w-20 rounded-lg border px-2.5 text-center text-xs font-bold outline-none transition {{ $isEditable ? 'border-[#D5CEC0] bg-white text-[#1E252B] focus:border-[#69A1D4] focus:ring-2 focus:ring-[#69A1D4]/25' : 'cursor-not-allowed border-[#E5DEC9] bg-[#FAF5EB] text-[#4E565E]' }}"
                            >

                            @if ($isEditable)
                                <button
                                    id="smart-cash-btn-plus-{{ $denomination }}"
                                    type="button"
                                    data-cash-step="1"
                                    data-denomination="{{ $denomination }}"
                                    aria-label="Tambah pecahan Rp {{ number_format($denomination, 0, ',', '.') }}"
                                    class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border border-[#D5CEC0] bg-[#FAF5EB] text-sm font-extrabold text-[#1E252B] transition hover:bg-[#EFE8D8]"
                                >
                                    +
                                </button>
                            @endif
                        </div>

                        <div class="w-32 text-right">
                            <span
                                id="smart-cash-subtotal-{{ $denomination }}"
                                data-cash-subtotal="{{ $denomination }}"
                                class="tabular-nums text-xs font-extrabold {{ $subtotal > 0 ? 'text-[#1E252B]' : 'text-[#7C7A72]' }}"
                            >
                                Rp {{ number_format($subtotal, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Footer Aksi (Hanya Mode Draft) --}}
            @if ($isEditable)
                <div class="flex flex-col justify-between gap-3 border-t border-[#EFE8D8] pt-4 sm:flex-row sm:items-center">
                    <p class="text-[11px] text-[#7C7A72]">
                        Hitung seluruh uang tunai rombel sekaligus — tersimpan otomatis sebagai draft saat angka diubah.
                    </p>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <button
                            id="smart-cash-btn-reset"
                            type="button"
                            data-cash-reset
                            class="cursor-pointer rounded-full border border-[#DDD5C7] bg-white px-4 py-2 text-xs font-bold text-[#4E565E] transition hover:bg-[#FAF5EB]"
                        >
                            Nolkan Pecahan
                        </button>
                        <button
                            id="smart-cash-btn-save"
                            type="button"
                            data-cash-save-btn
                            class="cursor-pointer rounded-full bg-[#232F3A] px-5 py-2 text-xs font-bold text-white shadow-xs transition hover:bg-[#161F27]"
                        >
                            Simpan Hitungan Fisik
                        </button>
                    </div>
                </div>
            @endif
        </div>
    </section>
@endif
