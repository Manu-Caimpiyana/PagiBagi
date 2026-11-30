const MAX_AMOUNT = 100000000;
const DEBOUNCE_MS = 600;

function formatRupiah(amount) {
    return 'Rp ' + Number(amount || 0).toLocaleString('id-ID');
}

function formatTimeHHMM(isoString) {
    const date = isoString ? new Date(isoString) : new Date();
    if (Number.isNaN(date.getTime())) {
        return '';
    }
    return date.toLocaleTimeString('id-ID', {
        hour: '2-digit',
        minute: '2-digit',
        hour12: false,
    });
}

function parseInputAmount(rawValue) {
    const trimmed = String(rawValue ?? '').trim();

    if (trimmed === '') {
        return { valid: true, amount: 0 };
    }

    if (!/^\d+$/.test(trimmed)) {
        return {
            valid: false,
            message: 'Nominal harus berupa bilangan bulat rupiah >= 0 (tanpa huruf, tanda minus, atau desimal).',
        };
    }

    const parsed = Number.parseInt(trimmed, 10);
    if (!Number.isSafeInteger(parsed) || parsed < 0) {
        return {
            valid: false,
            message: 'Nominal infak tidak boleh bernilai negatif.',
        };
    }

    if (parsed > MAX_AMOUNT) {
        return {
            valid: false,
            message: 'Nominal maksimal Rp 100.000.000 per siswa.',
        };
    }

    return { valid: true, amount: parsed };
}

