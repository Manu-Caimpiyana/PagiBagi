@php
    $undoMeta = session("secretary_bulk_undo.{$submission->id}");
@endphp

<section
    id="quick-bulk-section"
    class="space-y-4"
    data-quick-bulk-root
    data-paste-preview-url="{{ route('sekretaris.setoran.paste-preview', $submission) }}"
>
    {{-- Toolbar Isi Cepat & Undo --}}
    <div id="quick-bulk-toolbar" class="pb-dashboard-card flex flex-col justify-between gap-3 px-6 py-4 sm:flex-row sm:items-center">
        <div>
            <p id="quick-bulk-toolbar-title" class="text-xs font-extrabold text-[#1E252B]">Alat Bantu Input Cepat</p>
            <p id="quick-bulk-toolbar-subtitle" class="text-[11px] text-[#7C7A72]">
                Gunakan Quick Fill, Bulk Fill siswa terpilih, atau tempel 2 kolom dari Excel / Google Sheets.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            @if (is_array($undoMeta) && ! empty($undoMeta['previous_amounts']))
                <form id="quick-bulk-form-undo" method="POST" action="{{ route('sekretaris.setoran.undo-bulk', $submission) }}" class="inline-flex items-center gap-2">
                    @csrf
                    <span id="quick-bulk-undo-label" class="hidden rounded-full border border-[#D6CFC0] bg-[#FAF5EB] px-3 py-1 text-[11px] font-semibold text-[#5C584F] md:inline-flex">
                        Terakhir: {{ $undoMeta['label'] ?? 'Isi Cepat' }}
                    </span>
                    <button
                        id="quick-bulk-btn-undo"
                        type="submit"
                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-full border border-[#F2C2B0] bg-[#FCEAE3] px-4 py-2 text-xs font-bold text-[#A84628] transition hover:bg-[#F8D8CB]"
                    >
                        <span aria-hidden="true">&#8634;</span>
                        <span>Urungkan (Undo) Isi Cepat Terakhir</span>
                    </button>
                </form>
            @endif

            <button
                id="quick-bulk-btn-open"
                type="button"
                data-quick-bulk-open
                class="inline-flex cursor-pointer items-center gap-2 rounded-full bg-[#232F3A] px-5 py-2 text-xs font-bold text-white shadow-xs transition hover:bg-[#161F27]"
            >
                <span>&#9889; Isi Cepat / Tempel Excel</span>
            </button>
        </div>
    </div>

    {{-- Modal / Panel Tactile Notebook Quick Fill & Bulk Fill --}}
    <div
        id="quick-bulk-modal"
        data-quick-bulk-modal
        class="fixed inset-0 z-50 hidden items-center justify-center overflow-y-auto bg-[#1E252B]/45 p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="quick-bulk-title"
    >
        <div id="quick-bulk-modal-card" class="pb-notebook-card my-6 w-full max-w-2xl overflow-hidden">
            {{-- Modal Header --}}
            <div class="flex items-center justify-between border-b border-[#EFE8D8] bg-[#FAF3E5] px-6 py-4">
                <div>
                    <p id="quick-bulk-eyebrow" class="text-[11px] font-bold uppercase tracking-[0.08em] text-[#E87B5A]">
                        AKSELERASI INPUT SETORAN
                    </p>
                    <h2 id="quick-bulk-title" class="text-base font-extrabold text-[#1E252B]">
                        Isi Cepat &amp; Tempel Spreadsheet
                    </h2>
                </div>
                <button
                    id="quick-bulk-btn-close"
                    type="button"
                    data-quick-bulk-close
                    aria-label="Tutup panel Isi Cepat"
                    class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-full border border-[#DDD5C7] bg-white text-sm font-bold text-[#4E565E] transition hover:bg-[#FAF5EB] hover:text-[#1E252B]"
                >
                    &times;
                </button>
            </div>

            {{-- Tab Navigation --}}
            <div id="quick-bulk-tabs" class="flex border-b border-[#DDD5C7] bg-white px-6 text-xs font-bold">
                <button
                    id="quick-bulk-tab-quick"
                    type="button"
                    data-qb-tab="quick"
                    class="cursor-pointer border-b-2 border-[#1E252B] px-3 py-3 text-[#1E252B]"
                >
                    Quick Fill Satu Kelas
                </button>
                <button
                    id="quick-bulk-tab-bulk"
                    type="button"
                    data-qb-tab="bulk"
                    class="cursor-pointer border-b-2 border-transparent px-3 py-3 text-[#7C7A72] transition hover:text-[#1E252B]"
                >
                    Bulk Fill (Pilih Siswa)
                </button>
                <button
                    id="quick-bulk-tab-paste"
                    type="button"
                    data-qb-tab="paste"
                    class="cursor-pointer border-b-2 border-transparent px-3 py-3 text-[#7C7A72] transition hover:text-[#1E252B]"
                >
                    Tempel Spreadsheet
                </button>
            </div>

            {{-- TAB 1: Quick Fill Satu Kelas --}}
            <div id="quick-bulk-panel-quick" data-qb-panel="quick" class="p-6">
                <form id="quick-bulk-form-quick" method="POST" action="{{ route('sekretaris.setoran.quick-fill', $submission) }}" class="space-y-4">
                    @csrf
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="qf-fund" class="block text-xs font-bold text-[#1E252B]">Pilih Dana Aktif</label>
                            <select
                                id="qf-fund"
                                name="fund_id"
                                data-qf-fund
                                class="mt-1.5 w-full rounded-xl border border-[#D5CEC0] bg-[#FAF5EB]/60 px-3.5 py-2 text-xs font-semibold text-[#1E252B] outline-none focus:border-[#69A1D4] focus:bg-white"
                            >
                                @foreach ($displayFundTotals as $fundTotal)
                                    <option value="{{ $fundTotal->fund_id }}">{{ $fundTotal->fund?->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="qf-amount" class="block text-xs font-bold text-[#1E252B]">Nominal Standar (Rp)</label>
                            <input
                                id="qf-amount"
                                type="text"
                                inputmode="numeric"
                                name="amount"
                                data-qf-amount
                                value="2000"
                                required
                                placeholder="Contoh: 2000"
                                class="tabular-nums mt-1.5 w-full rounded-xl border border-[#D5CEC0] bg-[#FAF5EB]/60 px-3.5 py-2 text-xs font-bold text-[#1E252B] outline-none focus:border-[#69A1D4] focus:bg-white"
                            >
                        </div>
                    </div>

                    <label class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-[#EFE8D8] bg-[#FAF5EB]/60 px-3.5 py-2.5 text-xs font-semibold text-[#1E252B]">
                        <input id="qf-overwrite" type="checkbox" name="overwrite" value="1" data-qf-overwrite class="h-4 w-4 rounded border-[#CFC6B4] text-[#E87B5A]">
                        <span>Timpa siswa yang sudah terisi (&gt; Rp 0)</span>
                    </label>

                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-xs font-bold text-[#1E252B]">Kecualikan Siswa (Tidak Berinfak)</p>
                            <input
                                id="qf-exclude-search"
                                type="text"
                                data-qf-exclude-search
                                placeholder="Filter nama/NIS..."
                                class="w-40 rounded-full border border-[#DDD5C7] bg-white px-3 py-1 text-[11px] text-[#1E252B] outline-none focus:border-[#69A1D4]"
                            >
                        </div>
                        <div id="qf-exclude-list" class="mt-2 max-h-40 space-y-1 overflow-y-auto rounded-xl border border-[#DDD5C7] bg-[#FAF5EB]/40 p-2.5">
                            @foreach ($students as $student)
                                <label
                                    id="qf-exclude-item-{{ $student->id }}"
                                    data-qf-exclude-item
                                    data-name="{{ mb_strtolower($student->name) }}"
                                    data-nis="{{ mb_strtolower($student->nis ?? '') }}"
                                    class="flex cursor-pointer items-center justify-between rounded-lg px-2 py-1 text-xs hover:bg-white"
                                >
                                    <span class="flex items-center gap-2">
                                        <input
                                            id="qf-exclude-checkbox-{{ $student->id }}"
                                            type="checkbox"
                                            name="excluded_user_ids[]"
                                            value="{{ $student->id }}"
                                            data-qf-exclude-checkbox
                                            class="h-3.5 w-3.5 rounded border-[#CFC6B4] text-[#E87B5A]"
                                        >
                                        <span class="font-semibold text-[#1E252B]">{{ $student->name }}</span>
                                    </span>
                                    <span class="tabular-nums font-mono text-[11px] text-[#7C7A72]">{{ $student->nis ?? '-' }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    {{-- Kartu Pratinjau Dinamis Quick Fill --}}
                    <div id="qf-preview-box" data-qf-preview class="rounded-xl border border-[#B9D4F1] bg-[#E7F1FC]/65 px-4 py-3 text-xs text-[#346392]">
                        <p class="font-extrabold">Pratinjau Dampak Perubahan</p>
                        <div class="tabular-nums mt-1.5 grid grid-cols-3 gap-2">
                            <div>
                                <span class="block text-[10px] uppercase">Siswa Terdampak</span>
                                <strong id="qf-preview-affected" data-qf-preview-affected class="text-sm font-extrabold text-[#1E252B]">0 siswa</strong>
                            </div>
                            <div>
                                <span class="block text-[10px] uppercase">Total Dana Saat Ini</span>
                                <strong id="qf-preview-current" data-qf-preview-current class="text-sm font-extrabold text-[#1E252B]">Rp 0</strong>
                            </div>
                            <div>
                                <span class="block text-[10px] uppercase">Total Dana Baru</span>
                                <strong id="qf-preview-new" data-qf-preview-new class="text-sm font-extrabold text-[#4E6330]">Rp 0</strong>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2.5 border-t border-[#EFE8D8] pt-4">
                        <button id="qf-btn-cancel" type="button" data-quick-bulk-close class="cursor-pointer rounded-full border border-[#DDD5C7] bg-white px-4 py-2 text-xs font-bold text-[#4E565E] hover:bg-[#FAF5EB]">
                            Batal
                        </button>
                        <button id="qf-btn-submit" type="submit" class="cursor-pointer rounded-full bg-[#E87B5A] px-5 py-2 text-xs font-bold text-white shadow-xs transition hover:bg-[#D66A4A]">
                            Terapkan Quick Fill
                        </button>
                    </div>
                </form>
            </div>

            {{-- TAB 2: Bulk Fill (Pilih Siswa) --}}
            <div id="quick-bulk-panel-bulk" data-qb-panel="bulk" class="hidden p-6">
                <form id="quick-bulk-form-bulk" method="POST" action="{{ route('sekretaris.setoran.bulk-fill', $submission) }}" class="space-y-4">
                    @csrf
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-[#EFE8D8] bg-[#FAF5EB]/70 px-4 py-3 text-xs">
                        <span>
                            Siswa terpilih di tabel: <strong id="bf-selected-count" data-bf-selected-count class="tabular-nums text-[#1E252B]">0</strong> siswa
                        </span>
                        <div class="flex gap-2">
                            <button id="bf-btn-select-all" type="button" data-bf-select-all class="cursor-pointer rounded-full border border-[#DDD5C7] bg-white px-3 py-1 text-[11px] font-bold text-[#1E252B] hover:bg-[#FAF5EB]">
                                Pilih Semua
                            </button>
                            <button id="bf-btn-clear-all" type="button" data-bf-clear-all class="cursor-pointer rounded-full border border-[#DDD5C7] bg-white px-3 py-1 text-[11px] font-bold text-[#7C7A72] hover:bg-[#FAF5EB]">
                                Kosongkan
                            </button>
                        </div>
                    </div>

                    <div id="bf-user-inputs" data-bf-user-inputs></div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="bf-fund" class="block text-xs font-bold text-[#1E252B]">Pilih Dana Aktif</label>
                            <select
                                id="bf-fund"
                                name="fund_id"
                                data-bf-fund
                                class="mt-1.5 w-full rounded-xl border border-[#D5CEC0] bg-[#FAF5EB]/60 px-3.5 py-2 text-xs font-semibold text-[#1E252B] outline-none focus:border-[#69A1D4] focus:bg-white"
                            >
                                @foreach ($displayFundTotals as $fundTotal)
                                    <option value="{{ $fundTotal->fund_id }}">{{ $fundTotal->fund?->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="bf-amount" class="block text-xs font-bold text-[#1E252B]">Nominal (Rp)</label>
                            <input
                                id="bf-amount"
                                type="text"
                                inputmode="numeric"
                                name="amount"
                                data-bf-amount
                                value="5000"
                                required
                                placeholder="Contoh: 5000"
                                class="tabular-nums mt-1.5 w-full rounded-xl border border-[#D5CEC0] bg-[#FAF5EB]/60 px-3.5 py-2 text-xs font-bold text-[#1E252B] outline-none focus:border-[#69A1D4] focus:bg-white"
                            >
                        </div>
                    </div>

                    <label class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-[#EFE8D8] bg-[#FAF5EB]/60 px-3.5 py-2.5 text-xs font-semibold text-[#1E252B]">
                        <input id="bf-overwrite" type="checkbox" name="overwrite" value="1" data-bf-overwrite class="h-4 w-4 rounded border-[#CFC6B4] text-[#E87B5A]">
                        <span>Timpa siswa yang sudah terisi (&gt; Rp 0)</span>
                    </label>

                    {{-- Kartu Pratinjau Dinamis Bulk Fill --}}
                    <div id="bf-preview-box" class="rounded-xl border border-[#B9D4F1] bg-[#E7F1FC]/65 px-4 py-3 text-xs text-[#346392]">
                        <p class="font-extrabold">Pratinjau Dampak Perubahan</p>
                        <div class="tabular-nums mt-1.5 grid grid-cols-3 gap-2">
                            <div>
                                <span class="block text-[10px] uppercase">Siswa Terdampak</span>
                                <strong id="bf-preview-affected" data-bf-preview-affected class="text-sm font-extrabold text-[#1E252B]">0 siswa</strong>
                            </div>
                            <div>
                                <span class="block text-[10px] uppercase">Total Dana Saat Ini</span>
                                <strong id="bf-preview-current" data-bf-preview-current class="text-sm font-extrabold text-[#1E252B]">Rp 0</strong>
                            </div>
                            <div>
                                <span class="block text-[10px] uppercase">Total Dana Baru</span>
                                <strong id="bf-preview-new" data-bf-preview-new class="text-sm font-extrabold text-[#4E6330]">Rp 0</strong>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2.5 border-t border-[#EFE8D8] pt-4">
                        <button id="bf-btn-cancel" type="button" data-quick-bulk-close class="cursor-pointer rounded-full border border-[#DDD5C7] bg-white px-4 py-2 text-xs font-bold text-[#4E565E] hover:bg-[#FAF5EB]">
                            Batal
                        </button>
                        <button
                            id="bf-btn-submit"
                            type="submit"
                            data-bf-submit
                            disabled
                            class="cursor-pointer rounded-full bg-[#E87B5A] px-5 py-2 text-xs font-bold text-white shadow-xs transition hover:bg-[#D66A4A] disabled:cursor-not-allowed disabled:opacity-45"
                        >
                            Terapkan ke Siswa Terpilih
                        </button>
                    </div>
                </form>
            </div>

            {{-- TAB 3: Tempel Spreadsheet --}}
            <div id="quick-bulk-panel-paste" data-qb-panel="paste" class="hidden space-y-4 p-6">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="paste-fund" class="block text-xs font-bold text-[#1E252B]">Pilih Dana Aktif</label>
                        <select
                            id="paste-fund"
                            data-paste-fund
                            class="mt-1.5 w-full rounded-xl border border-[#D5CEC0] bg-[#FAF5EB]/60 px-3.5 py-2 text-xs font-semibold text-[#1E252B] outline-none focus:border-[#69A1D4] focus:bg-white"
                        >
                            @foreach ($displayFundTotals as $fundTotal)
                                <option value="{{ $fundTotal->fund_id }}">{{ $fundTotal->fund?->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex items-end">
                        <label class="flex w-full cursor-pointer items-center gap-2.5 rounded-xl border border-[#EFE8D8] bg-[#FAF5EB]/60 px-3.5 py-2 text-xs font-semibold text-[#1E252B]">
                            <input id="paste-overwrite" type="checkbox" data-paste-overwrite class="h-4 w-4 rounded border-[#CFC6B4] text-[#E87B5A]">
                            <span>Timpa siswa yang sudah terisi</span>
                        </label>
                    </div>
                </div>

                <div>
                    <label for="paste-raw" class="block text-xs font-bold text-[#1E252B]">
                        Tempel 2 Kolom dari Excel / Google Sheets (NIS atau Nama + Nominal)
                    </label>
                    <textarea
                        id="paste-raw"
                        rows="5"
                        data-paste-raw
                        placeholder="Contoh (pisahkan dengan Tab, koma, atau titik koma):&#10;12400001&#9;5000&#10;Budi Santoso&#9;Rp 2.000"
                        class="mt-1.5 w-full rounded-xl border border-[#D5CEC0] bg-[#FAF5EB]/60 p-3 font-mono text-xs text-[#1E252B] outline-none focus:border-[#69A1D4] focus:bg-white"
                    ></textarea>
                </div>

                <div class="flex items-center justify-between">
                    <span class="text-[11px] text-[#7C7A72]">Kebijakan all-or-nothing: 1 baris gagal akan menolak seluruh tempelan.</span>
                    <button
                        id="paste-btn-preview"
                        type="button"
                        data-paste-preview-btn
                        class="cursor-pointer rounded-full bg-[#232F3A] px-4 py-2 text-xs font-bold text-white transition hover:bg-[#161F27]"
                    >
                        Periksa &amp; Pratinjau
                    </button>
                </div>

                {{-- Daftar Error Tempelan (Soft Coral) --}}
                <div id="paste-errors-box" data-paste-errors class="hidden rounded-xl border border-[#F2C2B0] bg-[#FCEAE3] px-4 py-3 text-xs text-[#A84628]" role="alert">
                    <p class="font-extrabold">Tempelan ditolak — perbaiki baris berikut:</p>
                    <ul id="paste-error-list" data-paste-error-list class="mt-1.5 list-disc space-y-1 pl-4"></ul>
                </div>

                {{-- Pratinjau Valid Tempelan --}}
                <div id="paste-preview-box" data-paste-preview-box class="hidden space-y-3 rounded-xl border border-[#C5D6B0] bg-[#EDF3E4]/70 px-4 py-3 text-xs text-[#4E6330]">
                    <p class="font-extrabold">Pratinjau Tempelan Valid</p>
                    <div class="tabular-nums grid grid-cols-3 gap-2">
                        <div>
                            <span class="block text-[10px] uppercase">Siswa Terdampak</span>
                            <strong id="paste-preview-affected" data-paste-preview-affected class="text-sm font-extrabold text-[#1E252B]">0 siswa</strong>
                        </div>
                        <div>
                            <span class="block text-[10px] uppercase">Total Dana Saat Ini</span>
                            <strong id="paste-preview-current" data-paste-preview-current class="text-sm font-extrabold text-[#1E252B]">Rp 0</strong>
                        </div>
                        <div>
                            <span class="block text-[10px] uppercase">Total Dana Baru</span>
                            <strong id="paste-preview-new" data-paste-preview-new class="text-sm font-extrabold text-[#4E6330]">Rp 0</strong>
                        </div>
                    </div>
                </div>

                <form id="paste-apply-form" method="POST" action="{{ route('sekretaris.setoran.bulk-fill', $submission) }}" data-paste-apply-form class="flex items-center justify-end gap-2.5 border-t border-[#EFE8D8] pt-4">
                    @csrf
                    <div id="paste-hidden-inputs" data-paste-hidden-inputs></div>
                    <button id="paste-btn-cancel" type="button" data-quick-bulk-close class="cursor-pointer rounded-full border border-[#DDD5C7] bg-white px-4 py-2 text-xs font-bold text-[#4E565E] hover:bg-[#FAF5EB]">
                        Batal
                    </button>
                    <button
                        id="paste-btn-apply"
                        type="submit"
                        data-paste-apply-btn
                        disabled
                        class="cursor-pointer rounded-full bg-[#E87B5A] px-5 py-2 text-xs font-bold text-white shadow-xs transition hover:bg-[#D66A4A] disabled:cursor-not-allowed disabled:opacity-45"
                    >
                        Terapkan ke Lembar Setoran
                    </button>
                </form>
            </div>
        </div>
    </div>
</section>
