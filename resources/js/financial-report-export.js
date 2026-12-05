export function initializeFinancialReportExport(root = document) {
    root.querySelectorAll('[data-financial-export-form]').forEach((form) => {
        const reportTypeInputs = [...form.querySelectorAll('[data-export-report-type]')];
        const formatInputs = [...form.querySelectorAll('[data-export-format-option]')];
        const modeInputs = [...form.querySelectorAll('[data-export-attachment-mode]')];
        const layoutInputs = [...form.querySelectorAll('[data-export-layout]')];
        const formatValue = form.querySelector('[data-export-format-value]');
        const financialOptions = form.querySelector('[data-financial-options]');
        const accountabilityOptions = form.querySelector('[data-accountability-options]');
        const archiveOptions = form.querySelector('[data-archive-options]');
        const formatOptions = form.querySelector('[data-export-format-options]');
        const mergedOption = form.querySelector('[data-financial-merged-option]');
        const zipOption = form.querySelector('[data-financial-zip-option]');
        const auditContents = form.querySelector('[data-pdf-audit-content]');
        const archiveMode = form.querySelector('[data-export-archive-mode]');
        const filename = form.querySelector('[data-export-filename]');
        const submitButton = form.querySelector('[data-export-submit]');
        const submitLabel = form.querySelector('[data-export-submit-label]');
        const errorMessage = form.querySelector('[data-export-error]');

        const current = (inputs, fallback) => inputs.find((input) => input.checked)?.value ?? fallback;
        const enableGroup = (group, enabled) => {
            if (! group) {
                return;
            }
            group.hidden = !enabled;
            group.disabled = !enabled;
        };
        const update = () => {
            if (errorMessage) {
                errorMessage.hidden = true;
                errorMessage.textContent = '';
            }
            const type = current(reportTypeInputs, 'financial');
            let format = current(formatInputs, 'pdf');
            let mode = current(modeInputs, 'none');

            if (type === 'accountability' && format !== 'pdf') {
                format = 'pdf';
                formatInputs.find((input) => input.value === 'pdf').checked = true;
            }
            if (type === 'financial' && format === 'pdf' && mode === 'zip') {
                mode = 'none';
                modeInputs.find((input) => input.value === mode).checked = true;
            }
            if (type === 'financial' && format === 'xlsx' && mode === 'merged') {
                mode = 'none';
                modeInputs.find((input) => input.value === mode).checked = true;
            }

            enableGroup(financialOptions, type === 'financial');
            enableGroup(accountabilityOptions, type === 'accountability');
            enableGroup(archiveOptions, type === 'archive');
            enableGroup(formatOptions, type !== 'accountability');
            if (mergedOption) {
                mergedOption.hidden = type !== 'financial' || format !== 'pdf';
            }
            if (zipOption) {
                zipOption.hidden = type !== 'financial' || format !== 'xlsx';
            }
            if (auditContents) {
                auditContents.hidden = type !== 'financial' || format !== 'pdf' || mode !== 'merged';
            }
            if (archiveMode) {
                archiveMode.disabled = type !== 'archive';
            }
            if (formatValue) {
                formatValue.value = format;
            }

            const base = `${form.dataset.dateFrom}-${form.dataset.dateTo}`;
            let name = `laporan-keuangan-${base}`;
            let extension = format;
            let action = 'Ekspor laporan';
            if (type === 'accountability') {
                const layout = current(layoutInputs, 'adaptive');
                name = `laporan-pertanggungjawaban-${base}-${layout}`;
                extension = 'pdf';
                action = 'Ekspor pertanggungjawaban';
            } else if (type === 'archive') {
                name = `arsip-transaksi-${base}`;
                extension = 'zip';
                action = 'Buat arsip transaksi';
            } else if (mode === 'merged') {
                name += '-dengan-lampiran';
            } else if (mode === 'zip') {
                extension = 'zip';
            }

            form.action = form.dataset.exportAction;
            filename.textContent = `${name}.${extension}`;
            submitLabel.textContent = action;
            form.dataset.reportType = type;
            form.dataset.selectedFormat = format;
            form.dataset.selectedMode = type === 'archive' ? 'zip' : mode;
        };

        const resetSubmitState = () => {
            if (! submitButton) {
                return;
            }
            submitButton.disabled = false;
            submitButton.removeAttribute('aria-busy');
            submitLabel.textContent = form.dataset.submitAction ?? submitLabel.textContent;
        };
        [...reportTypeInputs, ...formatInputs, ...modeInputs, ...layoutInputs].forEach((input) => input.addEventListener('change', update));
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (submitButton?.disabled) {
                return;
            }
            if (! submitButton) {
                return;
            }
            form.dataset.submitAction = submitLabel.textContent;
            submitButton.disabled = true;
            submitButton.setAttribute('aria-busy', 'true');
            submitLabel.textContent = 'Menyiapkan file…';
            if (errorMessage) {
                errorMessage.hidden = true;
                errorMessage.textContent = '';
            }

            try {
                const query = new URLSearchParams(new FormData(form));
                const response = await fetch(`${form.action}?${query.toString()}`, {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                });

                if (! response.ok) {
                    let message = 'Ekspor gagal. Periksa filter atau pilih Arsip transaksi untuk bukti yang tidak dapat digabungkan.';
                    try {
                        const body = await response.json();
                        message = body.message ?? message;
                    } catch {
                        // Keep a clear fallback when the server returns a non-JSON error page.
                    }
                    throw new Error(message);
                }

                const content = await response.blob();
                const disposition = response.headers.get('Content-Disposition') ?? '';
                const filenameMatch = disposition.match(/filename="?([^";]+)"?/i);
                const downloadName = filenameMatch?.[1] ?? filename.textContent.trim();
                const url = URL.createObjectURL(content);
                const link = document.createElement('a');
                link.href = url;
                link.download = downloadName;
                link.click();
                window.setTimeout(() => URL.revokeObjectURL(url), 1000);
            } catch (error) {
                if (errorMessage) {
                    errorMessage.textContent = error instanceof Error ? error.message : 'Ekspor gagal. Coba kembali.';
                    errorMessage.hidden = false;
                }
            } finally {
                resetSubmitState();
            }
        });
        update();
    });
}
