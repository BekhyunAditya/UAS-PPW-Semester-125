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

    const statusMeta = {
        TERJADWAL: { label: 'Terjadwal', className: 'yellow' },
        BERLANGSUNG: { label: 'Sedang Berlangsung', className: 'blue' },
        SELESAI: { label: 'Selesai', className: 'green' },
        DIBATALKAN: { label: 'Dibatalkan', className: 'red' },
    };

    function jakartaMonth(value) {
        const date = value instanceof Date ? value : new Date(value);
        if (Number.isNaN(date.getTime())) return '';
        const parts = {};
        new Intl.DateTimeFormat('en-CA', {
            timeZone, year: 'numeric', month: '2-digit',
        }).formatToParts(date).forEach((part) => { parts[part.type] = part.value; });
        return `${parts.year}-${parts.month}`;
    }

    function formatDateTime(value) {
        if (!value) return '-';
        const date = value instanceof Date ? value : new Date(value);
        return Number.isNaN(date.getTime()) ? '-' : dateTimeFormatter.format(date);
    }

    function showMessage(element, text, isError) {
        if (!element) return;
        element.textContent = text;
        element.hidden = !text;
        element.classList.toggle('is-error', Boolean(isError));
    }

    function errorMessage(error) {
        if (error.status === 403) {
            return 'Anda tidak memiliki akses untuk aksi ini.';
        }
        if (error.errors && error.errors.kode_absensi) {
            return error.errors.kode_absensi[0];
        }
        return error.message || 'Permintaan gagal. Silakan coba lagi.';
    }

    function createCell(text) {
        const cell = document.createElement('td');
        cell.textContent = text;
        return cell;
    }

    function currentMonth() {
        return jakartaMonth(new Date());
    }

    function initSessionForm() {
        const form = document.getElementById('sesi-form');
        if (!form) return;

        const message = document.getElementById('sesi-message');
        const monthInput = document.getElementById('sesi-month');
        const select = document.getElementById('sesi-rapat');
        const submit = document.getElementById('sesi-submit');
        const modal = document.getElementById('sesi-code-modal');
        const codeValue = document.getElementById('sesi-code-value');
        const codeMessage = document.getElementById('sesi-code-message');
        const copyButton = document.getElementById('sesi-code-copy');
        const closeButton = document.getElementById('sesi-code-close');
        const preselectedId = new URLSearchParams(window.location.search).get('rapat');

        monthInput.value = currentMonth();

        function addMeetingOption(meeting) {
            const option = document.createElement('option');
            option.value = meeting.id_rapat;
            option.textContent = `${meeting.agenda} — ${formatDateTime(meeting.mulai)} (${meeting.lokasi})`;
            select.append(option);
            return option;
        }

        async function loadMeetings() {
            showMessage(message, '', false);
            select.replaceChildren();
            const placeholder = document.createElement('option');
            placeholder.value = '';
            placeholder.disabled = true;
            placeholder.selected = true;
            placeholder.textContent = 'Memuat rapat terjadwal...';
            select.append(placeholder);

            try {
                const result = await window.WebBempAuth.apiRequest(
                    `/api/rapat?bulan=${encodeURIComponent(monthInput.value || currentMonth())}`,
                    { method: 'GET' },
                );

                (result.data || [])
                    .filter((meeting) => meeting.status === 'TERJADWAL')
                    .forEach(addMeetingOption);

                if (preselectedId) {
                    const match = (result.data || []).find(
                        (meeting) => String(meeting.id_rapat) === String(preselectedId),
                    );

                    if (match && match.status === 'TERJADWAL') {
                        select.value = String(match.id_rapat);
                    } else if (match) {
                        showMessage(message, `Rapat "${match.agenda}" tidak dapat dibuka sesinya karena statusnya ${match.status}.`, true);
                    } else {
                        const detail = await window.WebBempAuth.apiRequest(
                            `/api/rapat/${encodeURIComponent(preselectedId)}`,
                            { method: 'GET' },
                        );
                        if (detail.data && detail.data.status === 'TERJADWAL') {
                            addMeetingOption(detail.data);
                            select.value = String(detail.data.id_rapat);
                        } else if (detail.data) {
                            showMessage(message, `Rapat "${detail.data.agenda}" tidak dapat dibuka sesinya karena statusnya ${detail.data.status}.`, true);
                        }
                    }
                }
            } catch (error) {
                showMessage(message, errorMessage(error), true);
            }
        }

        function closeModal(clearCode) {
            modal.classList.remove('show');
            modal.setAttribute('aria-hidden', 'true');
            if (clearCode) {
                codeValue.textContent = '';
            }
        }

        copyButton.addEventListener('click', async () => {
            const code = codeValue.textContent;
            if (!code) return;
            try {
                await navigator.clipboard.writeText(code);
                showMessage(codeMessage, 'Kode absensi berhasil disalin.', false);
            } catch {
                showMessage(codeMessage, 'Penyalinan otomatis gagal. Salin kode secara manual sebelum menutup modal.', true);
            }
        });

        closeButton.addEventListener('click', () => closeModal(true));
        modal.addEventListener('click', (event) => {
            if (event.target === modal) closeModal(true);
        });

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const meetingId = select.value;
            if (!meetingId) {
                showMessage(message, 'Pilih rapat terlebih dahulu.', true);
                return;
            }

            showMessage(message, '', false);
            submit.disabled = true;
            const previousText = submit.textContent;
            submit.textContent = 'Membuka sesi...';

            try {
                const result = await window.WebBempAuth.apiRequest(
                    `/api/rapat/${encodeURIComponent(meetingId)}/absensi/buka`,
                    { method: 'POST' },
                );

                const code = result.kode_absensi || '';
                if (!code) {
                    throw new Error('Kode absensi tidak diterima dari server. Hubungi admin.');
                }

                codeValue.textContent = code;
                showMessage(codeMessage, '', false);
                modal.classList.add('show');
                modal.setAttribute('aria-hidden', 'false');
                select.disabled = true;
                submit.textContent = 'Sesi Sudah Dibuka';
            } catch (error) {
                showMessage(message, errorMessage(error), true);
                submit.disabled = false;
                submit.textContent = previousText;
            }
        });

        monthInput.addEventListener('change', loadMeetings);
        loadMeetings();
    }

    function initSchedule() {
        const list = document.getElementById('jadwal-list');
        if (!list) return;

        const message = document.getElementById('jadwal-message');
        const monthInput = document.getElementById('jadwal-month');
        const searchInput = document.getElementById('jadwal-search');
        const form = document.getElementById('absensi-form');
        const codeInput = document.getElementById('absensi-kode');
        const submit = document.getElementById('absensi-submit');
        const resultDialog = document.getElementById('absensi-result-dialog');
        const resultTitle = document.getElementById('absensi-result-title');
        const resultText = document.getElementById('absensi-result-text');
        const resultClose = document.getElementById('absensi-result-close');
        let meetings = [];
        let filter = 'mendatang';

        function openResultModal(title, text) {
            if (!resultDialog) {
                return;
            }

            resultTitle.textContent = title;
            resultText.textContent = text;
            resultDialog.showModal();
        }

        resultClose?.addEventListener('click', () => {
            resultDialog?.close();
        });

        monthInput.value = currentMonth();

        function matchesFilter(meeting) {
            if (filter === 'semua') return true;
            if (filter === 'mendatang') {
                return meeting.status === 'TERJADWAL' || meeting.status === 'BERLANGSUNG';
            }
            return meeting.status === 'SELESAI' || meeting.status === 'DIBATALKAN';
        }

        function renderMeetings() {
            const query = searchInput.value.trim().toLocaleLowerCase('id-ID');
            const visible = meetings.filter((meeting) => {
                return matchesFilter(meeting)
                    && `${meeting.agenda} ${meeting.lokasi}`.toLocaleLowerCase('id-ID').includes(query);
            });

            list.replaceChildren();

            if (visible.length === 0) {
                const row = document.createElement('tr');
                const cell = createCell('Tidak ada rapat pada bulan ini.');
                cell.colSpan = 4;
                row.append(cell);
                list.append(row);
                return;
            }

            visible.forEach((meeting) => {
                const row = document.createElement('tr');
                const meta = statusMeta[meeting.status] || { label: meeting.status, className: '' };
                const badge = document.createElement('span');
                badge.className = `staf-status ${meta.className}`.trim();
                badge.textContent = meta.label;
                const statusCell = document.createElement('td');
                statusCell.append(badge);

                row.append(
                    createCell(meeting.agenda),
                    createCell(formatDateTime(meeting.mulai)),
                    createCell(meeting.lokasi),
                    statusCell,
                );
                list.append(row);
            });
        }

        async function loadMeetings() {
            showMessage(message, '', false);
            list.replaceChildren();
            const row = document.createElement('tr');
            const cell = createCell('Memuat rapat...');
            cell.colSpan = 4;
            row.append(cell);
            list.append(row);

            try {
                const result = await window.WebBempAuth.apiRequest(
                    `/api/rapat?bulan=${encodeURIComponent(monthInput.value || currentMonth())}`,
                    { method: 'GET' },
                );
                meetings = result.data || [];
                renderMeetings();
            } catch (error) {
                list.replaceChildren();
                showMessage(message, errorMessage(error), true);
            }
        }

        document.querySelectorAll('[data-jadwal-filter]').forEach((chip) => {
            chip.addEventListener('click', () => {
                filter = chip.dataset.jadwalFilter || 'semua';
                document.querySelectorAll('[data-jadwal-filter]').forEach((item) => {
                    item.classList.toggle('active', item === chip);
                });
                renderMeetings();
            });
        });

        monthInput.addEventListener('change', loadMeetings);
        searchInput.addEventListener('input', renderMeetings);

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const kode = codeInput.value.trim().toUpperCase();
            if (kode.length !== 6) {
                showMessage(message, 'Kode absensi harus 6 karakter.', true);
                return;
            }

            showMessage(message, '', false);
            submit.disabled = true;
            const previousText = submit.textContent;
            submit.textContent = 'Memeriksa...';

            try {
                const result = await window.WebBempAuth.apiRequest('/api/absensi', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ kode_absensi: kode }),
                });

                const agenda = result.data && result.data.agenda_rapat;
                showMessage(message, agenda
                    ? `Absensi tercatat untuk rapat "${agenda}".`
                    : 'Absensi berhasil tercatat.', false);
                openResultModal('Absensi Berhasil', agenda
                    ? `Absensi Anda untuk rapat "${agenda}" berhasil tercatat. Terima kasih.`
                    : 'Absensi Anda berhasil tercatat. Terima kasih.');
                codeInput.value = '';
                await loadMeetings();
            } catch (error) {
                openResultModal('Absensi Gagal', errorMessage(error));
                showMessage(message, errorMessage(error), true);
            } finally {
                submit.disabled = false;
                submit.textContent = previousText;
            }
        });

        loadMeetings();
    }

    function initRecap() {
        const detailSection = document.getElementById('absensi-detail');
        if (!detailSection) return;

        const message = document.getElementById('absensi-message');
        const emptyState = document.getElementById('absensi-empty');
        const detailTitle = document.getElementById('absensi-detail-title');
        const summary = document.getElementById('absensi-summary');
        const rowsBody = document.getElementById('absensi-rows');
        const belumBody = document.getElementById('absensi-belum-rows');
        const dialog = document.getElementById('absensi-manual-dialog');
        const dialogForm = document.getElementById('absensi-manual-form');
        const dialogMessage = document.getElementById('absensi-manual-message');
        const dialogSubmit = document.getElementById('absensi-manual-submit');
        const preselectedId = new URLSearchParams(window.location.search).get('rapat');
        let currentRapatId = null;
        let currentStatus = null;
        let pendingManual = null;

        function fillDialogField(field, value) {
            const target = dialogForm?.querySelector(`[data-field="${field}"]`);

            if (target) {
                target.textContent = value === null || value === undefined || value === '' ? '-' : value;
            }
        }

        dialogForm?.querySelector('[data-close-dialog]')?.addEventListener('click', () => {
            dialog.close();
        });

        dialogForm?.addEventListener('submit', async (event) => {
            event.preventDefault();

            if (!pendingManual) {
                return;
            }

            showMessage(dialogMessage, '', false);
            dialogSubmit.disabled = true;

            try {
                await window.WebBempAuth.apiRequest(
                    `/api/rapat/${encodeURIComponent(currentRapatId)}/absensi/manual`,
                    {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(pendingManual),
                    },
                );
                dialog.close();
                showMessage(message, 'Kehadiran manual berhasil disimpan.', false);
                await openDetail(currentRapatId, true);
            } catch (error) {
                showMessage(dialogMessage, errorMessage(error), true);
            } finally {
                dialogSubmit.disabled = false;
            }
        });

        function manualControls(userId, presetStatus, isClosed, memberName) {
            const wrap = document.createElement('div');
            wrap.className = 'absensi-manual-controls';

            const select = document.createElement('select');
            select.setAttribute('aria-label', 'Status manual');
            ['IZIN', 'ALPA'].forEach((status) => {
                const option = document.createElement('option');
                option.value = status;
                option.textContent = status;
                if (status === presetStatus) option.selected = true;
                select.append(option);
            });

            const note = document.createElement('input');
            note.type = 'text';
            note.maxLength = 255;
            note.placeholder = 'Keterangan (opsional)';
            note.setAttribute('aria-label', 'Keterangan manual');

            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'staf-outline-btn';
            button.textContent = 'Tandai';
            button.disabled = !isClosed;
            button.addEventListener('click', () => {
                pendingManual = {
                    id_user: Number(userId),
                    status: select.value,
                    keterangan: note.value.trim() || null,
                };

                fillDialogField('nama', memberName || userId);
                fillDialogField('status', select.value);
                fillDialogField('keterangan', note.value.trim() || '-');
                showMessage(dialogMessage, '', false);
                dialog.showModal();
            });

            wrap.append(select, note, button);
            return wrap;
        }

        async function openDetail(rapatId, skipScroll) {
            try {
                const result = await window.WebBempAuth.apiRequest(
                    `/api/rapat/${encodeURIComponent(rapatId)}/absensi`,
                    { method: 'GET' },
                );

                const data = result.data;
                currentRapatId = data.rapat.id_rapat;
                currentStatus = data.rapat.status;
                const isClosed = currentStatus === 'SELESAI';

                detailTitle.textContent = `Rekap: ${data.rapat.agenda}`;
                summary.textContent = isClosed
                    ? `Total anggota aktif ${data.ringkasan.total_aktif}. Hadir ${data.ringkasan.hadir}, izin ${data.ringkasan.izin}, alpa ${data.ringkasan.alpa}, belum ${data.ringkasan.belum}. Anggota IZIN/ALPA dapat diubah, HADIR tidak dapat diubah manual.`
                    : `Sesi masih berlangsung. Total anggota aktif ${data.ringkasan.total_aktif}. Hadir ${data.ringkasan.hadir}, izin ${data.ringkasan.izin}, alpa ${data.ringkasan.alpa}, belum ${data.ringkasan.belum}. Penandaan manual tersedia setelah sesi ditutup.`;

                rowsBody.replaceChildren();
                if (!data.absensi || data.absensi.length === 0) {
                    const row = document.createElement('tr');
                    const cell = createCell('Belum ada absensi tercatat.');
                    cell.colSpan = 5;
                    row.append(cell);
                    rowsBody.append(row);
                } else {
                    data.absensi.forEach((attendance) => {
                        const row = document.createElement('tr');
                        const manualCell = document.createElement('td');

                        if (attendance.status === 'IZIN' || attendance.status === 'ALPA') {
                            manualCell.append(manualControls(attendance.id_user, attendance.status, isClosed, attendance.nama_user));
                        } else {
                            manualCell.textContent = '-';
                        }

                        row.append(
                            createCell(attendance.nama_user || attendance.id_user),
                            createCell(attendance.status),
                            createCell(formatDateTime(attendance.waktu_absen)),
                            createCell(attendance.keterangan || '-'),
                            manualCell,
                        );
                        rowsBody.append(row);
                    });
                }

                belumBody.replaceChildren();
                if (!data.belum_mengisi || data.belum_mengisi.length === 0) {
                    const row = document.createElement('tr');
                    const cell = createCell('Semua anggota aktif sudah memiliki absensi.');
                    cell.colSpan = 2;
                    row.append(cell);
                    belumBody.append(row);
                } else {
                    data.belum_mengisi.forEach((member) => {
                        const row = document.createElement('tr');
                        const manualCell = document.createElement('td');
                        manualCell.append(manualControls(member.id, 'ALPA', isClosed, member.name));
                        row.append(createCell(member.name || member.id), manualCell);
                        belumBody.append(row);
                    });
                }

                if (emptyState) {
                    emptyState.hidden = true;
                }

                detailSection.hidden = false;
                if (!skipScroll) {
                    detailSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            } catch (error) {
                showMessage(message, errorMessage(error), true);
            }
        }

        if (preselectedId) {
            openDetail(preselectedId);
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        if (document.getElementById('sesi-form')) {
            initSessionForm();
        } else if (document.getElementById('jadwal-list')) {
            initSchedule();
        } else if (document.getElementById('absensi-detail')) {
            initRecap();
        }
    });
})();
