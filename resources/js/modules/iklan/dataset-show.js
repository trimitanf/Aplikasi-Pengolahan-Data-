/**
 * Alpine component for Iklan Module: Dataset Raw Data & Inline Manual Evaluation.
 */
export function createDatasetShowApp(config) {
    return {
        status: config.status,
        isPolling: config.isPolling,
        isFinal: config.isFinal,
        isSaving: false,
        toastTimeout: null,
        toastMessage: null,
        toastType: 'error',
        pollInterval: null,
        wrapText: true,
        activeBulk: {
            kualitas_laporan: { rowId: null, value: '' },
            ketepatan_waktu: { rowId: null, value: '' },
            evaluator_id: { rowId: null, value: '' }
        },
        showToast(msg, type = 'error') {
            this.toastType = type;
            this.toastMessage = msg;
            clearTimeout(this.toastTimeout);
            this.toastTimeout = setTimeout(() => { this.toastMessage = null; }, 5000);
        },
        activateBulkOption(rowId, kolom, val) {
            if (val !== '' && val !== null && val !== undefined) {
                this.activeBulk[kolom] = { rowId: rowId, value: String(val) };
            }
        },
        updateRowWaktuHtml(rowId, waktu) {
            const cell = document.querySelector(`[data-row-waktu="${rowId}"]`);
            if (cell && waktu) {
                const date = document.createElement('span');
                date.className = 'font-bold text-gray-900 block';
                date.textContent = `${waktu.tanggal} ${waktu.bulan} ${waktu.tahun}`;
                const time = document.createElement('span');
                time.className = 'block text-[10px] text-gray-500 mt-0.5';
                time.textContent = `${waktu.jam} WIB`;
                cell.replaceChildren(date, time);
            }
        },
        resolveManualCellUrl(itemId) {
            if (config.manualCellUrlTemplate) {
                return config.manualCellUrlTemplate.replace('__ITEM__', String(itemId));
            }
            return `/dataset/${config.datasetId}/data-mentah/manual-cell/${itemId}`;
        },
        saveConfirmedValue(select, value) {
            if (select) {
                select.value = value == null ? '' : String(value);
                select.dataset.savedValue = select.value;
            }
        },
        applyConfirmedRow(row, column, waktu) {
            const select = document.querySelector(`select[data-row-id="${row.id}"][data-col-select="${column}"]`);
            const evaluator = document.querySelector(`select[data-row-evaluator="${row.id}"]`);
            this.saveConfirmedValue(select, row.nilai);
            this.saveConfirmedValue(evaluator, row.evaluator_id);
            if (waktu) {
                this.updateRowWaktuHtml(row.id, waktu);
            }
        },
        async submitEvaluation(url, body) {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': config.csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify(body)
            });
            const data = await response.json().catch(() => ({}));
            if (!response.ok || !data.success) {
                throw new Error(data.error || data.message || 'Gagal menyimpan evaluasi.');
            }

            return data;
        },
        async saveCell(itemId, kolom, select) {
            const value = select.value;
            select.value = select.dataset.savedValue;
            if (this.isSaving) return;

            this.isSaving = true;
            try {
                const data = await this.submitEvaluation(this.resolveManualCellUrl(itemId), {
                    kolom,
                    nilai: value === '' ? null : Number(value)
                });
                this.applyConfirmedRow({ ...data, id: itemId }, kolom, data.waktu);
                this.activeBulk[kolom] = {
                    rowId: data.nilai == null ? null : itemId,
                    value: data.nilai == null ? '' : String(data.nilai)
                };
            } catch (error) {
                this.showToast(error.message);
            } finally {
                this.isSaving = false;
            }
        },
        async applyToAllRows(kolom, val) {
            if (this.isSaving || val === '' || val == null) return;

            const rowIds = [...document.querySelectorAll(`select[data-col-select="${kolom}"]:not(:disabled)`)]
                .map(select => Number(select.dataset.rowId));
            if (!rowIds.length) return;

            this.isSaving = true;
            try {
                const data = await this.submitEvaluation(config.bulkUrl, {
                    kolom,
                    nilai: Number(val),
                    row_ids: rowIds
                });
                data.rows.forEach(row => this.applyConfirmedRow(row, kolom, data.waktu));
                this.activeBulk[kolom] = { rowId: null, value: '' };
                this.showToast(data.message, 'success');
            } catch (error) {
                this.showToast(error.message);
            } finally {
                this.isSaving = false;
            }
        },
        init() {
            if (this.isPolling) {
                this.pollInterval = setInterval(() => {
                    fetch(config.statusUrl)
                        .then(res => res.json())
                        .then(data => {
                            if (data.status !== 'Diunggah' && data.status !== 'Diproses') {
                                clearInterval(this.pollInterval);
                                window.location.reload();
                            }
                        })
                        .catch(err => console.error(err));
                }, 2000);
            }
        }
    };
}
