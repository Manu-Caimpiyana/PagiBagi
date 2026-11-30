function formatRupiah(amount) {
    return 'Rp ' + Number(amount || 0).toLocaleString('id-ID');
}

function getCurrentAmountMap(fundId) {
    const map = new Map();
    document
        .querySelectorAll(`[data-contribution-input][data-fund-id="${fundId}"]`)
        .forEach((input) => {
            const userId = String(input.dataset.userId);
            const raw = String(input.value ?? '').trim();
            const val = /^\d+$/.test(raw) ? Number.parseInt(raw, 10) : 0;
            map.set(userId, val);
        });
    return map;
}

function initQuickAndBulkPanel() {
    const root = document.querySelector('[data-quick-bulk-root]');
    if (!root) {
        return;
    }

    const modal = root.querySelector('[data-quick-bulk-modal]');
    const openBtn = root.querySelector('[data-quick-bulk-open]');
    const closeBtns = root.querySelectorAll('[data-quick-bulk-close]');
    const previewUrl = root.dataset.pastePreviewUrl;
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const tabBtns = Array.from(root.querySelectorAll('[data-qb-tab]'));
    const tabPanels = Array.from(root.querySelectorAll('[data-qb-panel]'));

    function setActiveTab(name) {
        tabBtns.forEach((btn) => {
            const active = btn.dataset.qbTab === name;
            btn.classList.toggle('border-[#1E252B]', active);
            btn.classList.toggle('text-[#1E252B]', active);
            btn.classList.toggle('border-transparent', !active);
            btn.classList.toggle('text-[#7C7A72]', !active);
        });
        tabPanels.forEach((panel) => {
            panel.classList.toggle('hidden', panel.dataset.qbPanel !== name);
        });
    }

    function openModal() {
        if (!modal) {
            return;
        }
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        updateQuickFillPreview();
        syncBulkSelectedStudents();
    }

    function closeModal() {
        if (!modal) {
            return;
        }
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    openBtn?.addEventListener('click', openModal);
    closeBtns.forEach((btn) => btn.addEventListener('click', closeModal));
    modal?.addEventListener('click', (event) => {
        if (event.target === modal) {
            closeModal();
        }
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
            closeModal();
        }
    });
    tabBtns.forEach((btn) => btn.addEventListener('click', () => setActiveTab(btn.dataset.qbTab)));

    // --- TAB 1: Quick Fill Preview & Exclusion Search ---
    const qfFund = root.querySelector('[data-qf-fund]');
    const qfAmount = root.querySelector('[data-qf-amount]');
    const qfOverwrite = root.querySelector('[data-qf-overwrite]');
    const qfExcludeCheckboxes = Array.from(root.querySelectorAll('[data-qf-exclude-checkbox]'));
    const qfExcludeSearch = root.querySelector('[data-qf-exclude-search]');
    const qfExcludeItems = Array.from(root.querySelectorAll('[data-qf-exclude-item]'));
    const qfAffectedEl = root.querySelector('[data-qf-preview-affected]');
    const qfCurrentEl = root.querySelector('[data-qf-preview-current]');
    const qfNewEl = root.querySelector('[data-qf-preview-new]');

    function updateQuickFillPreview() {
        if (!qfFund || !qfAmount) {
            return;
        }
        const fundId = qfFund.value;
        const raw = qfAmount.value.trim();
        const targetAmount = /^\d+$/.test(raw) ? Number.parseInt(raw, 10) : 0;
        const overwrite = Boolean(qfOverwrite?.checked);
        const excludedIds = new Set(
            qfExcludeCheckboxes.filter((cb) => cb.checked).map((cb) => String(cb.value)),
        );

        const currentMap = getCurrentAmountMap(fundId);
        let currentTotal = 0;
        let newTotal = 0;
        let affected = 0;

        currentMap.forEach((existing, userId) => {
            currentTotal += existing;
            let finalAmount = existing;

            if (excludedIds.has(userId)) {
                if (overwrite && existing > 0) {
                    finalAmount = 0;
                }
            } else if (overwrite || existing === 0) {
                finalAmount = targetAmount;
            }

            if (finalAmount !== existing) {
                affected += 1;
            }
            newTotal += finalAmount;
        });

        if (qfAffectedEl) qfAffectedEl.textContent = `${affected} siswa`;
        if (qfCurrentEl) qfCurrentEl.textContent = formatRupiah(currentTotal);
        if (qfNewEl) qfNewEl.textContent = formatRupiah(newTotal);
    }

    qfExcludeSearch?.addEventListener('input', () => {
        const q = qfExcludeSearch.value.trim().toLowerCase();
        qfExcludeItems.forEach((item) => {
            const matched =
                q === '' ||
                (item.dataset.name || '').includes(q) ||
                (item.dataset.nis || '').includes(q);
            item.classList.toggle('hidden', !matched);
        });
    });

    [qfFund, qfAmount, qfOverwrite, ...qfExcludeCheckboxes].forEach((el) => {
        el?.addEventListener('input', updateQuickFillPreview);
        el?.addEventListener('change', updateQuickFillPreview);
    });

    // --- TAB 2: Bulk Fill (Table Checkboxes Sync) ---
    const selectAllTableCheckbox = document.querySelector('[data-bulk-select-all]');
    const tableStudentCheckboxes = Array.from(document.querySelectorAll('[data-bulk-student-checkbox]'));
    const bfSelectedCountEl = root.querySelector('[data-bf-selected-count]');
    const bfUserInputsEl = root.querySelector('[data-bf-user-inputs]');
    const bfSelectAllBtn = root.querySelector('[data-bf-select-all]');
    const bfClearAllBtn = root.querySelector('[data-bf-clear-all]');
    const bfFund = root.querySelector('[data-bf-fund]');
    const bfAmount = root.querySelector('[data-bf-amount]');
    const bfOverwrite = root.querySelector('[data-bf-overwrite]');
    const bfAffectedEl = root.querySelector('[data-bf-preview-affected]');
    const bfCurrentEl = root.querySelector('[data-bf-preview-current]');
    const bfNewEl = root.querySelector('[data-bf-preview-new]');
    const bfSubmitBtn = root.querySelector('[data-bf-submit]');

    function syncBulkSelectedStudents() {
        const selectedIds = tableStudentCheckboxes
            .filter((cb) => cb.checked)
            .map((cb) => String(cb.value));

        if (bfSelectedCountEl) {
            bfSelectedCountEl.textContent = String(selectedIds.length);
        }

        if (selectAllTableCheckbox && tableStudentCheckboxes.length > 0) {
            selectAllTableCheckbox.checked = selectedIds.length === tableStudentCheckboxes.length;
            selectAllTableCheckbox.indeterminate =
                selectedIds.length > 0 && selectedIds.length < tableStudentCheckboxes.length;
        }

        if (bfUserInputsEl) {
            bfUserInputsEl.innerHTML = '';
            selectedIds.forEach((id) => {
                const hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = 'user_ids[]';
                hidden.value = id;
                bfUserInputsEl.appendChild(hidden);
            });
        }

        if (bfSubmitBtn) {
            bfSubmitBtn.disabled = selectedIds.length === 0;
        }

        updateBulkFillPreview(new Set(selectedIds));
    }

    function updateBulkFillPreview(selectedIdSet = null) {
        if (!bfFund || !bfAmount) {
            return;
        }
        const selected =
            selectedIdSet ||
            new Set(tableStudentCheckboxes.filter((cb) => cb.checked).map((cb) => String(cb.value)));

        const fundId = bfFund.value;
        const raw = bfAmount.value.trim();
        const targetAmount = /^\d+$/.test(raw) ? Number.parseInt(raw, 10) : 0;
        const overwrite = Boolean(bfOverwrite?.checked);
        const currentMap = getCurrentAmountMap(fundId);

        let currentTotal = 0;
        let newTotal = 0;
        let affected = 0;

        currentMap.forEach((existing, userId) => {
            currentTotal += existing;
            let finalAmount = existing;

            if (selected.has(userId) && (overwrite || existing === 0)) {
                finalAmount = targetAmount;
            }

            if (finalAmount !== existing) {
                affected += 1;
            }
            newTotal += finalAmount;
        });

        if (bfAffectedEl) bfAffectedEl.textContent = `${affected} siswa`;
        if (bfCurrentEl) bfCurrentEl.textContent = formatRupiah(currentTotal);
        if (bfNewEl) bfNewEl.textContent = formatRupiah(newTotal);
    }

    selectAllTableCheckbox?.addEventListener('change', () => {
        const checked = Boolean(selectAllTableCheckbox.checked);
        tableStudentCheckboxes.forEach((cb) => {
            cb.checked = checked;
        });
        syncBulkSelectedStudents();
    });

    tableStudentCheckboxes.forEach((cb) => cb.addEventListener('change', syncBulkSelectedStudents));

    bfSelectAllBtn?.addEventListener('click', () => {
        tableStudentCheckboxes.forEach((cb) => {
            cb.checked = true;
        });
        syncBulkSelectedStudents();
    });

    bfClearAllBtn?.addEventListener('click', () => {
        tableStudentCheckboxes.forEach((cb) => {
            cb.checked = false;
        });
        syncBulkSelectedStudents();
    });

    [bfFund, bfAmount, bfOverwrite].forEach((el) => {
        el?.addEventListener('input', () => updateBulkFillPreview());
        el?.addEventListener('change', () => updateBulkFillPreview());
    });

    // --- TAB 3: Spreadsheet Paste Preview ---
    const pasteFund = root.querySelector('[data-paste-fund]');
    const pasteOverwrite = root.querySelector('[data-paste-overwrite]');
    const pasteRaw = root.querySelector('[data-paste-raw]');
    const pastePreviewBtn = root.querySelector('[data-paste-preview-btn]');
    const pasteErrorsBox = root.querySelector('[data-paste-errors]');
    const pasteErrorList = root.querySelector('[data-paste-error-list]');
    const pastePreviewBox = root.querySelector('[data-paste-preview-box]');
    const pasteAffectedEl = root.querySelector('[data-paste-preview-affected]');
    const pasteCurrentEl = root.querySelector('[data-paste-preview-current]');
    const pasteNewEl = root.querySelector('[data-paste-preview-new]');
    const pasteHiddenInputs = root.querySelector('[data-paste-hidden-inputs]');
    const pasteApplyBtn = root.querySelector('[data-paste-apply-btn]');

    function resetPastePreviewState() {
        pasteErrorsBox?.classList.add('hidden');
        pastePreviewBox?.classList.add('hidden');
        if (pasteHiddenInputs) pasteHiddenInputs.innerHTML = '';
        if (pasteApplyBtn) pasteApplyBtn.disabled = true;
    }

    [pasteFund, pasteOverwrite, pasteRaw].forEach((el) => {
        el?.addEventListener('input', resetPastePreviewState);
        el?.addEventListener('change', resetPastePreviewState);
    });

    pastePreviewBtn?.addEventListener('click', async () => {
        if (!previewUrl || !pasteFund || !pasteRaw) {
            return;
        }
        resetPastePreviewState();

        pastePreviewBtn.disabled = true;
        pastePreviewBtn.textContent = 'Memeriksa...';

        try {
            const response = await fetch(previewUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    fund_id: Number.parseInt(pasteFund.value, 10),
                    raw_text: pasteRaw.value,
                    overwrite: Boolean(pasteOverwrite?.checked),
                }),
            });

            const data = await response.json().catch(() => ({}));

            if (!response.ok || !data.valid) {
                const errors = data.errors || [data.message || 'Gagal memeriksa tempelan spreadsheet.'];
                if (pasteErrorList) {
                    pasteErrorList.innerHTML = '';
                    errors.forEach((msg) => {
                        const li = document.createElement('li');
                        li.textContent = msg;
                        pasteErrorList.appendChild(li);
                    });
                }
                pasteErrorsBox?.classList.remove('hidden');
                return;
            }

            if (pasteAffectedEl) pasteAffectedEl.textContent = `${data.affected_count} siswa`;
            if (pasteCurrentEl) pasteCurrentEl.textContent = formatRupiah(data.current_fund_total);
            if (pasteNewEl) pasteNewEl.textContent = formatRupiah(data.new_fund_total);

            if (pasteHiddenInputs) {
                pasteHiddenInputs.innerHTML = '';

                const addHidden = (name, val) => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = name;
                    input.value = String(val);
                    pasteHiddenInputs.appendChild(input);
                };

                addHidden('fund_id', pasteFund.value);
                if (pasteOverwrite?.checked) {
                    addHidden('overwrite', '1');
                }

                (data.resolved_items || []).forEach((item, index) => {
                    addHidden(`items[${index}][user_id]`, item.user_id);
                    addHidden(`items[${index}][amount]`, item.new_amount);
                });
            }

            pastePreviewBox?.classList.remove('hidden');
            if (pasteApplyBtn) {
                pasteApplyBtn.disabled = false;
            }
        } catch {
            if (pasteErrorList) {
                pasteErrorList.innerHTML = '<li>Gagal terhubung ke server saat memeriksa tempelan.</li>';
            }
            pasteErrorsBox?.classList.remove('hidden');
        } finally {
            pastePreviewBtn.disabled = false;
            pastePreviewBtn.textContent = 'Periksa & Pratinjau';
        }
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initQuickAndBulkPanel);
} else {
    initQuickAndBulkPanel();
}
