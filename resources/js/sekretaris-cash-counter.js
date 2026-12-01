const DEBOUNCE_MS = 600;
const MAX_COUNT = 100000;

function formatRupiah(amount) {
    return 'Rp ' + Number(amount || 0).toLocaleString('id-ID');
}

function formatSignedRupiah(diff) {
    if (diff > 0) {
        return `+${formatRupiah(diff)}`;
    }
    if (diff < 0) {
        return `-${formatRupiah(Math.abs(diff))}`;
    }
    return 'Rp 0';
}

function initSmartCashCounter() {
    const root = document.querySelector('[data-cash-counter]');
    if (!root) {
        return;
    }

    const isEditable = root.dataset.editable === 'true';
    const updateUrl = root.dataset.updateUrl;
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const saveBadge = root.querySelector('[data-cash-save-badge]');
    const saveDot = root.querySelector('[data-cash-save-dot]');
    const saveText = root.querySelector('[data-cash-save-text]');
    const errorBox = root.querySelector('[data-cash-error]');

    let saveTimer = null;
    let isSaving = false;
    let needsFollowUpSave = false;

    function setSaveStatus(state) {
        if (!saveBadge || !saveDot || !saveText) {
            return;
        }
        const styles = {
            idle: {
                badge: 'border-[#D6CFC0] bg-[#EFE8D8] text-[#5C584F]',
                dot: 'bg-[#7C7A72]',
                text: 'Siap menghitung',
            },
            saving: {
                badge: 'border-[#B9D4F1] bg-[#E7F1FC] text-[#346392]',
                dot: 'bg-[#69A1D4] animate-pulse',
                text: 'Menyimpan hitungan...',
            },
            saved: {
                badge: 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330]',
                dot: 'bg-[#8FA36B]',
                text: 'Hitungan fisik tersimpan',
            },
            error: {
                badge: 'border-[#F2C2B0] bg-[#FCEAE3] text-[#A84628]',
                dot: 'bg-[#E87B5A]',
                text: 'Gagal menyimpan hitungan',
            },
        };
        const chosen = styles[state] || styles.idle;
        saveBadge.className = `inline-flex items-center gap-1.5 self-start rounded-full border px-3 py-1 text-xs font-bold transition sm:self-auto ${chosen.badge}`;
        saveDot.className = `h-1.5 w-1.5 rounded-full ${chosen.dot}`;
        saveText.textContent = chosen.text;
    }

    function showError(message) {
        if (!errorBox) return;
        errorBox.textContent = message;
        errorBox.classList.remove('hidden');
    }

    function hideError() {
        if (!errorBox) return;
        errorBox.textContent = '';
        errorBox.classList.add('hidden');
    }

    function renderComparison() {
        const inputs = Array.from(root.querySelectorAll('[data-cash-input]'));
        let physicalAmount = 0;

        inputs.forEach((input) => {
            const denom = Number.parseInt(input.dataset.denomination, 10);
            const raw = String(input.value ?? '').trim();
            const count = /^\d+$/.test(raw) ? Math.min(MAX_COUNT, Number.parseInt(raw, 10)) : 0;
            const subtotal = denom * count;
            physicalAmount += subtotal;

            const subEl = root.querySelector(`[data-cash-subtotal="${denom}"]`);
            if (subEl) {
                subEl.textContent = formatRupiah(subtotal);
                subEl.className = `tabular-nums text-xs font-extrabold ${subtotal > 0 ? 'text-[#1E252B]' : 'text-[#7C7A72]'}`;
            }
        });

        root.dataset.physicalAmount = String(physicalAmount);
        const digitalAmount = Number.parseInt(root.dataset.digitalAmount || '0', 10) || 0;
        const discrepancy = physicalAmount - digitalAmount;

        const digitalEl = root.querySelector('[data-cash-digital]');
        const physicalEl = root.querySelector('[data-cash-physical]');
        const discrepancyEl = root.querySelector('[data-cash-discrepancy]');
        const bannerEl = root.querySelector('[data-cash-banner]');

        if (digitalEl) digitalEl.textContent = formatRupiah(digitalAmount);
        if (physicalEl) physicalEl.textContent = formatRupiah(physicalAmount);
        if (discrepancyEl) {
            discrepancyEl.textContent = formatSignedRupiah(discrepancy);
            discrepancyEl.className = `tabular-nums mt-1 text-lg font-extrabold ${discrepancy === 0 ? 'text-[#4E6330]' : 'text-[#A84628]'}`;
        }

        if (bannerEl) {
            if (discrepancy === 0) {
                bannerEl.className = 'rounded-xl border border-[#C5D6B0] bg-[#EDF3E4] px-4 py-3 text-xs font-bold text-[#4E6330]';
                bannerEl.textContent = 'Cocok — Total uang fisik sesuai catatan digital gabungan rombel.';
            } else if (discrepancy > 0) {
                bannerEl.className = 'rounded-xl border border-[#F2C2B0] bg-[#FCEAE3] px-4 py-3 text-xs font-bold text-[#A84628]';
                bannerEl.textContent = `Selisih Lebih +${formatRupiah(discrepancy)} — Uang fisik lebih besar dari catatan digital.`;
            } else {
                bannerEl.className = 'rounded-xl border border-[#F2C2B0] bg-[#FCEAE3] px-4 py-3 text-xs font-bold text-[#A84628]';
                bannerEl.textContent = `Selisih Kurang -${formatRupiah(Math.abs(discrepancy))} — Uang fisik kurang dari catatan digital.`;
            }
        }

        // Sinkronkan kartu ke-3 (Total Setoran Rombel) di bagian atas halaman
        const totalCard = document.querySelector('[data-total-summary-card]');
        const totalCardDigital = document.querySelector('[data-total-card-digital]');
        const totalCardPhysical = document.querySelector('[data-total-card-physical]');
        const totalCardDiscrepancy = document.querySelector('[data-total-card-discrepancy]');

        if (totalCard) {
            totalCard.dataset.digitalAmount = String(digitalAmount);
            totalCard.dataset.physicalAmount = String(physicalAmount);
        }
        if (totalCardDigital) {
            totalCardDigital.textContent = formatRupiah(digitalAmount);
        }
        if (totalCardPhysical) {
            totalCardPhysical.textContent = `Fisik: ${formatRupiah(physicalAmount)}`;
        }
        if (totalCardDiscrepancy) {
            totalCardDiscrepancy.textContent = `Selisih: ${formatSignedRupiah(discrepancy)}`;
            totalCardDiscrepancy.className = `font-bold ${discrepancy === 0 ? 'text-[#4E6330]' : 'text-[#A84628]'}`;
        }

        syncSubmitPanelReadiness(digitalAmount, physicalAmount);
    }

    function syncSubmitPanelReadiness(digitalAmount, physicalAmount) {
        const submitPanel = document.querySelector('[data-submit-panel]');
        if (!submitPanel) {
            return;
        }

        const hasBreakdown = root.dataset.hasBreakdown === 'true' || physicalAmount > 0;
        const matched = digitalAmount === physicalAmount && (digitalAmount === 0 || hasBreakdown);

        const totalDigitalCell = submitPanel.querySelector('[data-submit-total-digital]');
        const totalPhysicalCell = submitPanel.querySelector('[data-submit-total-physical]');
        const totalBadge = submitPanel.querySelector('[data-submit-total-badge]');

        if (totalDigitalCell) totalDigitalCell.textContent = formatRupiah(digitalAmount);
        if (totalPhysicalCell) totalPhysicalCell.textContent = formatRupiah(physicalAmount);
        if (totalBadge) {
            totalBadge.textContent = matched ? 'Cocok' : 'Selisih';
            totalBadge.className = `inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-bold ${
                matched
                    ? 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330]'
                    : 'border-[#F2C2B0] bg-[#FCEAE3] text-[#A84628]'
            }`;
        }

        const canSubmit = digitalAmount > 0 && matched;
        const submitBtn = submitPanel.querySelector('[data-submit-btn]');
        const submitWarning = submitPanel.querySelector('[data-submit-warning]');

        if (submitBtn) {
            submitBtn.disabled = !canSubmit;
        }
        if (submitWarning) {
            submitWarning.classList.toggle('hidden', canSubmit);
        }
    }

    // Dengarkan pembaruan digital_amount dari US-05 secara real-time
    window.addEventListener('pagibagi:digital-totals-updated', (event) => {
        const fundTotals = event.detail?.fund_totals || {};
        const submitPanel = document.querySelector('[data-submit-panel]');
        let computedGrandDigital = 0;

        Object.entries(fundTotals).forEach(([fundId, info]) => {
            const amount = Number(info.digital_amount || 0);
            computedGrandDigital += amount;

            const cashFundEl = root.querySelector(`[data-cash-fund-digital="${fundId}"]`);
            if (cashFundEl) {
                cashFundEl.textContent = formatRupiah(amount);
            }

            const submitFundEl = submitPanel?.querySelector(`[data-submit-fund-digital="${fundId}"]`);
            if (submitFundEl) {
                submitFundEl.textContent = formatRupiah(amount);
            }
        });

        const grandDigital =
            event.detail?.grand_digital_total !== undefined
                ? Number(event.detail.grand_digital_total)
                : computedGrandDigital;

        root.dataset.digitalAmount = String(grandDigital);
        renderComparison();
    });

    if (!isEditable || !updateUrl) {
        return;
    }

    async function saveBreakdown() {
        if (saveTimer) {
            clearTimeout(saveTimer);
            saveTimer = null;
        }

        const breakdown = {};
        let hasInvalid = false;

        root.querySelectorAll('[data-cash-input]').forEach((input) => {
            const raw = String(input.value ?? '').trim();
            if (raw === '') {
                breakdown[input.dataset.denomination] = 0;
                input.classList.remove('border-[#E87B5A]', 'bg-[#FCEAE3]');
            } else if (!/^\d+$/.test(raw) || Number.parseInt(raw, 10) > MAX_COUNT) {
                hasInvalid = true;
                input.classList.add('border-[#E87B5A]', 'bg-[#FCEAE3]');
            } else {
                breakdown[input.dataset.denomination] = Number.parseInt(raw, 10);
                input.classList.remove('border-[#E87B5A]', 'bg-[#FCEAE3]');
            }
        });

        if (hasInvalid) {
            setSaveStatus('error');
            showError('Jumlah lembar/keping harus berupa bilangan bulat >= 0 (maksimal 100.000).');
            return;
        }

        if (isSaving) {
            needsFollowUpSave = true;
            return;
        }

        isSaving = true;
        hideError();
        setSaveStatus('saving');

        try {
            const response = await fetch(updateUrl, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ breakdown }),
            });

            const data = await response.json().catch(() => ({}));
            if (!response.ok) {
                setSaveStatus('error');
                showError(data.message || 'Gagal menyimpan hitungan uang fisik.');
                return;
            }

            if (data.digital_amount !== undefined) {
                root.dataset.digitalAmount = String(data.digital_amount);
            }
            root.dataset.hasBreakdown = 'true';
            renderComparison();
            setSaveStatus('saved');
        } catch {
            setSaveStatus('error');
            showError('Koneksi terputus saat menyimpan hitungan uang fisik.');
        } finally {
            isSaving = false;
            if (needsFollowUpSave) {
                needsFollowUpSave = false;
                saveBreakdown();
            }
        }
    }

    function scheduleSave() {
        if (saveTimer) {
            clearTimeout(saveTimer);
        }
        setSaveStatus('saving');
        saveTimer = setTimeout(() => {
            saveBreakdown();
        }, DEBOUNCE_MS);
    }

    root.querySelectorAll('[data-cash-input]').forEach((input) => {
        input.addEventListener('input', () => {
            renderComparison();
            scheduleSave();
        });
        input.addEventListener('blur', () => {
            if (saveTimer) {
                saveBreakdown();
            }
        });
    });

    root.querySelectorAll('[data-cash-step]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const denom = btn.dataset.denomination;
            const delta = Number.parseInt(btn.dataset.cashStep, 10);
            const input = root.querySelector(`[data-cash-input][data-denomination="${denom}"]`);
            if (!input) return;

            const current = /^\d+$/.test(input.value.trim()) ? Number.parseInt(input.value.trim(), 10) : 0;
            const next = Math.min(MAX_COUNT, Math.max(0, current + delta));
            input.value = String(next);
            renderComparison();
            scheduleSave();
        });
    });

    const resetBtn = root.querySelector('[data-cash-reset]');
    if (resetBtn) {
        resetBtn.addEventListener('click', () => {
            root.querySelectorAll('[data-cash-input]').forEach((input) => {
                input.value = '0';
            });
            renderComparison();
            saveBreakdown();
        });
    }

    const saveBtn = root.querySelector('[data-cash-save-btn]');
    if (saveBtn) {
        saveBtn.addEventListener('click', () => {
            saveBreakdown();
        });
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initSmartCashCounter);
} else {
    initSmartCashCounter();
}
