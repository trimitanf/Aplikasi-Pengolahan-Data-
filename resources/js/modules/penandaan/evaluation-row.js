export function createEvaluationRow({ evaluationUrl, evaluationTime, detailsCount, hasLegacyDetails, loginTime, id, tab, hideComplete, user, filter }) {
    return {
        time: evaluationTime,
        isLoginTime: loginTime === 'true',
        count: Number(detailsCount),
        hasLegacyDetails: hasLegacyDetails === 'true',
        saving: false,
        visible: true,
        error: '',

        bulkField: '',

        trackBulkChoice(select) {
            const selected = select.selectedOptions[0];
            this.bulkField = select.dataset.savedValue && selected && !selected.disabled ? select.name : '';
        },

        async saveChoice(select) {
            if (await this.persist({ [select.name]: select.value || null })) {
                select.dataset.savedValue = select.value;
                this.trackBulkChoice(select);
            } else {
                select.value = select.dataset.savedValue;
                this.bulkField = '';
            }
        },

        async saveDetails(fieldset) {
            const checkboxes = [...fieldset.querySelectorAll('input[type="checkbox"]')];
            const selected = checkboxes.filter(input => input.checked);
            if (await this.persist({ rincian_tmk: selected.map(input => input.value) })) {
                this.count = selected.length;
                this.hasLegacyDetails = false;
                checkboxes.forEach(input => { input.defaultChecked = input.checked; });
            } else {
                checkboxes.forEach(input => { input.checked = input.defaultChecked; });
            }
        },

        async persist(changes) {
            if (this.saving) return false;

            this.saving = true;
            this.$dispatch('save-start');
            this.error = '';
            try {
                const response = await fetch(evaluationUrl, {
                    method: 'PATCH',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify(changes),
                });

                if (!response.ok) {
                    this.error = [401, 419].includes(response.status)
                        ? 'Sesi berakhir. Masuk kembali.'
                        : 'Perubahan belum tersimpan. Ulangi pilihan.';
                    return false;
                }

                const data = await response.json();
                if (data.waktu) {
                    this.time = data.waktu;
                    this.isLoginTime = false;
                }
                const evaluator = String(data.evaluator_id ?? '');
                if ((data.selesai && (tab === 'menunggu' || hideComplete === '1'))
                    || (!data.selesai && tab === 'selesai')
                    || (tab === 'saya' && evaluator !== user)
                    || (filter && filter !== evaluator)) {
                    this.visible = false;
                    this.$dispatch('row-hidden', Number(id));
                }
                return true;
            } catch {
                this.error = 'Perubahan belum tersimpan. Ulangi pilihan.';
                return false;
            } finally {
                this.saving = false;
                this.$dispatch('save-end');
            }
        },
    };
}
