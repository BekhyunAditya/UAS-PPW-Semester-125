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

                if (meeting.status !== 'TERJADWAL') {
                    showMessage(message, `Rapat ini sudah tidak dapat diubah karena statusnya ${meeting.status}.`, true);
                    form.querySelectorAll('input, select, textarea, button').forEach((element) => {
                        element.disabled = true;
                    });
                    return;
                }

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
        const sessionUrl = tableBody.dataset.sessionUrl;
        const recapUrl = tableBody.dataset.recapUrl;
        const closeSessionDialog = document.getElementById('close-session-dialog');
        const closeSessionForm = document.getElementById('close-session-form');
        const closeSessionText = document.getElementById('close-session-text');
        const closeSessionMessage = document.getElementById('close-session-message');
        const closeSessionSubmit = document.getElementById('close-session-submit');
        let pendingCloseMeeting = null;
        let meetings = [];
        let selectedStatus = '';

        const statusMeta = {
            TERJADWAL: { label: 'Terjadwal', className: 'yellow' },
            BERLANGSUNG: { label: 'Sedang Berlangsung', className: 'blue' },
            SELESAI: { label: 'Selesai', className: 'green' },
            DIBATALKAN: { label: 'Dibatalkan', className: 'red' },
        };

        const currentMonth = jakartaParts(new Date());

        if (currentMonth) {
            monthInput.value = `${currentMonth.year}-${currentMonth.month}`;
        }

        function createCell(text) {
            const cell = document.createElement('td');
            cell.textContent = text;

            return cell;
        }

        function createActionButton(text, className, onClick) {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = className;
            button.textContent = text;
            button.addEventListener('click', onClick);
            return button;
        }

        function createActionLink(text, href) {
            const link = document.createElement('a');
            link.className = 'staf-outline-btn';
            link.textContent = text;
            link.href = href;
            return link;
        }

        function renderMeetings() {
            const query = searchInput.value.trim().toLocaleLowerCase('id-ID');
            const visibleMeetings = meetings.filter((meeting) => {
                const matchesQuery = `${meeting.agenda} ${meeting.lokasi}`
                    .toLocaleLowerCase('id-ID')
                    .includes(query);
                const matchesStatus = !selectedStatus || meeting.status === selectedStatus;
                return matchesQuery && matchesStatus;
            });

            tableBody.replaceChildren();

            if (visibleMeetings.length === 0) {
                const row = document.createElement('tr');
                const cell = createCell('Tidak ada rapat pada bulan ini.');
                cell.colSpan = 5;
                row.append(cell);
                tableBody.append(row);

                return;
            }

            visibleMeetings.forEach((meeting) => {
                const row = document.createElement('tr');
                row.dataset.id = meeting.id_rapat;
                const actionCell = document.createElement('td');
                const actions = document.createElement('div');
                const statusCell = document.createElement('td');
                const statusBadge = document.createElement('span');
                const meta = statusMeta[meeting.status] || { label: meeting.status, className: '' };

                statusBadge.className = `staf-status ${meta.className}`.trim();
                statusBadge.textContent = meta.label;
                statusCell.append(statusBadge);

                if (meeting.status === 'TERJADWAL') {
                    actions.append(
                        createActionLink('Edit', `${formUrl}?id=${encodeURIComponent(meeting.id_rapat)}`),
                        createActionLink('Buka Sesi', `${sessionUrl}?rapat=${encodeURIComponent(meeting.id_rapat)}`),
                        createActionButton('Batalkan', 'staf-outline-btn', (event) => {
                            cancelMeeting(meeting, event.currentTarget);
                        }),
                        createActionButton('Hapus', 'staf-outline-btn', (event) => {
                            deleteMeeting(meeting, event.currentTarget);
                        }),
                    );
                } else if (meeting.status === 'BERLANGSUNG') {
                    actions.append(
                        createActionButton('Tutup Sesi', 'staf-outline-btn', (event) => {
                            closeSession(meeting, event.currentTarget);
                        }),
                        createActionLink('Rekap', `${recapUrl}?rapat=${encodeURIComponent(meeting.id_rapat)}`),
                    );
                } else if (meeting.status === 'SELESAI') {
                    actions.append(
                        createActionLink('Rekap', `${recapUrl}?rapat=${encodeURIComponent(meeting.id_rapat)}`),
                    );
                } else if (meeting.status === 'DIBATALKAN') {
                    actions.append(
                        createActionButton('Hapus', 'staf-outline-btn', (event) => {
                            deleteMeeting(meeting, event.currentTarget);
                        }),
                    );
                }

                actions.className = 'sekretaris-actions';
                actionCell.append(actions);
                row.append(
                    createCell(meeting.agenda),
                    createCell(formatDateTime(meeting.mulai)),
                    createCell(meeting.lokasi),
                    statusCell,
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
            loadingCell.colSpan = 5;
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

        async function cancelMeeting(meeting, button) {
            if (!window.confirm(`Batalkan rapat "${meeting.agenda}"? Rapat yang dibatalkan tidak dapat dibuka sesi absensinya.`)) {
                return;
            }

            showMessage(message, '', false);
            button.disabled = true;

            try {
                await window.WebBempAuth.apiRequest(
                    `/api/rapat/${encodeURIComponent(meeting.id_rapat)}`,
                    {
                        method: 'PATCH',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ status: 'DIBATALKAN' }),
                    },
                );

                await loadMeetings();
                showMessage(message, 'Rapat berhasil dibatalkan.', false);
            } catch (error) {
                showMessage(message, errorMessage(error), true);
                button.disabled = false;
            }
        }

        function closeSession(meeting) {
            pendingCloseMeeting = meeting;

            if (closeSessionText) {
                closeSessionText.textContent = `Tutup sesi absensi rapat "${meeting.agenda}"? Setelah ditutup, anggota tidak dapat lagi memasukkan kode.`;
            }

            showMessage(closeSessionMessage, '', false);
            closeSessionDialog?.showModal();
        }

        closeSessionForm?.querySelector('[data-close-dialog]')?.addEventListener('click', () => {
            closeSessionDialog.close();
        });

        closeSessionForm?.addEventListener('submit', async (event) => {
            event.preventDefault();

            if (!pendingCloseMeeting) {
                return;
            }

            const meeting = pendingCloseMeeting;

            showMessage(closeSessionMessage, '', false);
            closeSessionSubmit.disabled = true;

            try {
                await window.WebBempAuth.apiRequest(
                    `/api/rapat/${encodeURIComponent(meeting.id_rapat)}/absensi/tutup`,
                    { method: 'POST' },
                );

                closeSessionDialog.close();
                await loadMeetings();
                showMessage(message, 'Sesi absensi berhasil ditutup.', false);
            } catch (error) {
                showMessage(closeSessionMessage, errorMessage(error), true);
            } finally {
                closeSessionSubmit.disabled = false;
            }
        });

        document.querySelectorAll('[data-status-filter]').forEach((chip) => {
            chip.addEventListener('click', () => {
                selectedStatus = chip.dataset.statusFilter || '';
                document.querySelectorAll('[data-status-filter]').forEach((item) => {
                    item.classList.toggle('active', item === chip);
                });
                renderMeetings();
            });
        });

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
