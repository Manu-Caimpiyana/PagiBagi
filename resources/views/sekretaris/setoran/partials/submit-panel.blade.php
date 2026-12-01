@php
    $grandDigital = (int) $displayFundTotals->sum('digital_amount');
    $physicalTotal = (int) $submission->physical_amount;
    $hasBreakdown = ! empty($submission->cash_breakdown);
    $isMatched = $grandDigital === $physicalTotal && ($grandDigital === 0 || $hasBreakdown);
    $canSubmit = $isEditable && $grandDigital > 0 && $isMatched;
@endphp

<section
    id="submit-panel-section"
    data-submit-panel
    class="pb-notebook-card overflow-hidden"
>
    {{-- Header --}}
    <div class="flex flex-col justify-between gap-2 border-b border-[#EFE8D8] bg-[#FAF3E5] px-5 py-4 sm:flex-row sm:items-center sm:px-6">
        <div>
            <p id="submit-panel-eyebrow" class="text-[11px] font-bold uppercase tracking-[0.08em] text-[#E87B5A]">
                RINGKASAN PRA-KIRIM &amp; SERAH TERIMA
            </p>
            <h2 id="submit-panel-heading" class="text-base font-extrabold text-[#1E252B]">
                Kirim Setoran ke Guru PJ
            </h2>
        </div>

        @if ($submission->status === 'submitted')
            <span id="submit-panel-submitted-badge" class="inline-flex items-center rounded-full border border-[#B9D4F1] bg-[#E7F1FC] px-3 py-1 text-xs font-bold text-[#346392]">
                Terkirim {{ $submission->submitted_at?->translatedFormat('d M Y, H:i') }}
            </span>
        @elseif ($submission->status === 'verified')
            <span id="submit-panel-verified-badge" class="inline-flex items-center rounded-full border border-[#C5D6B0] bg-[#EDF3E4] px-3 py-1 text-xs font-bold text-[#4E6330]">
                Terverifikasi {{ $submission->verified_at?->translatedFormat('d M Y, H:i') }}
            </span>
        @endif
    </div>

    <div class="space-y-5 p-5 sm:p-6">
        {{-- Ringkasan Digital Per Dana & Total Gabungan Rombel --}}
        <div class="overflow-x-auto">
            <table id="submit-panel-summary-table" class="w-full border-collapse text-left text-xs">
                <thead id="submit-panel-summary-thead">
                    <tr id="submit-panel-summary-header-row" class="border-b border-[#DDD5C7] text-[11px] font-semibold uppercase tracking-[0.06em] text-[#7C7A72]">
                        <th class="py-2.5 pr-4">Dana</th>
                        <th class="px-3 py-2.5 text-right">Total Digital</th>
                        <th class="px-3 py-2.5 text-right">Total Fisik</th>
                        <th class="py-2.5 pl-3 text-right">Status Kas</th>
                    </tr>
                </thead>
                <tbody id="submit-panel-summary-tbody" class="divide-y divide-[#DDD5C7]">
                    @foreach ($displayFundTotals as $fundTotal)
                        @php
                            $digital = (int) $fundTotal->digital_amount;
                        @endphp
                        <tr id="submit-panel-fund-row-{{ $fundTotal->fund_id }}" data-submit-fund-row="{{ $fundTotal->fund_id }}">
                            <td class="py-3 pr-4 font-bold text-[#1E252B]">
                                {{ $fundTotal->fund?->name ?? 'Dana' }}
                            </td>
                            <td id="submit-panel-fund-digital-{{ $fundTotal->fund_id }}" data-submit-fund-digital="{{ $fundTotal->fund_id }}" class="tabular-nums px-3 py-3 text-right font-semibold text-[#1E252B]">
                                Rp {{ number_format($digital, 0, ',', '.') }}
                            </td>
                            <td class="px-3 py-3 text-right text-[11px] text-[#7C7A72]">
                                &mdash;
                            </td>
                            <td class="py-3 pl-3 text-right text-[11px] text-[#7C7A72]">
                                Dihitung gabungan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot id="submit-panel-summary-tfoot">
                    <tr id="submit-panel-total-row" data-submit-total-row class="border-t-2 border-[#DDD5C7] bg-[#FAF5EB]/70">
                        <td class="py-3 pr-4 font-extrabold text-[#1E252B]">
                            Total Setoran Rombel
                        </td>
                        <td id="submit-panel-total-digital" data-submit-total-digital class="tabular-nums px-3 py-3 text-right font-extrabold text-[#1E252B]">
                            Rp {{ number_format($grandDigital, 0, ',', '.') }}
                        </td>
                        <td id="submit-panel-total-physical" data-submit-total-physical class="tabular-nums px-3 py-3 text-right font-extrabold text-[#1E252B]">
                            Rp {{ number_format($physicalTotal, 0, ',', '.') }}
                        </td>
                        <td class="py-3 pl-3 text-right">
                            <span
                                id="submit-panel-total-badge"
                                data-submit-total-badge
                                class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-bold {{ $isMatched ? 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330]' : 'border-[#F2C2B0] bg-[#FCEAE3] text-[#A84628]' }}"
                            >
                                {{ $isMatched ? 'Cocok' : 'Selisih' }}
                            </span>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>

        @if ($isEditable)
            {{-- Banner Peringatan Blokir Selisih / Kosong --}}
            <div
                id="submit-panel-warning"
                data-submit-warning
                class="{{ $canSubmit ? 'hidden' : '' }} rounded-xl border border-[#F2C2B0] bg-[#FCEAE3] px-4 py-3 text-xs font-semibold text-[#A84628]"
                role="status"
            >
                Samakan terlebih dahulu hitungan uang fisik dengan total digital pada Smart Cash Counter (dan pastikan total digital lebih dari Rp 0).
            </div>

            {{-- Form Kirim Setoran --}}
            <form id="submit-panel-form-submit" method="POST" action="{{ route('sekretaris.setoran.submit', $submission) }}" class="flex flex-col justify-between gap-4 border-t border-[#EFE8D8] pt-4 sm:flex-row sm:items-center">
                @csrf
                <label class="flex cursor-pointer items-center gap-2.5 text-xs font-semibold text-[#1E252B]">
                    <input
                        id="submit-panel-checkbox-handover"
                        type="checkbox"
                        name="physical_form_handed_over"
                        value="1"
                        @checked($submission->physical_form_handed_over)
                        class="h-4 w-4 rounded border-[#CFC6B4] text-[#E87B5A] focus:ring-[#69A1D4]"
                    >
                    <span>Map fisik &amp; uang tunai sudah diserahkan ke Guru PJ</span>
                </label>

                <button
                    id="submit-panel-btn-submit"
                    type="submit"
                    data-submit-btn
                    @disabled(! $canSubmit)
                    class="inline-flex cursor-pointer items-center justify-center gap-2 rounded-full bg-[#E87B5A] px-6 py-2.5 text-xs font-bold text-white shadow-xs transition hover:bg-[#D66A4A] disabled:cursor-not-allowed disabled:bg-[#232F3A]/35"
                >
                    <span>Kirim Setoran ke Guru PJ</span>
                    <span aria-hidden="true">&rarr;</span>
                </button>
            </form>
        @elseif ($submission->status === 'submitted')
            {{-- Status & Update Serah Terima Map Fisik saat Submitted --}}
            <div id="submit-panel-handover-box" class="flex flex-col justify-between gap-4 rounded-xl border border-[#EFE8D8] bg-[#FAF5EB]/70 px-4 py-3.5 sm:flex-row sm:items-center">
                <div class="text-xs">
                    <p id="submit-panel-handover-status" class="font-bold text-[#1E252B]">
                        Status Map Fisik:
                        @if ($submission->physical_form_handed_over)
                            <span class="text-[#4E6330]">Sudah Diserahkan ke Guru PJ</span>
                        @else
                            <span class="text-[#A84628]">Belum Diserahkan</span>
                        @endif
                    </p>
                    <p id="submit-panel-handover-hint" class="mt-0.5 text-[11px] text-[#7C7A72]">
                        Anda masih dapat memperbarui tanda serah terima map fisik sebelum setoran diverifikasi Guru PJ.
                    </p>
                </div>

                <form id="submit-panel-form-handover" method="POST" action="{{ route('sekretaris.setoran.physical-handover', $submission) }}">
                    @csrf
                    @method('PATCH')
                    <input id="submit-panel-input-handover-value" type="hidden" name="physical_form_handed_over" value="{{ $submission->physical_form_handed_over ? '0' : '1' }}">
                    <button
                        id="submit-panel-btn-handover"
                        type="submit"
                        class="cursor-pointer rounded-full {{ $submission->physical_form_handed_over ? 'border border-[#DDD5C7] bg-white text-[#4E565E] hover:bg-[#FAF5EB]' : 'bg-[#232F3A] text-white hover:bg-[#161F27]' }} px-4 py-2 text-xs font-bold transition"
                    >
                        {{ $submission->physical_form_handed_over ? 'Tandai Belum Diserahkan' : 'Tandai Map Fisik Sudah Diserahkan' }}
                    </button>
                </form>
            </div>
        @else
            <div id="submit-panel-verified-handover-box" class="rounded-xl border border-[#C5D6B0] bg-[#EDF3E4]/65 px-4 py-3 text-xs font-semibold text-[#4E6330]">
                Map fisik: {{ $submission->physical_form_handed_over ? 'Sudah diserahkan' : 'Tercatat belum diserahkan' }}
                @if ($submission->verifier)
                    &middot; Diverifikasi oleh {{ $submission->verifier->name }}
                @endif
            </div>
        @endif
    </div>
</section>
