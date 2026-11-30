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

    const tabs = Array.from(root.querySelectorAll('[data-cash-tab]'));
    const panels = Array.from(root.querySelectorAll('[data-cash-panel]'));
    const saveBadge = root.querySelector('[data-cash-save-badge]');
    const saveDot = root.querySelector('[data-cash-save-dot]');
    const saveText = root.querySelector('[data-cash-save-text]');
    const errorBox = root.querySelector('[data-cash-error]');

    const timersByFund = new Map();
    const inFlightByFund = new Set();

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
        saveBadge.className = `inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-bold transition ${chosen.badge}`;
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

    function switchTab(targetFundId) {
        tabs.forEach((tab) => {
            const active = tab.dataset.cashTab === String(targetFundId);
            tab.setAttribute('aria-selected', active ? 'true' : 'false');
            tab.className = `inline-flex cursor-pointer items-center gap-2 rounded-t-xl border-x-[1.5px] border-t-[1.5px] px-4 py-2.5 text-xs font-extrabold transition ${
                active
                    ? 'relative z-10 -mb-[1.5px] border-[#2C343C] bg-white text-[#1E252B]'
                    : 'border-[#CFC6B4] bg-[#EFE8D8] text-[#5C584F] hover:bg-[#FAF3E5]'
            }`;
        });

        panels.forEach((panel) => {
            panel.classList.toggle('hidden', panel.dataset.cashPanel !== String(targetFundId));
        });
    }

    tabs.forEach((tab) => {
        tab.addEventListener('click', () => switchTab(tab.dataset.cashTab));
    });

    function renderFundComparison(fundId) {
        const panel = root.querySelector(`[data-cash-panel="${fundId}"]`);
        if (!panel) return;

        const inputs = Array.from(panel.querySelectorAll('[data-cash-input]'));
        let physicalAmount = 0;

        inputs.forEach((input) => {
            const denom = Number.parseInt(input.dataset.denomination, 10);
            const raw = String(input.value ?? '').trim();
            const count = /^\d+$/.test(raw) ? Math.min(MAX_COUNT, Number.parseInt(raw, 10)) : 0;
            const subtotal = denom * count;
            physicalAmount += subtotal;

            const subEl = panel.querySelector(`[data-cash-subtotal="${fundId}-${denom}"]`);
            if (subEl) {
                subEl.textContent = formatRupiah(subtotal);
                subEl.className = `tabular-nums text-xs font-extrabold ${subtotal > 0 ? 'text-[#1E252B]' : 'text-[#7C7A72]'}`;
            }
        });

        panel.dataset.physicalAmount = String(physicalAmount);
        const digitalAmount = Number.parseInt(panel.dataset.digitalAmount || '0', 10) || 0;
        const discrepancy = physicalAmount - digitalAmount;

        const digitalEl = panel.querySelector(`[data-cash-digital="${fundId}"]`);
        const physicalEl = panel.querySelector(`[data-cash-physical="${fundId}"]`);
        const discrepancyEl = panel.querySelector(`[data-cash-discrepancy="${fundId}"]`);
        const bannerEl = panel.querySelector(`[data-cash-banner="${fundId}"]`);
        const tabDotEl = root.querySelector(`[data-cash-tab-dot="${fundId}"]`);

        if (digitalEl) digitalEl.textContent = formatRupiah(digitalAmount);
        if (physicalEl) physicalEl.textContent = formatRupiah(physicalAmount);
        if (discrepancyEl) {
            discrepancyEl.textContent = formatSignedRupiah(discrepancy);
            discrepancyEl.className = `tabular-nums mt-1 text-lg font-extrabold ${discrepancy === 0 ? 'text-[#4E6330]' : 'text-[#A84628]'}`;
        }

        if (bannerEl) {
            if (discrepancy === 0) {
                bannerEl.className = 'rounded-xl border border-[#C5D6B0] bg-[#EDF3E4] px-4 py-3 text-xs font-bold text-[#4E6330]';
                bannerEl.textContent = 'Cocok — Total uang fisik sesuai catatan digital.';
            } else if (discrepancy > 0) {
                bannerEl.className = 'rounded-xl border border-[#F2C2B0] bg-[#FCEAE3] px-4 py-3 text-xs font-bold text-[#A84628]';
                bannerEl.textContent = `Selisih Lebih +${formatRupiah(discrepancy)} — Uang fisik lebih besar dari catatan digital.`;
            } else {
                bannerEl.className = 'rounded-xl border border-[#F2C2B0] bg-[#FCEAE3] px-4 py-3 text-xs font-bold text-[#A84628]';
                bannerEl.textContent = `Selisih Kurang -${formatRupiah(Math.abs(discrepancy))} — Uang fisik kurang dari catatan digital.`;
            }
        }

        if (tabDotEl) {
            tabDotEl.className = `h-2 w-2 rounded-full ${discrepancy === 0 ? 'bg-[#8FA36B]' : 'bg-[#E87B5A]'}`;
        }

        // Sinkronkan juga ke kartu ringkasan atas di show.blade.php
        const cardEl = document.querySelector(`[data-fund-card="${fundId}"]`);
        const cardPhysicalEl = document.querySelector(`[data-fund-card-physical="${fundId}"]`);
        const cardDiscrepancyEl = document.querySelector(`[data-fund-card-discrepancy="${fundId}"]`);
        if (cardEl) {
            cardEl.dataset.physicalAmount = String(physicalAmount);
        }
        if (cardPhysicalEl) {
            cardPhysicalEl.textContent = `Fisik: ${formatRupiah(physicalAmount)}`;
        }
        if (cardDiscrepancyEl) {
            cardDiscrepancyEl.textContent = `Selisih: ${formatSignedRupiah(discrepancy)}`;
            cardDiscrepancyEl.className = `font-bold ${discrepancy === 0 ? 'text-[#4E6330]' : 'text-[#A84628]'}`;
        }

        syncSubmitPanelReadiness();
    }

    function syncSubmitPanelReadiness() {
        const submitPanel = document.querySelector('[data-submit-panel]');
        if (!submitPanel) {
            return;
        }

        let grandDigital = 0;
        let allMatched = panels.length > 0;

        panels.forEach((panel) => {
            const fundId = panel.dataset.cashPanel;
            const digital = Number.parseInt(panel.dataset.digitalAmount || '0', 10) || 0;
            const physical = Number.parseInt(panel.dataset.physicalAmount || '0', 10) || 0;
            const matched = digital === physical;

            grandDigital += digital;
            if (!matched) {
                allMatched = false;
            }

            const digitalCell = submitPanel.querySelector(`[data-submit-fund-digital="${fundId}"]`);
            const physicalCell = submitPanel.querySelector(`[data-submit-fund-physical="${fundId}"]`);
            const badgeCell = submitPanel.querySelector(`[data-submit-fund-badge="${fundId}"]`);

            if (digitalCell) digitalCell.textContent = formatRupiah(digital);
            if (physicalCell) physicalCell.textContent = formatRupiah(physical);
            if (badgeCell) {
                badgeCell.textContent = matched ? 'Cocok' : 'Selisih';
                badgeCell.className = `inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-bold ${
                    matched
                        ? 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330]'
                        : 'border-[#F2C2B0] bg-[#FCEAE3] text-[#A84628]'
                }`;
            }
        });

        const canSubmit = grandDigital > 0 && allMatched;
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
        Object.entries(fundTotals).forEach(([fundId, info]) => {
            const panel = root.querySelector(`[data-cash-panel="${fundId}"]`);
            if (panel && info.digital_amount !== undefined) {
                panel.dataset.digitalAmount = String(info.digital_amount);
                renderFundComparison(fundId);
            }
        });
    });

    if (!isEditable || !updateUrl) {
        return;
    }

    async function saveFundBreakdown(fundId) {
        const panel = root.querySelector(`[data-cash-panel="${fundId}"]`);
        if (!panel) return;

        if (timersByFund.has(fundId)) {
            clearTimeout(timersByFund.get(fundId));
            timersByFund.delete(fundId);
        }

        const breakdown = {};
        let hasInvalid = false;

        panel.querySelectorAll('[data-cash-input]').forEach((input) => {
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

        if (inFlightByFund.has(fundId)) {
            return;
        }

        inFlightByFund.add(fundId);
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
                body: JSON.stringify({
                    fund_id: Number.parseInt(fundId, 10),
                    breakdown,
                }),
            });

            const data = await response.json().catch(() => ({}));
            if (!response.ok) {
                setSaveStatus('error');
                showError(data.message || 'Gagal menyimpan hitungan uang fisik.');
                return;
            }

            if (data.digital_amount !== undefined) {
                panel.dataset.digitalAmount = String(data.digital_amount);
            }
            renderFundComparison(fundId);
            setSaveStatus('saved');
        } catch {
            setSaveStatus('error');
            showError('Koneksi terputus saat menyimpan hitungan uang fisik.');
        } finally {
            inFlightByFund.delete(fundId);
        }
    }

    function scheduleSave(fundId) {
        if (timersByFund.has(fundId)) {
            clearTimeout(timersByFund.get(fundId));
        }
        setSaveStatus('saving');
        const timer = setTimeout(() => {
            saveFundBreakdown(fundId);
        }, DEBOUNCE_MS);
        timersByFund.set(fundId, timer);
    }

    root.querySelectorAll('[data-cash-input]').forEach((input) => {
        input.addEventListener('input', () => {
            const fundId = input.dataset.fundId;
            renderFundComparison(fundId);
            scheduleSave(fundId);
        });
        input.addEventListener('blur', () => {
            const fundId = input.dataset.fundId;
            if (timersByFund.has(fundId)) {
                saveFundBreakdown(fundId);
            }
        });
    });

    root.querySelectorAll('[data-cash-step]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const fundId = btn.dataset.fundId;
            const denom = btn.dataset.denomination;
            const delta = Number.parseInt(btn.dataset.cashStep, 10);
            const input = root.querySelector(`[data-cash-input][data-fund-id="${fundId}"][data-denomination="${denom}"]`);
            if (!input) return;

            const current = /^\d+$/.test(input.value.trim()) ? Number.parseInt(input.value.trim(), 10) : 0;
            const next = Math.min(MAX_COUNT, Math.max(0, current + delta));
            input.value = String(next);
            renderFundComparison(fundId);
            scheduleSave(fundId);
        });
    });

    root.querySelectorAll('[data-cash-reset]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const fundId = btn.dataset.cashReset;
            const panel = root.querySelector(`[data-cash-panel="${fundId}"]`);
            if (!panel) return;

            panel.querySelectorAll('[data-cash-input]').forEach((input) => {
                input.value = '0';
            });
            renderFundComparison(fundId);
            saveFundBreakdown(fundId);
        });
    });

    root.querySelectorAll('[data-cash-save-btn]').forEach((btn) => {
        btn.addEventListener('click', () => {
            saveFundBreakdown(btn.dataset.cashSaveBtn);
        });
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initSmartCashCounter);
} else {
    initSmartCashCounter();
}
