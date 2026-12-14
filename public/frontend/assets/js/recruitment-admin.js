(function () {
    const tableBody = document.getElementById('applicant-list');
    const statusFilter = document.getElementById('applicant-status-filter');
    const searchInput = document.getElementById('applicant-search');
    const message = document.getElementById('applicant-message');
    const summaryTotal = document.getElementById('applicant-summary-total');
    const summarySeleksi = document.getElementById('applicant-summary-seleksi');
    const summaryWawancara = document.getElementById('applicant-summary-wawancara');
    const detailDialog = document.getElementById('applicant-detail-dialog');
    const detailForm = document.getElementById('applicant-detail-form');

    if (!tableBody || !window.WebBempAuth) {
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
    };

    let applicants = [];
    let divisions = [];
    let currentApplicant = null;

    function showMessage(text, isError) {
        message.textContent = text;
        message.hidden = !text;
        message.classList.toggle('is-error', Boolean(isError));
    }

    function createCell(text) {
        const cell = document.createElement('td');
        cell.textContent = text;

        return cell;
    }

    function createStatusBadge(status) {
        const cell = document.createElement('td');
        const badge = document.createElement('span');
        badge.className = `staf-status ${statusClasses[status] || 'blue'}`;
        badge.textContent = statusLabels[status] || status;
        cell.append(badge);

        return cell;
    }

    function divisionName(division) {
        return division ? division.nama_divisi : '-';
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
        fillDetailField('berkas_cv', applicant.berkas_cv);
        fillDetailField('berkas_krs', applicant.berkas_krs);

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
        });
    }

    async function loadApplicants() {
        tableBody.replaceChildren();
        const loadingRow = document.createElement('tr');
        const loadingCell = createCell('Memuat pendaftar...');
        loadingCell.colSpan = 6;
        loadingRow.append(loadingCell);
        tableBody.append(loadingRow);

        const query = statusFilter.value
            ? `?status=${encodeURIComponent(statusFilter.value)}`
            : '';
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
            showMessage(error.message, true);
        }
    }

    detailDialog.querySelector('[data-close-dialog]').addEventListener('click', () => {
        detailDialog.close();
    });

    detailForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        showMessage('', false);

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
            showMessage(`Pendaftar ${currentApplicant.nim} berhasil diperbarui.`, false);
            await loadApplicants();
        } catch (error) {
            showMessage(error.message, true);
        } finally {
            submitButton.disabled = false;
        }
    });

    statusFilter.addEventListener('change', () => {
        showMessage('', false);
        loadApplicants().catch((error) => showMessage(error.message, true));
    });

    searchInput.addEventListener('input', renderApplicants);

    loadDivisions();
    loadApplicants().catch((error) => showMessage(error.message, true));
})();