function initContributionMatrix() {
    const container = document.querySelector('[data-contribution-matrix]');
    if (!container) {
        return;
    }

    const isEditable = container.dataset.editable === 'true';
    const upsertUrl = container.dataset.upsertUrl;
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    // Client-side student filter (tersedia di mode edit maupun baca-saja)
    const searchInput = container.querySelector('[data-student-search]');
    const clearSearchBtn = container.querySelector('[data-student-search-clear]');
    const visibleCountEl = container.querySelector('[data-student-visible-count]');
    const emptySearchRow = container.querySelector('[data-student-search-empty]');
    const studentRows = Array.from(container.querySelectorAll('[data-student-row]'));

    function filterStudents() {
        if (!searchInput) {
            return;
        }
        const query = searchInput.value.trim().toLowerCase();
        let visible = 0;

        studentRows.forEach((row) => {
            const name = row.dataset.studentName || '';
            const nis = row.dataset.studentNis || '';
            const matched = query === '' || name.includes(query) || nis.includes(query);
            row.classList.toggle('hidden', !matched);
            if (matched) {
                visible += 1;
            }
        });

        if (visibleCountEl) {
            visibleCountEl.textContent = String(visible);
        }
        if (emptySearchRow) {
            emptySearchRow.classList.toggle('hidden', visible > 0 || studentRows.length === 0);
        }
        if (clearSearchBtn) {
            clearSearchBtn.classList.toggle('hidden', query === '');
        }
    }

    if (searchInput) {
        searchInput.addEventListener('input', filterStudents);
    }
    if (clearSearchBtn && searchInput) {
        clearSearchBtn.addEventListener('click', () => {
            searchInput.value = '';
            filterStudents();
            searchInput.focus();
        });
    }

    if (!isEditable || !upsertUrl) {
        return;
    }

    const badgeEl = container.querySelector('[data-autosave-badge]');
    const badgeDotEl = container.querySelector('[data-autosave-dot]');
    const badgeTextEl = container.querySelector('[data-autosave-text]');
    const retryBtn = container.querySelector('[data-autosave-retry]');
    const errorBannerEl = container.querySelector('[data-autosave-error]');
    const participantCountEl = container.querySelector('[data-participant-count]');
    const grandTotalEl = container.querySelector('[data-grand-total]');

    const inputs = Array.from(container.querySelectorAll('[data-contribution-input]'));
    const pendingMap = new Map();
    const invalidCells = new Set();

    let debounceTimer = null;
    let isSaving = false;
    let needsFollowUpFlush = false;

    function setAutosaveStatus(state, detailText = '') {
        if (!badgeEl || !badgeDotEl || !badgeTextEl) {
            return;
        }

        const styles = {
            idle: {
                badge: 'border-[#D6CFC0] bg-[#EFE8D8] text-[#5C584F]',
                dot: 'bg-[#7C7A72]',
                text: 'Siap mencatat',
            },
            saving: {
                badge: 'border-[#B9D4F1] bg-[#E7F1FC] text-[#346392]',
                dot: 'bg-[#69A1D4] animate-pulse',
                text: 'Menyimpan perubahan...',
            },
            saved: {
                badge: 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330]',
                dot: 'bg-[#8FA36B]',
                text: detailText ? `Tersimpan sebagai draft • ${detailText}` : 'Tersimpan sebagai draft',
            },
            error: {
                badge: 'border-[#F2C2B0] bg-[#FCEAE3] text-[#A84628]',
                dot: 'bg-[#E87B5A]',
                text: 'Gagal menyimpan — coba lagi',
            },
        };

        const chosen = styles[state] || styles.idle;
        badgeEl.className = `inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-bold transition ${chosen.badge}`;
        badgeDotEl.className = `h-1.5 w-1.5 rounded-full ${chosen.dot}`;
        badgeTextEl.textContent = chosen.text;

        if (retryBtn) {
            retryBtn.classList.toggle('hidden', state !== 'error');
        }
    }

    function showErrorBanner(message) {
        if (!errorBannerEl) {
            return;
        }
        errorBannerEl.textContent = message;
        errorBannerEl.classList.remove('hidden');
    }

    function hideErrorBanner() {
        if (!errorBannerEl || invalidCells.size > 0) {
            return;
        }
        errorBannerEl.textContent = '';
        errorBannerEl.classList.add('hidden');
    }

    function updateSummaryCards(fundTotals) {
        Object.entries(fundTotals).forEach(([fundId, info]) => {
            const digitalAmount = Number(info.digital_amount || 0);
            const digitalEl = document.querySelector(`[data-fund-card-digital="${fundId}"]`);
            if (digitalEl) {
                digitalEl.textContent = formatRupiah(digitalAmount);
            }

            const cardEl = document.querySelector(`[data-fund-card="${fundId}"]`);
            const discrepancyEl = document.querySelector(`[data-fund-card-discrepancy="${fundId}"]`);
            if (cardEl && discrepancyEl) {
                const physicalAmount = Number(
                    info.physical_amount !== undefined ? info.physical_amount : cardEl.dataset.physicalAmount || 0,
                );
                const discrepancy = physicalAmount - digitalAmount;
                if (discrepancy === 0) {
                    discrepancyEl.textContent = 'Selisih: Rp 0';
                    discrepancyEl.className = 'font-bold text-[#4E6330]';
                } else {
                    const sign = discrepancy > 0 ? '+' : '-';
                    discrepancyEl.textContent = `Selisih: ${sign}${formatRupiah(Math.abs(discrepancy))}`;
                    discrepancyEl.className = 'font-bold text-[#A84628]';
                }
            }
        });
    }

    function recalculateLocalTotals() {
        const studentTotals = new Map();
        const fundTotals = {};
        const participants = new Set();
        let grandTotal = 0;

        inputs.forEach((input) => {
            const userId = input.dataset.userId;
            const fundId = input.dataset.fundId;
            const parsed = parseInputAmount(input.value);
            const effectiveAmount = parsed.valid
                ? parsed.amount
                : Number.parseInt(input.dataset.lastSaved || '0', 10) || 0;

            studentTotals.set(userId, (studentTotals.get(userId) || 0) + effectiveAmount);
            if (!fundTotals[fundId]) {
                fundTotals[fundId] = { digital_amount: 0 };
            }
            fundTotals[fundId].digital_amount += effectiveAmount;
            grandTotal += effectiveAmount;

            if (effectiveAmount > 0) {
                participants.add(userId);
            }
        });

        studentTotals.forEach((total, userId) => {
            const el = container.querySelector(`[data-student-total="${userId}"]`);
            if (el) {
                el.textContent = formatRupiah(total);
                el.className = `tabular-nums text-xs font-extrabold ${total > 0 ? 'text-[#1E252B]' : 'text-[#7C7A72]'}`;
            }
        });

        Object.entries(fundTotals).forEach(([fundId, info]) => {
            const footerEl = container.querySelector(`[data-fund-footer-total="${fundId}"]`);
            if (footerEl) {
                footerEl.textContent = formatRupiah(info.digital_amount);
            }
        });

        if (grandTotalEl) {
            grandTotalEl.textContent = formatRupiah(grandTotal);
        }
        if (participantCountEl) {
            participantCountEl.textContent = String(participants.size);
        }

        updateSummaryCards(fundTotals);

        window.dispatchEvent(
            new CustomEvent('pagibagi:digital-totals-updated', {
                detail: {
                    source: 'local',
                    fund_totals: fundTotals,
                    grand_digital_total: grandTotal,
                },
            }),
        );
    }

    function setCellValidationState(input, valid, message = '') {
        const key = `${input.dataset.userId}:${input.dataset.fundId}`;
        if (valid) {
            invalidCells.delete(key);
            input.classList.remove('border-[#E87B5A]', 'bg-[#FCEAE3]', 'text-[#A84628]');
            input.classList.add('border-[#D5CEC0]', 'bg-[#FAF5EB]/55', 'text-[#1E252B]');
            input.removeAttribute('aria-invalid');
            hideErrorBanner();
        } else {
            invalidCells.add(key);
            input.classList.remove('border-[#D5CEC0]', 'bg-[#FAF5EB]/55', 'text-[#1E252B]');
            input.classList.add('border-[#E87B5A]', 'bg-[#FCEAE3]', 'text-[#A84628]');
            input.setAttribute('aria-invalid', 'true');
            showErrorBanner(message);
        }
    }

    async function flushPending(useKeepalive = false) {
        if (debounceTimer) {
            clearTimeout(debounceTimer);
            debounceTimer = null;
        }

        if (pendingMap.size === 0) {
            return;
        }

        if (isSaving) {
            needsFollowUpFlush = true;
            return;
        }

        isSaving = true;
        setAutosaveStatus('saving');

        const batchEntries = Array.from(pendingMap.entries());
        pendingMap.clear();

        const itemsPayload = batchEntries.map(([, item]) => ({
            user_id: item.user_id,
            fund_id: item.fund_id,
            amount: item.amount,
        }));

        try {
            const response = await fetch(upsertUrl, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ items: itemsPayload }),
                keepalive: useKeepalive,
            });

            const data = await response.json().catch(() => ({}));

            if (!response.ok) {
                batchEntries.forEach(([key, item]) => {
                    if (!pendingMap.has(key)) {
                        pendingMap.set(key, item);
                    }
                });
                setAutosaveStatus('error');
                showErrorBanner(
                    data.message || 'Gagal menyimpan perubahan ke server. Periksa koneksi lalu klik Kirim Ulang.',
                );
                return;
            }

            batchEntries.forEach(([, item]) => {
                if (item.input && !pendingMap.has(`${item.user_id}:${item.fund_id}`)) {
                    item.input.dataset.lastSaved = String(item.amount);
                }
            });

            if (data.fund_totals) {
                Object.entries(data.fund_totals).forEach(([fundId, info]) => {
                    const footerEl = container.querySelector(`[data-fund-footer-total="${fundId}"]`);
                    if (footerEl) {
                        footerEl.textContent = formatRupiah(info.digital_amount);
                    }
                });
                updateSummaryCards(data.fund_totals);
            }

            if (grandTotalEl && data.grand_digital_total !== undefined) {
                grandTotalEl.textContent = formatRupiah(data.grand_digital_total);
            }

            hideErrorBanner();
            setAutosaveStatus('saved', formatTimeHHMM(data.saved_at));

            window.dispatchEvent(
                new CustomEvent('pagibagi:digital-totals-updated', {
                    detail: {
                        source: 'server',
                        saved_at: data.saved_at || null,
                        fund_totals: data.fund_totals || {},
                        grand_digital_total: Number(data.grand_digital_total || 0),
                    },
                }),
            );
        } catch {
            batchEntries.forEach(([key, item]) => {
                if (!pendingMap.has(key)) {
                    pendingMap.set(key, item);
                }
            });
            setAutosaveStatus('error');
            showErrorBanner('Koneksi terputus saat menyimpan draft. Klik "Kirim Ulang" setelah terhubung kembali.');
        } finally {
            isSaving = false;
            if (needsFollowUpFlush || pendingMap.size > 0) {
                needsFollowUpFlush = false;
                if (pendingMap.size > 0 && (errorBannerEl?.classList.contains('hidden') ?? true)) {
                    scheduleFlush();
                }
            }
        }
    }

    function scheduleFlush() {
        if (debounceTimer) {
            clearTimeout(debounceTimer);
        }
        setAutosaveStatus('saving');
        debounceTimer = setTimeout(() => {
            flushPending(false);
        }, DEBOUNCE_MS);
    }

    inputs.forEach((input) => {
        input.addEventListener('input', () => {
            const parsed = parseInputAmount(input.value);
            const userId = Number.parseInt(input.dataset.userId, 10);
            const fundId = Number.parseInt(input.dataset.fundId, 10);
            const key = `${userId}:${fundId}`;

            if (!parsed.valid) {
                setCellValidationState(input, false, parsed.message);
                pendingMap.delete(key);
                recalculateLocalTotals();
                return;
            }

            setCellValidationState(input, true);
            pendingMap.set(key, {
                user_id: userId,
                fund_id: fundId,
                amount: parsed.amount,
                input,
            });

            recalculateLocalTotals();
            scheduleFlush();
        });

        input.addEventListener('blur', () => {
            if (pendingMap.size > 0) {
                flushPending(false);
            }
        });
    });

    if (retryBtn) {
        retryBtn.addEventListener('click', () => {
            hideErrorBanner();
            flushPending(false);
        });
    }

    window.addEventListener('beforeunload', (event) => {
        if (pendingMap.size > 0 || isSaving) {
            event.preventDefault();
            event.returnValue = '';
        }
    });

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'hidden' && pendingMap.size > 0) {
            flushPending(true);
        }
    });

    window.addEventListener('pagehide', () => {
        if (pendingMap.size > 0) {
            flushPending(true);
        }
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initContributionMatrix);
} else {
    initContributionMatrix();
}
