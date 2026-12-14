(function () {
    if (!window.WebBempAuth) {
        return;
    }

    const timeZone = 'Asia/Jakarta';
    const dateTimeFormatter = new Intl.DateTimeFormat('id-ID', {
        timeZone,
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        hourCycle: 'h23',
    });

    function jakartaParts(value) {
        const date = value instanceof Date ? value : new Date(value);

        if (Number.isNaN(date.getTime())) {
            return null;
        }

        const parts = {};

        new Intl.DateTimeFormat('en-CA', {
            timeZone,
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

    function formatDateTime(value) {
        const date = value instanceof Date ? value : new Date(value);

        return Number.isNaN(date.getTime()) ? '-' : dateTimeFormatter.format(date);
    }

    function toDateInput(value) {
        const parts = jakartaParts(value);

        return parts ? `${parts.year}-${parts.month}-${parts.day}` : '';
    }

    function toTimeInput(value) {
        const parts = jakartaParts(value);

        return parts ? `${parts.hour}:${parts.minute}` : '';
    }

    function showMessage(element, text, isError) {
        if (!element) {
            return;
        }

        element.textContent = text;
        element.hidden = !text;
        element.classList.toggle('is-error', Boolean(isError));
    }

    function errorMessage(error) {
        if (error.status === 403) {
            return 'Anda tidak memiliki akses untuk mengelola rapat.';
        }

        return error.message || 'Permintaan gagal. Silakan coba lagi.';
    }

    function clearFieldErrors(form) {
        form.querySelectorAll('[data-error-for]').forEach((element) => {
            element.textContent = '';
            element.hidden = true;
        });
    }

    function showFieldErrors(form, errors) {
        const targets = {
            mulai: 'jam_mulai',
            selesai: 'jam_selesai',
        };

        Object.entries(errors).forEach(([field, messages]) => {
            const target = form.querySelector(`[data-error-for="${targets[field] || field}"]`);

            if (!target) {
                return;
            }

            target.textContent = Array.isArray(messages) ? messages[0] : String(messages);
            target.hidden = false;
        });
    }

    function initForm() {
        const form = document.getElementById('rapat-form');

        if (!form) {
            return;
        }

        const message = document.getElementById('rapat-form-message');
        const submitButton = document.getElementById('rapat-submit');
        const title = document.getElementById('rapat-form-title');
        const heading = document.getElementById('rapat-form-heading');
        const divisionSelect = document.getElementById('rapat-divisi');
        const meetingId = new URLSearchParams(window.location.search).get('id');
        const isEditing = Boolean(meetingId);

        if (isEditing) {
            title.textContent = 'Ubah Rapat';
            heading.textContent = 'Ubah Rapat';
            submitButton.textContent = 'Simpan Perubahan';
            submitButton.disabled = true;
        }

        async function loadDivisions() {
            try {
                const result = await window.WebBempAuth.apiRequest('/api/divisi', { method: 'GET' });

                (result.data || []).forEach((division) => {
                    const option = new Option(division.nama_divisi, division.id_divisi);
                    divisionSelect.append(option);
                });
            } catch (error) {
                showMessage(message, errorMessage(error), true);
            }
        }

        async function loadMeeting() {
            if (!isEditing) {
                return;
            }

            try {
                const result = await window.WebBempAuth.apiRequest(
                    `/api/rapat/${encodeURIComponent(meetingId)}`,
                    { method: 'GET' },
                );
                const meeting = result.data;

                form.elements.agenda.value = meeting.agenda || '';
                form.elements.lokasi.value = meeting.lokasi || '';
                form.elements.tanggal.value = toDateInput(meeting.mulai);
                form.elements.jam_mulai.value = toTimeInput(meeting.mulai);
                form.elements.jam_selesai.value = toTimeInput(meeting.selesai);
                form.elements.deskripsi.value = meeting.deskripsi || '';

                if (meeting.id_divisi != null) {
                    form.elements.id_divisi.value = String(meeting.id_divisi);
                }

                submitButton.disabled = false;
            } catch (error) {
                showMessage(message, errorMessage(error), true);
            }
        }

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            clearFieldErrors(form);
            showMessage(message, '', false);

            const tanggal = form.elements.tanggal.value;
            const jamMulai = form.elements.jam_mulai.value;
            const jamSelesai = form.elements.jam_selesai.value;
            const description = form.elements.deskripsi.value.trim();
            const division = form.elements.id_divisi.value;
            const payload = {
                agenda: form.elements.agenda.value.trim(),
                lokasi: form.elements.lokasi.value.trim(),
                mulai: `${tanggal} ${jamMulai}:00`,
                selesai: `${tanggal} ${jamSelesai}:00`,
                deskripsi: description || null,
                id_divisi: division ? Number(division) : null,
            };
            const url = isEditing
                ? `/api/rapat/${encodeURIComponent(meetingId)}`
                : '/api/rapat';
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
                    showMessage(message, 'Periksa kembali isian rapat.', true);
                } else {
                    showMessage(message, errorMessage(error), true);
                }

                submitButton.disabled = false;
                submitButton.textContent = previousText;
            }
        });

        loadDivisions().then(loadMeeting);
    }

    function initList() {
        const tableBody = document.getElementById('rapat-list');

        if (!tableBody) {
            return;
        }

        const message = document.getElementById('rapat-list-message');
        const monthInput = document.getElementById('rapat-month');
        const searchInput = document.getElementById('rapat-search');
        const formUrl = tableBody.dataset.formUrl;
        let meetings = [];

        const currentMonth = jakartaParts(new Date());

        if (currentMonth) {
            monthInput.value = `${currentMonth.year}-${currentMonth.month}`;
        }

        function createCell(text) {
            const cell = document.createElement('td');
            cell.textContent = text;

            return cell;
        }

        function renderMeetings() {
            const query = searchInput.value.trim().toLocaleLowerCase('id-ID');
            const visibleMeetings = meetings.filter((meeting) => {
                return `${meeting.agenda} ${meeting.lokasi}`
                    .toLocaleLowerCase('id-ID')
                    .includes(query);
            });

            tableBody.replaceChildren();

            if (visibleMeetings.length === 0) {
                const row = document.createElement('tr');
                const cell = createCell('Tidak ada rapat pada bulan ini.');
                cell.colSpan = 4;
                row.append(cell);
                tableBody.append(row);

                return;
            }

            visibleMeetings.forEach((meeting) => {
                const row = document.createElement('tr');
                row.dataset.id = meeting.id_rapat;
                const actionCell = document.createElement('td');
                const actions = document.createElement('div');
                const editLink = document.createElement('a');
                const deleteButton = document.createElement('button');

                editLink.className = 'staf-outline-btn';
                editLink.textContent = 'Edit';
                editLink.href = `${formUrl}?id=${encodeURIComponent(meeting.id_rapat)}`;

                deleteButton.type = 'button';
                deleteButton.className = 'staf-outline-btn';
                deleteButton.textContent = 'Hapus';
                deleteButton.addEventListener('click', () => {
                    deleteMeeting(meeting, deleteButton);
                });

                actions.className = 'sekretaris-actions';
                actions.append(editLink, deleteButton);
                actionCell.append(actions);
                row.append(
                    createCell(meeting.agenda),
                    createCell(formatDateTime(meeting.mulai)),
                    createCell(meeting.lokasi),
                    actionCell,
                );
                tableBody.append(row);
            });
        }

        async function loadMeetings() {
            showMessage(message, '', false);
            tableBody.replaceChildren();

            const loadingRow = document.createElement('tr');
            const loadingCell = createCell('Memuat rapat...');
            loadingCell.colSpan = 4;
            loadingRow.append(loadingCell);
            tableBody.append(loadingRow);

            try {
                const result = await window.WebBempAuth.apiRequest(
                    `/api/rapat?bulan=${encodeURIComponent(monthInput.value)}`,
                    { method: 'GET' },
                );

                meetings = result.data || [];
                renderMeetings();
            } catch (error) {
                tableBody.replaceChildren();
                showMessage(message, errorMessage(error), true);
            }
        }

        async function deleteMeeting(meeting, button) {
            if (!window.confirm(`Hapus rapat "${meeting.agenda}"?`)) {
                return;
            }

            showMessage(message, '', false);
            button.disabled = true;

            try {
                await window.WebBempAuth.apiRequest(
                    `/api/rapat/${encodeURIComponent(meeting.id_rapat)}`,
                    { method: 'DELETE' },
                );

                await loadMeetings();
                showMessage(message, 'Rapat berhasil dihapus.', false);
            } catch (error) {
                showMessage(
                    message,
                    error.status === 409
                        ? 'Rapat sudah punya absensi, tandai batal saja.'
                        : errorMessage(error),
                    true,
                );
                button.disabled = false;
            }
        }

        monthInput.addEventListener('change', loadMeetings);
        searchInput.addEventListener('input', renderMeetings);
        loadMeetings();
    }

    document.addEventListener('DOMContentLoaded', () => {
        if (document.getElementById('rapat-form')) {
            initForm();
        } else if (document.getElementById('rapat-list')) {
            initList();
        }
    });
})();
