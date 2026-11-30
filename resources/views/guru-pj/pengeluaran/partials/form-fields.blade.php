@php
    $purposeOptions = [
        'bantuan_siswa' => 'Bantuan Siswa',
        'bantuan_warga' => 'Bantuan Warga Sekitar',
        'kegiatan' => 'Kegiatan Sekolah',
        'pembangunan_masjid' => 'Pembangunan / Pemeliharaan Masjid',
        'operasional' => 'Operasional',
        'lainnya' => 'Lainnya',
    ];

    $selectedFundId = (int) old('fund_id', $expense?->fund_id ?? ($funds->first()?->id ?? 0));
    $selectedRequestId = old('donation_request_id', $selectedDonationRequestId ?? '');

    $rawItems = old('items');
    if (! is_array($rawItems)) {
        if ($expense && $expense->items->isNotEmpty()) {
            $rawItems = $expense->items->map(fn ($item) => [
                'name' => $item->name,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
            ])->all();
        } else {
            $rawItems = [['name' => '', 'quantity' => 1, 'unit_price' => '']];
        }
    }
@endphp

<div class="space-y-6">
    <div class="grid gap-5 sm:grid-cols-2">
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
                @foreach ($funds as $fund)
                    <option
                        value="{{ $fund->id }}"
                        data-balance="{{ $fundBalanceMap[$fund->id] ?? 0 }}"
                        @selected($selectedFundId === $fund->id)
                    >
                        {{ $fund->name }} (Saldo Rp {{ number_format($fundBalanceMap[$fund->id] ?? 0, 0, ',', '.') }})
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="donation_request_id" class="block text-xs font-bold text-[#1E252B]">
                Tautkan Pengajuan Bantuan Disetujui (Opsional)
            </label>
            <select
                id="donation_request_id"
                name="donation_request_id"
                class="mt-1.5 w-full rounded-xl border border-[#D5CEC0] bg-white px-3.5 py-2.5 text-xs font-semibold text-[#1E252B] outline-none focus:border-[#69A1D4]"
            >
                <option value="">-- Tidak ditautkan (Pengeluaran Umum) --</option>
                @foreach ($linkableDonationRequests as $req)
                    <option
                        value="{{ $req->id }}"
                        data-title="{{ $req->title }}"
                        data-beneficiary="{{ $req->requester_name }}"
                        data-fund-id="{{ $req->fund_id }}"
                        @selected((string) $selectedRequestId === (string) $req->id)
                    >
                        {{ $req->ticket_code }} — {{ $req->requester_name }} (Rp {{ number_format((int) $req->amount_approved, 0, ',', '.') }})
                    </option>
                @endforeach
            </select>
        </div>
    </div>

    {{-- Panel Saldo Dana Sumber Real-time --}}
    <div id="fund-balance-panel" class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[#C5D6B0] bg-[#EDF3E4] px-4 py-3 text-xs text-[#4E6330]">
        <div>
            <p class="font-extrabold">Saldo Dana Sumber Tersedia</p>
            <p id="fund-balance-hint" class="text-[11px]">Saat diajukan, total pengeluaran tidak boleh melebihi saldo ini.</p>
        </div>
        <p id="fund-balance-amount" class="tabular-nums text-base font-extrabold">
            Rp {{ number_format($fundBalanceMap[$selectedFundId] ?? 0, 0, ',', '.') }}
        </p>
    </div>

    <div class="grid gap-5 sm:grid-cols-2">
        <div class="sm:col-span-2">
            <label for="title" class="block text-xs font-bold text-[#1E252B]">
                Judul Laporan Pengeluaran <span class="text-[#A84628]">*</span>
            </label>
            <input
                id="title"
                name="title"
                type="text"
                required
                maxlength="255"
                value="{{ old('title', $expense?->title) }}"
                placeholder="Contoh: Penyaluran Bantuan Seragam & Alat Tulis Siswa"
                class="mt-1.5 w-full rounded-xl border border-[#D5CEC0] bg-white px-3.5 py-2.5 text-xs font-semibold text-[#1E252B] outline-none focus:border-[#69A1D4]"
            >
        </div>

        <div>
            <label for="purpose_type" class="block text-xs font-bold text-[#1E252B]">
                Kategori Tujuan <span class="text-[#A84628]">*</span>
            </label>
            <select
                id="purpose_type"
                name="purpose_type"
                required
                class="mt-1.5 w-full rounded-xl border border-[#D5CEC0] bg-white px-3.5 py-2.5 text-xs font-semibold text-[#1E252B] outline-none focus:border-[#69A1D4]"
            >
                @foreach ($purposeOptions as $value => $label)
                    <option value="{{ $value }}" @selected(old('purpose_type', $expense?->purpose_type ?? 'bantuan_siswa') === $value)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="expense_date" class="block text-xs font-bold text-[#1E252B]">
                Tanggal Pengeluaran <span class="text-[#A84628]">*</span>
            </label>
            <input
                id="expense_date"
                name="expense_date"
                type="date"
                required
                value="{{ old('expense_date', $expense?->expense_date?->format('Y-m-d') ?? now()->toDateString()) }}"
                class="tabular-nums mt-1.5 w-full rounded-xl border border-[#D5CEC0] bg-white px-3.5 py-2.5 text-xs font-semibold text-[#1E252B] outline-none focus:border-[#69A1D4]"
            >
        </div>

        <div>
            <label for="beneficiary_name" class="block text-xs font-bold text-[#1E252B]">
                Nama Penerima Manfaat <span class="text-[#A84628]">*</span>
            </label>
            <input
                id="beneficiary_name"
                name="beneficiary_name"
                type="text"
                required
                maxlength="255"
                value="{{ old('beneficiary_name', $expense?->beneficiary_name) }}"
                placeholder="Nama siswa, warga, atau panitia penerima"
                class="mt-1.5 w-full rounded-xl border border-[#D5CEC0] bg-white px-3.5 py-2.5 text-xs font-semibold text-[#1E252B] outline-none focus:border-[#69A1D4]"
            >
        </div>

        <div>
            <label for="proof" class="block text-xs font-bold text-[#1E252B]">
                Foto / Dokumen Bukti (JPG, PNG, PDF maks. 5 MB)
            </label>
            <input
                id="proof"
                name="proof"
                type="file"
                accept=".jpg,.jpeg,.png,.pdf"
                class="mt-1.5 block w-full rounded-xl border border-[#D5CEC0] bg-white px-3 py-2 text-xs text-[#1E252B]"
            >
            @if ($expense?->proof_path)
                <p class="mt-1 text-[11px] text-[#4E6330]">
                    Bukti tersimpan:
                    <a href="{{ asset('storage/'.$expense->proof_path) }}" target="_blank" class="font-bold underline">Lihat Bukti Saat Ini</a>
                </p>
            @else
                <p class="mt-1 text-[11px] text-[#7C7A72]">Opsional saat disimpan sebagai Draft, wajib saat diajukan ke Kepala Sekolah.</p>
            @endif
        </div>

        <div class="sm:col-span-2">
            <label for="description" class="block text-xs font-bold text-[#1E252B]">
                Keterangan Tambahan (Opsional)
            </label>
            <textarea
                id="description"
                name="description"
                rows="2"
                maxlength="2000"
                class="mt-1.5 w-full rounded-xl border border-[#D5CEC0] bg-white px-3.5 py-2.5 text-xs text-[#1E252B] outline-none focus:border-[#69A1D4]"
                placeholder="Catatan tambahan pelaksanaan atau rincian pembelian..."
            >{{ old('description', $expense?->description) }}</textarea>
        </div>
    </div>

    {{-- Tabel Rincian Barang Dinamis (Vanilla JS) --}}
    <div id="guru-pengeluaran-form-items-card" class="rounded-xl border border-[#2C343C] bg-white p-4">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#EFE8D8] pb-3">
            <div>
                <h3 id="guru-pengeluaran-form-items-heading" class="text-xs font-extrabold uppercase tracking-wider text-[#1E252B]">Rincian Barang / Komponen Biaya</h3>
                <p id="guru-pengeluaran-form-items-hint" class="text-[11px] text-[#7C7A72]">Minimal 1 baris barang. Server menghitung ulang subtotal &amp; total secara otoritatif.</p>
            </div>
            <button
                type="button"
                id="add-expense-item"
                class="cursor-pointer rounded-full border border-[#2C343C] bg-[#FAF5EB] px-3.5 py-1.5 text-[11px] font-extrabold text-[#1E252B] transition hover:bg-[#EFE8D8]"
            >
                + Tambah Baris
            </button>
        </div>

        <div class="mt-3 overflow-x-auto">
            <table id="guru-pengeluaran-form-items-table" class="w-full min-w-[620px] border-collapse text-left text-xs">
                <thead id="guru-pengeluaran-form-items-thead">
                    <tr id="guru-pengeluaran-form-items-thead-row" class="border-b border-[#DDD5C7] text-[11px] font-semibold uppercase tracking-wider text-[#7C7A72]">
                        <th class="py-2 pr-2">Nama Barang / Keperluan</th>
                        <th class="w-24 px-2 py-2">Jumlah</th>
                        <th class="w-40 px-2 py-2">Harga Satuan (Rp)</th>
                        <th class="w-36 px-2 py-2 text-right">Subtotal</th>
                        <th class="w-16 py-2 pl-2 text-right">Hapus</th>
                    </tr>
                </thead>
                <tbody id="expense-items-body" class="divide-y divide-[#EFE8D8]">
                    @foreach ($rawItems as $index => $item)
                        <tr id="guru-pengeluaran-form-item-row-{{ $loop->index }}" class="expense-item-row">
                            <td class="py-2 pr-2">
                                <input
                                    id="guru-pengeluaran-form-item-name-{{ $loop->index }}"
                                    type="text"
                                    name="items[{{ $index }}][name]"
                                    value="{{ $item['name'] ?? '' }}"
                                    required
                                    placeholder="Nama barang..."
                                    class="w-full rounded-lg border border-[#D5CEC0] px-2.5 py-1.5 text-xs font-semibold text-[#1E252B]"
                                >
                            </td>
                            <td class="px-2 py-2">
                                <input
                                    id="guru-pengeluaran-form-item-qty-{{ $loop->index }}"
                                    type="number"
                                    name="items[{{ $index }}][quantity]"
                                    value="{{ $item['quantity'] ?? 1 }}"
                                    min="1"
                                    required
                                    class="item-qty tabular-nums w-full rounded-lg border border-[#D5CEC0] px-2.5 py-1.5 text-xs font-semibold text-[#1E252B]"
                                >
                            </td>
                            <td class="px-2 py-2">
                                <input
                                    id="guru-pengeluaran-form-item-price-{{ $loop->index }}"
                                    type="number"
                                    name="items[{{ $index }}][unit_price]"
                                    value="{{ $item['unit_price'] ?? '' }}"
                                    min="1"
                                    required
                                    placeholder="0"
                                    class="item-price tabular-nums w-full rounded-lg border border-[#D5CEC0] px-2.5 py-1.5 text-xs font-semibold text-[#1E252B]"
                                >
                            </td>
                            <td id="guru-pengeluaran-form-item-subtotal-{{ $loop->index }}" class="item-subtotal tabular-nums whitespace-nowrap px-2 py-2 text-right font-bold text-[#1E252B]">
                                Rp 0
                            </td>
                            <td class="py-2 pl-2 text-right">
                                <button id="guru-pengeluaran-form-btn-remove-item-{{ $loop->index }}" type="button" class="remove-item-row cursor-pointer rounded-lg border border-[#F2C2B0] bg-[#FCEAE3] px-2.5 py-1 text-[11px] font-bold text-[#A84628] hover:bg-[#F8D8CC]">
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-3 flex items-center justify-between border-t border-[#DDD5C7] pt-3">
            <span class="text-xs font-bold uppercase tracking-wider text-[#7C7A72]">Total Pengeluaran</span>
            <span id="expense-total-display" class="tabular-nums text-lg font-extrabold text-[#1E252B]">Rp 0</span>
        </div>
    </div>

    <div class="flex items-center gap-2.5">
        <input id="guru-pengeluaran-form-is-public-hidden" type="hidden" name="is_public" value="0">
        <input
            id="is_public"
            name="is_public"
            type="checkbox"
            value="1"
            @checked((bool) old('is_public', $expense?->is_public ?? true))
            class="h-4 w-4 rounded border-[#D5CEC0] text-[#6E824C]"
        >
        <label for="is_public" class="text-xs font-semibold text-[#1E252B]">
            Tampilkan laporan ini pada halaman Transparansi Publik setelah disetujui
        </label>
    </div>

    <div class="flex flex-wrap items-center justify-end gap-3 border-t border-[#EFE8D8] pt-4">
        <button
            id="guru-pengeluaran-form-btn-draft"
            type="submit"
            name="action"
            value="draft"
            class="cursor-pointer rounded-full border border-[#2C343C] bg-white px-5 py-2.5 text-xs font-extrabold text-[#1E252B] transition hover:bg-[#FAF5EB]"
        >
            Simpan sebagai Draft
        </button>
        <button
            id="guru-pengeluaran-form-btn-submit"
            type="submit"
            name="action"
            value="submit"
            class="cursor-pointer rounded-full bg-[#E87B5A] px-6 py-2.5 text-xs font-extrabold text-white transition hover:bg-[#D66A4A]"
        >
            Ajukan Persetujuan Kepala Sekolah
        </button>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const body = document.getElementById('expense-items-body');
        const addBtn = document.getElementById('add-expense-item');
        const totalEl = document.getElementById('expense-total-display');
        const fundSelect = document.getElementById('fund_id');
        const balancePanel = document.getElementById('fund-balance-panel');
        const balanceAmountEl = document.getElementById('fund-balance-amount');
        const balanceHintEl = document.getElementById('fund-balance-hint');
        const reqSelect = document.getElementById('donation_request_id');
        const titleInput = document.getElementById('title');
        const beneficiaryInput = document.getElementById('beneficiary_name');

        if (!body || !addBtn || !totalEl || !fundSelect) {
            return;
        }

        const formatter = new Intl.NumberFormat('id-ID');

        const reindexRows = () => {
            body.querySelectorAll('.expense-item-row').forEach((row, index) => {
                row.querySelector('input[name*="[name]"]').name = `items[${index}][name]`;
                row.querySelector('input[name*="[quantity]"]').name = `items[${index}][quantity]`;
                row.querySelector('input[name*="[unit_price]"]').name = `items[${index}][unit_price]`;
            });
        };

        const recalculate = () => {
            let grandTotal = 0;

            body.querySelectorAll('.expense-item-row').forEach((row) => {
                const qty = Math.max(0, Number(row.querySelector('.item-qty')?.value || 0));
                const price = Math.max(0, Number(row.querySelector('.item-price')?.value || 0));
                const subtotal = qty * price;
                grandTotal += subtotal;
                const subEl = row.querySelector('.item-subtotal');
                if (subEl) {
                    subEl.textContent = `Rp ${formatter.format(subtotal)}`;
                }
            });

            totalEl.textContent = `Rp ${formatter.format(grandTotal)}`;

            const selectedOpt = fundSelect.options[fundSelect.selectedIndex];
            const balance = Number(selectedOpt?.dataset.balance ?? 0);

            if (balanceAmountEl && balancePanel && balanceHintEl) {
                balanceAmountEl.textContent = `Rp ${formatter.format(balance)}`;
                const isInsufficient = grandTotal > balance;
                balancePanel.classList.toggle('border-[#C5D6B0]', !isInsufficient);
                balancePanel.classList.toggle('bg-[#EDF3E4]', !isInsufficient);
                balancePanel.classList.toggle('text-[#4E6330]', !isInsufficient);
                balancePanel.classList.toggle('border-[#F2C2B0]', isInsufficient);
                balancePanel.classList.toggle('bg-[#FCEAE3]', isInsufficient);
                balancePanel.classList.toggle('text-[#A84628]', isInsufficient);
                balanceHintEl.textContent = isInsufficient
                    ? 'Peringatan: Total melebihi saldo dana. Masih bisa disimpan sebagai Draft, tetapi tidak dapat diajukan.'
                    : 'Saat diajukan, total pengeluaran tidak boleh melebihi saldo ini.';
            }
        };

        addBtn.addEventListener('click', () => {
            const index = body.querySelectorAll('.expense-item-row').length;
            const tr = document.createElement('tr');
            tr.className = 'expense-item-row';
            tr.innerHTML = `
                <td class="py-2 pr-2">
                    <input type="text" name="items[${index}][name]" required placeholder="Nama barang..." class="w-full rounded-lg border border-[#D5CEC0] px-2.5 py-1.5 text-xs font-semibold text-[#1E252B]">
                </td>
                <td class="px-2 py-2">
                    <input type="number" name="items[${index}][quantity]" value="1" min="1" required class="item-qty tabular-nums w-full rounded-lg border border-[#D5CEC0] px-2.5 py-1.5 text-xs font-semibold text-[#1E252B]">
                </td>
                <td class="px-2 py-2">
                    <input type="number" name="items[${index}][unit_price]" value="" min="1" required placeholder="0" class="item-price tabular-nums w-full rounded-lg border border-[#D5CEC0] px-2.5 py-1.5 text-xs font-semibold text-[#1E252B]">
                </td>
                <td class="item-subtotal tabular-nums whitespace-nowrap px-2 py-2 text-right font-bold text-[#1E252B]">Rp 0</td>
                <td class="py-2 pl-2 text-right">
                    <button type="button" class="remove-item-row cursor-pointer rounded-lg border border-[#F2C2B0] bg-[#FCEAE3] px-2.5 py-1 text-[11px] font-bold text-[#A84628] hover:bg-[#F8D8CC]">Hapus</button>
                </td>
            `;
            body.appendChild(tr);
            recalculate();
        });

        body.addEventListener('input', (event) => {
            if (event.target.classList.contains('item-qty') || event.target.classList.contains('item-price')) {
                recalculate();
            }
        });

        body.addEventListener('click', (event) => {
            const btn = event.target.closest('.remove-item-row');
            if (!btn) {
                return;
            }
            if (body.querySelectorAll('.expense-item-row').length <= 1) {
                return;
            }
            btn.closest('.expense-item-row')?.remove();
            reindexRows();
            recalculate();
        });

        fundSelect.addEventListener('change', recalculate);

        if (reqSelect) {
            reqSelect.addEventListener('change', () => {
                const opt = reqSelect.options[reqSelect.selectedIndex];
                if (!opt || !opt.value) {
                    return;
                }
                if (titleInput && !titleInput.value.trim()) {
                    titleInput.value = `Penyaluran: ${opt.dataset.title || ''}`;
                }
                if (beneficiaryInput && !beneficiaryInput.value.trim()) {
                    beneficiaryInput.value = opt.dataset.beneficiary || '';
                }
                if (opt.dataset.fundId) {
                    fundSelect.value = opt.dataset.fundId;
                }
                recalculate();
            });
        }

        recalculate();
    });
</script>
