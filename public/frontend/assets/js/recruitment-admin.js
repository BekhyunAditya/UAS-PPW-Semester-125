(function () {
    if (!window.WebBempAuth) {
        return;
    }

    const statusLabels = {
        MENDAFTAR: 'Mendaftar',
        SELEKSI_BERKAS: 'Seleksi Berkas',
        WAWANCARA: 'Wawancara',
        LOLOS: 'Lolos',
        DITOLAK: 'Ditolak',
    };
    const statusClasses = {
        MENDAFTAR: 'blue',
        SELEKSI_BERKAS: 'yellow',
        WAWANCARA: 'yellow',
        LOLOS: 'green',
        DITOLAK: 'red',
        DRAFT: 'blue',
        DIBUKA: 'green',
        DITUTUP: 'red',
    };
    const periodStatusLabels = {
        DRAFT: 'Draft',
        DIBUKA: 'Dibuka',
        DITUTUP: 'Ditutup',
    };

    function jakartaParts(value) {
        const date = value instanceof Date ? value : new Date(value);

        if (Number.isNaN(date.getTime())) {
            return null;
        }

        const parts = {};

        new Intl.DateTimeFormat('en-CA', {
            timeZone: 'Asia/Jakarta',
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
            hour: '2-digit',
            minute: '2-digit',
            hourCycle: 'h23',
        }).formatToParts(date).forEach((part) => {
            parts[part.type] = part.value;
        });

        return parts;
    }

    function toDateTimeLocalInput(value) {
        const parts = jakartaParts(value);

        return parts ? `${parts.year}-${parts.month}-${parts.day}T${parts.hour}:${parts.minute}` : '';
    }

    function showMessage(element, text, isError) {
        if (!element) {
            return;
        }

        element.textContent = text;
        element.hidden = !text;
        element.classList.toggle('is-error', Boolean(isError));
    }

    function clearFieldErrors(form) {
        form.querySelectorAll('[data-error-for]').forEach((element) => {
            element.textContent = '';
            element.hidden = true;
        });
    }

    function showFieldErrors(form, errors) {
        Object.entries(errors).forEach(([field, messages]) => {
            const target = form.querySelector(`[data-error-for="${field}"]`);

            if (!target) {
                return;
            }

            target.textContent = Array.isArray(messages) ? messages[0] : String(messages);
            target.hidden = false;
        });
    }

    function initForm() {
        const form = document.getElementById('periode-form');

        if (!form) {
            return;
        }

        const message = document.getElementById('periode-form-message');
        const submitButton = document.getElementById('periode-submit');
        const title = document.getElementById('periode-form-title');
        const heading = document.getElementById('periode-form-heading');
        const periodId = new URLSearchParams(window.location.search).get('id');
        const isEditing = Boolean(periodId);

        if (isEditing) {
            title.textContent = 'Ubah Periode';
            heading.textContent = 'Ubah Periode';
            submitButton.textContent = 'Simpan Perubahan';
            submitButton.disabled = true;
        }

        async function loadPeriod() {
            if (!isEditing) {
                return;
            }

            try {
                const result = await window.WebBempAuth.apiRequest(
                    `/api/admin/periode-oprec/${encodeURIComponent(periodId)}`,
                    { method: 'GET' },
                );
                const period = result.data;

                form.elements.nama_periode.value = period.nama_periode || '';
                form.elements.tanggal_buka.value = toDateTimeLocalInput(period.tanggal_buka);
                form.elements.tanggal_tutup.value = toDateTimeLocalInput(period.tanggal_tutup);
                form.elements.persyaratan.value = period.persyaratan || '';
                form.elements.status.value = period.status || 'DRAFT';

                submitButton.disabled = false;
            } catch (error) {
                showMessage(message, error.message || 'Periode tidak ditemukan.', true);
            }
        }

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            clearFieldErrors(form);
            showMessage(message, '', false);

            const persyaratan = form.elements.persyaratan.value.trim();
            const payload = {
                nama_periode: form.elements.nama_periode.value.trim(),
                tanggal_buka: form.elements.tanggal_buka.value,
                tanggal_tutup: form.elements.tanggal_tutup.value,
                persyaratan: persyaratan === '' ? null : persyaratan,
                status: form.elements.status.value,
            };
            const url = isEditing
                ? `/api/admin/periode-oprec/${encodeURIComponent(periodId)}`
                : '/api/admin/periode-oprec';
            const method = isEditing ? 'PATCH' : 'POST';
            const previousText = submitButton.textContent;

            submitButton.disabled = true;
            submitButton.textContent = 'Menyimpan...';

            try {
                await window.WebBempAuth.apiRequest(url, {
                    method,
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload),
                });

                window.location.assign(form.dataset.listUrl);
            } catch (error) {
                if (error.status === 422) {
                    showFieldErrors(form, error.errors || {});
                    showMessage(message, 'Periksa kembali isian periode.', true);
                } else {
                    showMessage(message, error.message || 'Permintaan gagal. Silakan coba lagi.', true);
                }

                submitButton.disabled = false;
                submitButton.textContent = previousText;
            }
        });

        loadPeriod();
    }

    function initList() {
        const tableBody = document.getElementById('applicant-list');

        if (!tableBody) {
            return;
        }

        const statusFilter = document.getElementById('applicant-status-filter');
        const searchInput = document.getElementById('applicant-search');
        const message = document.getElementById('applicant-message');
        const summaryTotal = document.getElementById('applicant-summary-total');
        const summarySeleksi = document.getElementById('applicant-summary-seleksi');
        const summaryWawancara = document.getElementById('applicant-summary-wawancara');
        const detailDialog = document.getElementById('applicant-detail-dialog');
        const detailForm = document.getElementById('applicant-detail-form');
        const periodFilter = document.getElementById('applicant-period-filter');
        const divisionFilter = document.getElementById('applicant-division-filter');
        const periodList = document.getElementById('period-list');
        const periodFormUrl = periodList?.dataset.formUrl || '';
        const accountAction = document.getElementById('applicant-account-action');
        const createAccountButton = document.getElementById('create-staff-account-button');
        const staffSuccessDialog = document.getElementById('staff-account-success-dialog');
        const staffSuccessText = document.getElementById('staff-account-success-text');
        const staffSuccessClose = document.getElementById('staff-account-success-close');

        staffSuccessClose?.addEventListener('click', () => {
            staffSuccessDialog?.close();
        });

        function showListMessage(text, isError) {
            showMessage(message, text, isError);
        }

        let applicants = [];
        let divisions = [];
        let currentApplicant = null;

        function createCell(text) {
            const cell = document.createElement('td');
            cell.textContent = text;

            return cell;
        }

        function createStatusBadge(status) {
            const cell = document.createElement('td');
            const badge = document.createElement('span');

            badge.className = `staf-status ${statusClasses[status] || 'blue'}`;
            badge.textContent = statusLabels[status] || periodStatusLabels[status] || status;
            cell.append(badge);

            return cell;
        }

        function divisionName(division) {
            return division ? division.nama_divisi : '-';
        }

        function formatDate(value) {
            return new Intl.DateTimeFormat('id-ID', {
                day: 'numeric',
                month: 'short',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
                timeZone: 'Asia/Jakarta',
            }).format(new Date(value));
        }

        function renderSummary(summary) {
            summaryTotal.textContent = summary?.total ?? 0;
            summarySeleksi.textContent = summary?.seleksi_berkas ?? 0;
            summaryWawancara.textContent = summary?.wawancara ?? 0;
        }

        function renderApplicants() {
            const query = searchInput.value.trim().toLocaleLowerCase('id-ID');

            const visible = applicants.filter((applicant) => (
                `${applicant.nama} ${applicant.nim}`.toLocaleLowerCase('id-ID').includes(query)
            ));

            tableBody.replaceChildren();

            visible.forEach((applicant) => {
                const row = document.createElement('tr');
                const actionCell = document.createElement('td');
                const detailButton = document.createElement('button');

                detailButton.type = 'button';
                detailButton.className = 'staf-outline-btn';
                detailButton.textContent = 'Lihat';
                detailButton.addEventListener('click', () => openDetail(applicant));
                actionCell.append(detailButton);

                row.append(
                    createCell(applicant.nama),
                    createCell(applicant.nim),
                    createCell(divisionName(applicant.divisi_1)),
                    createCell(divisionName(applicant.divisi_2)),
                    createStatusBadge(applicant.status),
                    actionCell,
                );
                tableBody.append(row);
            });

            if (visible.length === 0) {
                const row = document.createElement('tr');
                const cell = createCell('Tidak ada pendaftar yang cocok.');
                cell.colSpan = 6;
                row.append(cell);
                tableBody.append(row);
            }
        }

        function fillDetailField(field, value) {
            const target = detailForm.querySelector(`[data-field="${field}"]`);

            if (target) {
                target.textContent = value === null || value === undefined || value === '' ? '-' : value;
            }
        }

        function fillFileField(field, applicant, type, path) {
            const target = detailForm.querySelector(`[data-field="${field}"]`);

            if (!target) {
                return;
            }

            if (!path) {
                target.textContent = '-';

                return;
            }

            const link = document.createElement('a');
            link.href = `/api/pendaftar/${applicant.id_pendaftaran}/berkas/${type}`;
            link.textContent = path;
            target.replaceChildren(link);
        }

        function openDetail(applicant) {
            currentApplicant = applicant;

            document.getElementById('applicant-detail-title').textContent = `Detail: ${applicant.nama}`;
            fillDetailField('nim', applicant.nim);
            fillDetailField('email', applicant.email);
            fillDetailField('no_whatsapp', applicant.no_whatsapp);
            fillDetailField('angkatan', applicant.angkatan);
            fillDetailField('divisi_1', divisionName(applicant.divisi_1));
            fillDetailField('divisi_2', divisionName(applicant.divisi_2));
            fillDetailField('alasan', applicant.alasan);
            fillFileField('berkas_cv', applicant, 'cv', applicant.berkas_cv);
            fillFileField('berkas_krs', applicant, 'krs', applicant.berkas_krs);
            fillDetailField('akun', applicant.id_user ? 'Sudah dibuat' : 'Belum dibuat');

            if (accountAction) {
                accountAction.hidden = !(applicant.status === 'LOLOS' && !applicant.id_user);
            }

            detailForm.elements.status.value = applicant.status;
            detailForm.elements.id_divisi_diterima.value = applicant.divisi_diterima?.id_divisi ?? '';
            detailForm.elements.catatan_seleksi.value = applicant.catatan_seleksi ?? '';

            detailDialog.showModal();
        }

        function renderDivisionOptions() {
            const select = detailForm.elements.id_divisi_diterima;

            divisions.forEach((division) => {
                const option = document.createElement('option');
                option.value = division.id_divisi;
                option.textContent = division.nama_divisi;
                select.append(option);

                if (divisionFilter) {
                    const filterOption = document.createElement('option');
                    filterOption.value = division.id_divisi;
                    filterOption.textContent = division.nama_divisi;
                    divisionFilter.append(filterOption);
                }
            });
        }

        async function loadApplicants() {
            tableBody.replaceChildren();
            const loadingRow = document.createElement('tr');
            const loadingCell = createCell('Memuat pendaftar...');
            loadingCell.colSpan = 6;
            loadingRow.append(loadingCell);
            tableBody.append(loadingRow);

            const params = new URLSearchParams();

            if (statusFilter.value) {
                params.set('status', statusFilter.value);
            }

            if (periodFilter?.value) {
                params.set('id_periode', periodFilter.value);
            }

            if (divisionFilter?.value) {
                params.set('id_divisi', divisionFilter.value);
            }

            const queryString = params.toString();
            const query = queryString ? `?${queryString}` : '';
            const result = await window.WebBempAuth.apiRequest(`/api/pendaftar${query}`, { method: 'GET' });

            applicants = result.data || [];
            renderSummary(result.summary);
            renderApplicants();
        }

        async function loadDivisions() {
            try {
                const result = await window.WebBempAuth.apiRequest('/api/divisi', { method: 'GET' });
                divisions = result.data || [];
                renderDivisionOptions();
            } catch (error) {
                showListMessage(error.message, true);
            }
        }

        function renderPeriods(periods) {
            if (!periodList) {
                return;
            }

            periodList.replaceChildren();

            periods.forEach((period) => {
                const row = document.createElement('tr');
                const statusCell = document.createElement('td');
                const badge = document.createElement('span');
                const actionCell = document.createElement('td');
                const actions = document.createElement('div');

                badge.className = `staf-status ${statusClasses[period.status] || 'blue'}`;
                badge.textContent = periodStatusLabels[period.status] || period.status;
                statusCell.append(badge);

                actions.className = 'admin-actions';

                if (periodFormUrl) {
                    const editLink = document.createElement('a');
                    editLink.className = 'staf-outline-btn';
                    editLink.href = `${periodFormUrl}?id=${encodeURIComponent(period.id_periode)}`;
                    editLink.textContent = 'Edit';
                    actions.append(editLink);
                }

                const toggleButton = document.createElement('button');
                toggleButton.type = 'button';
                toggleButton.className = 'staf-outline-btn';
                toggleButton.textContent = period.status === 'DIBUKA' ? 'Tutup' : 'Buka';
                toggleButton.addEventListener('click', () => togglePeriod(period));
                actions.append(toggleButton);

                actionCell.append(actions);

                row.append(
                    createCell(period.nama_periode),
                    createCell(formatDate(period.tanggal_buka)),
                    createCell(formatDate(period.tanggal_tutup)),
                    statusCell,
                    actionCell,
                );
                periodList.append(row);
            });

            if (periods.length === 0) {
                const row = document.createElement('tr');
                const cell = createCell('Belum ada periode.');
                cell.colSpan = 5;
                row.append(cell);
                periodList.append(row);
            }

            if (periodFilter) {
                const selected = periodFilter.value;
                periodFilter.replaceChildren(new Option('Semua periode', ''));

                periods.forEach((period) => {
                    periodFilter.append(new Option(period.nama_periode, period.id_periode));
                });
                periodFilter.value = selected;
            }
        }

        async function loadPeriods() {
            if (!periodList) {
                return;
            }

            const result = await window.WebBempAuth.apiRequest('/api/admin/periode-oprec', { method: 'GET' });
            renderPeriods(result.data || []);
        }

        async function togglePeriod(period) {
            const nextStatus = period.status === 'DIBUKA' ? 'DITUTUP' : 'DIBUKA';
            showListMessage('', false);

            try {
                await window.WebBempAuth.apiRequest(`/api/admin/periode-oprec/${period.id_periode}`, {
                    method: 'PATCH',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ status: nextStatus }),
                });

                showListMessage(`Periode ${period.nama_periode} sekarang ${periodStatusLabels[nextStatus]}.`, false);
                await loadPeriods();
            } catch (error) {
                showListMessage(error.message, true);
            }
        }

        if (createAccountButton) {
            createAccountButton.addEventListener('click', async () => {
                if (!currentApplicant) {
                    return;
                }

                createAccountButton.disabled = true;
                showListMessage('', false);

                try {
                    await window.WebBempAuth.apiRequest(`/api/pendaftar/${currentApplicant.id_pendaftaran}/akun`, {
                        method: 'POST',
                    });

                    detailDialog.close();
                    if (staffSuccessText) {
                        staffSuccessText.textContent = `Akun staf ${currentApplicant.nim} berhasil dibuat. Password awal seragam wajib diganti saat login pertama.`;
                    }
                    staffSuccessDialog?.showModal();
                    await loadApplicants();
                } catch (error) {
                    showListMessage(error.message, true);
                } finally {
                    createAccountButton.disabled = false;
                }
            });
        }

        detailDialog.querySelector('[data-close-dialog]').addEventListener('click', () => {
            detailDialog.close();
        });

        detailForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            showListMessage('', false);

            if (!currentApplicant) {
                return;
            }

            const submitButton = detailForm.querySelector('[type="submit"]');
            submitButton.disabled = true;

            const status = detailForm.elements.status.value;
            const divisionValue = detailForm.elements.id_divisi_diterima.value;
            const catatan = detailForm.elements.catatan_seleksi.value.trim();

            const payload = {
                status,
                id_divisi_diterima: status === 'LOLOS' && divisionValue ? Number(divisionValue) : null,
                catatan_seleksi: catatan === '' ? null : catatan,
            };

            try {
                await window.WebBempAuth.apiRequest(`/api/pendaftar/${currentApplicant.id_pendaftaran}`, {
                    method: 'PATCH',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload),
                });

                detailDialog.close();
                showListMessage(`Pendaftar ${currentApplicant.nim} berhasil diperbarui.`, false);
                await loadApplicants();
            } catch (error) {
                showListMessage(error.message, true);
            } finally {
                submitButton.disabled = false;
            }
        });

        statusFilter.addEventListener('change', () => {
            showListMessage('', false);
            loadApplicants().catch((error) => showListMessage(error.message, true));
        });

        periodFilter?.addEventListener('change', () => {
            showListMessage('', false);
            loadApplicants().catch((error) => showListMessage(error.message, true));
        });

        divisionFilter?.addEventListener('change', () => {
            showListMessage('', false);
            loadApplicants().catch((error) => showListMessage(error.message, true));
        });

        searchInput.addEventListener('input', renderApplicants);

        loadDivisions();
        loadPeriods().catch((error) => showListMessage(error.message, true));
        loadApplicants().catch((error) => showListMessage(error.message, true));
    }

    initList();
    initForm();
})();
