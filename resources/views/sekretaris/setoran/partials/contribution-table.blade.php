@php
    $grandDigitalTotal = (int) $displayFundTotals->sum('digital_amount');
    $contributingCount = $students->filter(function ($student) use ($displayFundTotals, $contributionsMap): bool {
        foreach ($displayFundTotals as $fundTotal) {
            if (($contributionsMap[$student->id][$fundTotal->fund_id] ?? 0) > 0) {
                return true;
            }
        }

        return false;
    })->count();

    $fundDotColors = [
        'masjid' => 'bg-[#8FA36B]',
        'pagi_berbagi' => 'bg-[#E87B5A]',
        'campaign' => 'bg-[#69A1D4]',
    ];
@endphp

<section
    id="contribution-table-section"
    class="pb-notebook-card overflow-hidden"
    data-contribution-matrix
    data-editable="{{ $isEditable ? 'true' : 'false' }}"
    data-upsert-url="{{ route('sekretaris.setoran.contributions.upsert', $submission) }}"
    data-initial-has-data="{{ $grandDigitalTotal > 0 ? 'true' : 'false' }}"
>
    {{-- Header Tabel & Status Autosave --}}
    <div id="contribution-table-header" class="flex flex-col justify-between gap-3 border-b border-[#EFE8D8] bg-[#FAF3E5] px-5 py-4 sm:flex-row sm:items-center sm:px-6">
        <div>
            <h2 id="contribution-table-heading" class="text-base font-extrabold text-[#1E252B]">Daftar Siswa Aktif Rombel</h2>
            <p id="contribution-table-subtitle" class="mt-0.5 text-xs text-[#7C7A72]">
                Menampilkan seluruh siswa aktif di {{ $submission->rombel?->name }}
                (<span id="contribution-table-participant-count" class="tabular-nums" data-participant-count>{{ $contributingCount }}</span>/<span id="contribution-table-total-students" class="tabular-nums">{{ $students->count() }}</span> siswa tercatat berinfak).
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($isEditable)
                <span
                    id="contribution-table-autosave-badge"
                    data-autosave-badge
                    class="inline-flex items-center gap-1.5 rounded-full border {{ $grandDigitalTotal > 0 ? 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330]' : 'border-[#D6CFC0] bg-[#EFE8D8] text-[#5C584F]' }} px-3 py-1 text-xs font-bold transition"
                >
                    <span data-autosave-dot class="h-1.5 w-1.5 rounded-full {{ $grandDigitalTotal > 0 ? 'bg-[#8FA36B]' : 'bg-[#7C7A72]' }}"></span>
                    <span id="contribution-table-autosave-text" data-autosave-text>{{ $grandDigitalTotal > 0 ? 'Tersimpan sebagai draft' : 'Siap mencatat' }}</span>
                </span>

                <button
                    id="contribution-table-btn-autosave-retry"
                    type="button"
                    data-autosave-retry
                    class="hidden cursor-pointer rounded-full border border-[#E87B5A] bg-white px-3 py-1 text-xs font-bold text-[#A84628] transition hover:bg-[#FCEAE3]"
                >
                    Kirim Ulang
                </button>
            @else
                <span id="contribution-table-readonly-badge" class="inline-flex items-center gap-1.5 rounded-full border border-[#D6CFC0] bg-[#EFE8D8] px-3 py-1 text-xs font-bold text-[#5C584F]">
                    <span class="h-1.5 w-1.5 rounded-full bg-[#7C7A72]"></span>
                    <span>Terkunci (Baca-Saja)</span>
                </span>
            @endif
        </div>
    </div>

    {{-- Banner Error Autosave / Validasi Sel --}}
    <div
        id="contribution-table-autosave-error"
        data-autosave-error
        role="alert"
        class="hidden border-b border-[#F2C2B0] bg-[#FCEAE3] px-5 py-2.5 text-xs font-semibold text-[#A84628] sm:px-6"
    ></div>

    {{-- Toolbar Pencarian Siswa Cepat --}}
    <div id="contribution-table-toolbar" class="flex flex-col justify-between gap-3 border-b border-[#EFE8D8] bg-white px-5 py-3.5 sm:flex-row sm:items-center sm:px-6">
        <div class="relative w-full sm:max-w-xs">
            <svg class="pointer-events-none absolute left-3 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-[#7C7A72]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="8"/>
                <line x1="21" y1="21" x2="16.65" y2="16.65"/>
            </svg>
            <input
                id="contribution-table-input-search"
                type="text"
                data-student-search
                placeholder="Cari nama atau NIS siswa..."
                aria-label="Cari nama atau NIS siswa"
                class="w-full rounded-full border border-[#DDD5C7] bg-[#FAF5EB]/70 py-1.5 pl-8 pr-8 text-xs font-medium text-[#1E252B] placeholder-[#7C7A72] outline-none transition focus:border-[#69A1D4] focus:bg-white focus:ring-2 focus:ring-[#69A1D4]/20"
            >
            <button
                id="contribution-table-btn-search-clear"
                type="button"
                data-student-search-clear
                aria-label="Bersihkan pencarian"
                class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 cursor-pointer text-xs font-bold text-[#7C7A72] hover:text-[#1E252B]"
            >
                &times;
            </button>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 text-[11px] text-[#7C7A72]">
            <span>
                Menampilkan <strong id="contribution-table-visible-count" class="tabular-nums text-[#1E252B]" data-student-visible-count>{{ $students->count() }}</strong> dari <span class="tabular-nums">{{ $students->count() }}</span> siswa
            </span>
            @if ($isEditable)
                <span class="hidden sm:inline">&middot; Ketik angka bulat rupiah (&ge; 0). Nilai 0 atau kosong tidak dicatat.</span>
            @endif
        </div>
    </div>

    {{-- Tabel Matriks Siswa x Dana (Sticky Left Student Column) --}}
    <div class="relative overflow-x-auto">
        <table id="contribution-table" class="w-full min-w-[540px] border-collapse text-left">
            <thead id="contribution-table-thead">
                <tr id="contribution-table-header-row" class="border-b border-[#DDD5C7] bg-white text-[11px] font-semibold uppercase tracking-[0.06em] text-[#7C7A72]">
                    <th class="sticky left-0 z-20 min-w-[205px] border-r border-[#DDD5C7] bg-white py-3 pl-5 pr-3 sm:min-w-[260px] sm:pl-6">
                        <div class="flex items-center gap-2">
                            @if ($isEditable && $students->isNotEmpty())
                                <input
                                    id="contribution-table-checkbox-select-all"
                                    type="checkbox"
                                    data-bulk-select-all
                                    title="Pilih semua siswa untuk Bulk Fill"
                                    aria-label="Pilih semua siswa untuk Bulk Fill"
                                    class="h-3.5 w-3.5 cursor-pointer rounded border-[#CFC6B4] text-[#E87B5A] focus:ring-[#69A1D4]"
                                >
                            @endif
                            <span>No &middot; Siswa (NIS)</span>
                        </div>
                    </th>
                    @foreach ($displayFundTotals as $fundTotal)
                        @php
                            $dotColor = $fundDotColors[$fundTotal->fund?->type ?? 'campaign'] ?? 'bg-[#69A1D4]';
                        @endphp
                        <th class="min-w-[152px] px-3 py-3 text-right">
                            <span class="inline-flex items-center justify-end gap-1.5">
                                <span class="h-2 w-2 rounded-full {{ $dotColor }}"></span>
                                <span>{{ $fundTotal->fund?->name ?? 'Dana' }}</span>
                            </span>
                        </th>
                    @endforeach
                    <th class="min-w-[125px] py-3 pl-3 pr-5 text-right sm:pr-6">
                        Total Siswa
                    </th>
                </tr>
            </thead>

            <tbody id="contribution-table-tbody" class="divide-y divide-[#DDD5C7] text-sm">
                @forelse ($students as $idx => $student)
                    @php
                        $studentTotal = 0;
                        foreach ($displayFundTotals as $fundTotal) {
                            $studentTotal += (int) ($contributionsMap[$student->id][$fundTotal->fund_id] ?? 0);
                        }
                    @endphp
                    <tr
                        id="contribution-table-row-{{ $student->id }}"
                        data-student-row
                        data-user-id="{{ $student->id }}"
                        data-student-name="{{ mb_strtolower($student->name) }}"
                        data-student-nis="{{ mb_strtolower($student->nis ?? '') }}"
                        class="group transition-colors hover:bg-[#FAF5EB]/45"
                    >
                        <td class="sticky left-0 z-10 border-r border-[#DDD5C7] bg-white py-3 pl-5 pr-3 group-hover:bg-[#FDF9F1] sm:pl-6">
                            <div class="flex items-start gap-2.5">
                                @if ($isEditable)
                                    <input
                                        id="contribution-table-checkbox-student-{{ $student->id }}"
                                        type="checkbox"
                                        value="{{ $student->id }}"
                                        data-bulk-student-checkbox
                                        aria-label="Pilih {{ $student->name }} untuk Bulk Fill"
                                        class="mt-1 h-3.5 w-3.5 shrink-0 cursor-pointer rounded border-[#CFC6B4] text-[#E87B5A] focus:ring-[#69A1D4]"
                                    >
                                @endif
                                <span class="tabular-nums mt-0.5 w-5 shrink-0 text-[11px] font-bold text-[#7C7A72]">
                                    {{ $idx + 1 }}.
                                </span>
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span id="contribution-table-student-name-{{ $student->id }}" class="truncate text-xs font-bold text-[#1E252B] sm:text-sm">{{ $student->name }}</span>
                                        @if ($student->role === 'sekretaris')
                                            <span id="contribution-table-student-role-{{ $student->id }}" class="rounded-full border border-[#B9D4F1] bg-[#E7F1FC] px-2 py-0.5 text-[10px] font-bold text-[#346392]">Sekretaris</span>
                                        @endif
                                    </div>
                                    <p id="contribution-table-student-nis-{{ $student->id }}" class="tabular-nums mt-0.5 font-mono text-[11px] font-semibold text-[#7C7A72]">
                                        {{ $student->nis ?? '-' }}
                                    </p>
                                </div>
                            </div>
                        </td>

                        @foreach ($displayFundTotals as $fundTotal)
                            @php
                                $amount = (int) ($contributionsMap[$student->id][$fundTotal->fund_id] ?? 0);
                            @endphp
                            <td class="px-3 py-2.5 text-right">
                                <div class="relative ml-auto w-full max-w-[144px]">
                                    <span class="pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-[11px] font-semibold text-[#7C7A72]">
                                        Rp
                                    </span>
                                    <input
                                        id="contribution-table-input-{{ $student->id }}-{{ $fundTotal->fund_id }}"
                                        type="text"
                                        inputmode="numeric"
                                        autocomplete="off"
                                        value="{{ $amount > 0 ? $amount : '' }}"
                                        placeholder="0"
                                        @disabled(! $isEditable)
                                        data-contribution-input
                                        data-user-id="{{ $student->id }}"
                                        data-fund-id="{{ $fundTotal->fund_id }}"
                                        data-last-saved="{{ $amount }}"
                                        aria-label="Nominal {{ $student->name }} untuk {{ $fundTotal->fund?->name }}"
                                        class="tabular-nums w-full rounded-lg border py-1.5 pl-8 pr-2.5 text-right text-xs font-bold outline-none transition {{ $isEditable ? 'border-[#D5CEC0] bg-[#FAF5EB]/55 text-[#1E252B] placeholder-[#B0A899] focus:border-[#69A1D4] focus:bg-white focus:ring-2 focus:ring-[#69A1D4]/25' : 'cursor-not-allowed border-[#E5DEC9] bg-[#FAF5EB] text-[#4E565E]' }}"
                                    >
                                </div>
                            </td>
                        @endforeach

                        <td class="py-3 pl-3 pr-5 text-right sm:pr-6">
                            <span
                                id="contribution-table-student-total-{{ $student->id }}"
                                data-student-total="{{ $student->id }}"
                                class="tabular-nums text-xs font-extrabold {{ $studentTotal > 0 ? 'text-[#1E252B]' : 'text-[#7C7A72]' }}"
                            >
                                Rp {{ number_format($studentTotal, 0, ',', '.') }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr id="contribution-table-empty-row">
                        <td colspan="{{ 2 + $displayFundTotals->count() }}" class="py-10 text-center text-sm text-[#7C7A72]">
                            Belum ada siswa aktif terdaftar di rombel ini.
                        </td>
                    </tr>
                @endforelse

                @if ($students->isNotEmpty())
                    <tr id="contribution-table-search-empty-row" data-student-search-empty class="hidden">
                        <td colspan="{{ 2 + $displayFundTotals->count() }}" class="py-8 text-center text-xs font-medium text-[#7C7A72]">
                            Tidak ada siswa yang cocok dengan pencarian Anda.
                        </td>
                    </tr>
                @endif
            </tbody>

            @if ($students->isNotEmpty())
                <tfoot id="contribution-table-tfoot">
                    <tr id="contribution-table-footer-row" class="border-t-2 border-[#DDD5C7] bg-[#FAF3E5]">
                        <th class="sticky left-0 z-10 border-r border-[#DDD5C7] bg-[#FAF3E5] py-3.5 pl-5 pr-3 text-left text-xs font-extrabold uppercase tracking-[0.06em] text-[#1E252B] sm:pl-6">
                            Total Kelas
                        </th>
                        @foreach ($displayFundTotals as $fundTotal)
                            <td class="px-3 py-3.5 text-right">
                                <span
                                    id="contribution-table-footer-fund-total-{{ $fundTotal->fund_id }}"
                                    data-fund-footer-total="{{ $fundTotal->fund_id }}"
                                    class="tabular-nums text-xs font-extrabold text-[#1E252B]"
                                >
                                    Rp {{ number_format($fundTotal->digital_amount, 0, ',', '.') }}
                                </span>
                            </td>
                        @endforeach
                        <td class="py-3.5 pl-3 pr-5 text-right sm:pr-6">
                            <span
                                id="contribution-table-grand-total"
                                data-grand-total
                                class="tabular-nums text-sm font-extrabold text-[#E87B5A]"
                            >
                                Rp {{ number_format($grandDigitalTotal, 0, ',', '.') }}
                            </span>
                        </td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</section>
