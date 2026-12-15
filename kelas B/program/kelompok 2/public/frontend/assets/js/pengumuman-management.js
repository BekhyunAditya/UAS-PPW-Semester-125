(function () {
    if (!window.WebBempAuth) {
        return;
    }

    const statusLabels = {
        DRAFT: 'Draft',
        AKTIF: 'Aktif',
        ARSIP: 'Arsip',
    };
    const statusClasses = {
        DRAFT: 'blue',
        AKTIF: 'green',
        ARSIP: 'red',
    };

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
        if (!value) {
            return '';
        }

        const parts = jakartaParts(value);

        return parts ? `${parts.year}-${parts.month}-${parts.day}T${parts.hour}:${parts.minute}` : '';
    }

    function formatDate(value) {
        if (!value) {
            return '-';
        }

        return new Intl.DateTimeFormat('id-ID', {
            day: 'numeric',
            month: 'short',
            year: 'numeric',
            timeZone: 'Asia/Jakarta',
        }).format(new Date(value));
    }

    function createCell(text) {
        const cell = document.createElement('td');
        cell.textContent = text;

        return cell;
    }

    function kategoriLabel(announcement) {
        return announcement.kategori_label || announcement.kategori || '-';
    }

    function createStatusBadge(status) {
        const cell = document.createElement('td');
        const badge = document.createElement('span');

        badge.className = `staf-status ${statusClasses[status] || 'blue'}`;
        badge.textContent = statusLabels[status] || status || '-';
        cell.append(badge);

        return cell;
    }

    function initForm() {
        const form = document.getElementById('pengumuman-form');

        if (!form) {
            return;
        }

        const message = document.getElementById('pengumuman-form-message');
        const submitButton = document.getElementById('pengumuman-submit');
        const title = document.getElementById('pengumuman-form-title');
        const heading = document.getElementById('pengumuman-form-heading');
        const preview = document.getElementById('pengumuman-image-preview');
        const announcementId = new URLSearchParams(window.location.search).get('id');
        const isEditing = Boolean(announcementId);

        if (isEditing) {
            title.textContent = 'Ubah Pengumuman';
            heading.textContent = 'Ubah Pengumuman';
            submitButton.textContent = 'Simpan Perubahan';
            submitButton.disabled = true;
        }

        async function loadAnnouncement() {
            if (!isEditing) {
                return;
            }

            try {
                const result = await window.WebBempAuth.apiRequest(
                    `/api/pengumuman/dashboard/${encodeURIComponent(announcementId)}`,
                    { method: 'GET' },
                );
                const announcement = result.data;

                form.elements.judul.value = announcement.judul || '';
                form.elements.isi.value = announcement.isi || '';
                form.elements.kategori.value = announcement.kategori || '';
                form.elements.status.value = announcement.status || 'DRAFT';
                form.elements.visibilitas.value = announcement.visibilitas || 'INTERNAL';
                form.elements.tanggal_publikasi.value = toDateTimeLocalInput(announcement.tanggal_publikasi);

                if (announcement.gambar_url && preview) {
                    preview.src = announcement.gambar_url;
                    preview.hidden = false;
                }

                submitButton.disabled = false;
            } catch (error) {
                showMessage(message, error.message || 'Pengumuman tidak ditemukan.', true);
            }
        }

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            clearFieldErrors(form);
            showMessage(message, '', false);

            const formData = new FormData(form);

            if (!form.elements.gambar.files || form.elements.gambar.files.length === 0) {
                formData.delete('gambar');
            }

            if (isEditing) {
                formData.append('_method', 'PATCH');
            }

            const url = isEditing
                ? `/api/pengumuman/${encodeURIComponent(announcementId)}`
                : '/api/pengumuman';
            const previousText = submitButton.textContent;

            submitButton.disabled = true;
            submitButton.textContent = 'Menyimpan...';

            try {
                await window.WebBempAuth.apiRequest(url, {
                    method: 'POST',
                    body: formData,
                });

                window.location.assign(form.dataset.listUrl);
            } catch (error) {
                if (error.status === 422) {
                    showFieldErrors(form, error.errors || {});
                    showMessage(message, 'Periksa kembali isian pengumuman.', true);
                } else {
                    showMessage(message, error.message || 'Permintaan gagal. Silakan coba lagi.', true);
                }

                submitButton.disabled = false;
                submitButton.textContent = previousText;
            }
        });

        loadAnnouncement();
    }

    function initList() {
        const tableBody = document.getElementById('pengumuman-list');

        if (!tableBody) {
            return;
        }

        const message = document.getElementById('pengumuman-message');
        const searchInput = document.getElementById('pengumuman-search');
        const chips = document.querySelectorAll('[data-status-filter]');
        const formUrl = tableBody.dataset.formUrl;
        let announcements = [];
        let selectedStatus = '';

        function renderAnnouncements() {
            const query = searchInput.value.trim().toLocaleLowerCase('id-ID');

            const visible = announcements.filter((announcement) => {
                const matchesStatus = !selectedStatus || announcement.status === selectedStatus;
                const matchesQuery = `${announcement.judul} ${kategoriLabel(announcement)}`.toLocaleLowerCase('id-ID').includes(query);

                return matchesStatus && matchesQuery;
            });

            tableBody.replaceChildren();

            visible.forEach((announcement) => {
                const row = document.createElement('tr');
                const actionCell = document.createElement('td');
                const actions = document.createElement('div');

                actions.className = 'admin-actions';

                if (formUrl) {
                    const editLink = document.createElement('a');
                    editLink.className = 'staf-outline-btn';
                    editLink.href = `${formUrl}?id=${encodeURIComponent(announcement.id_pengumuman)}`;
                    editLink.textContent = 'Edit';
                    actions.append(editLink);
                }

                const deleteButton = document.createElement('button');
                deleteButton.type = 'button';
                deleteButton.className = 'staf-outline-btn';
                deleteButton.textContent = 'Hapus';
                deleteButton.addEventListener('click', () => deleteAnnouncement(announcement, deleteButton));
                actions.append(deleteButton);

                actionCell.append(actions);
                row.append(
                    createCell(announcement.judul),
                    createCell(kategoriLabel(announcement)),
                    createStatusBadge(announcement.status),
                    createCell(formatDate(announcement.tanggal_publikasi)),
                    actionCell,
                );
                tableBody.append(row);
            });

            if (visible.length === 0) {
                const row = document.createElement('tr');
                const cell = createCell('Tidak ada pengumuman yang cocok.');
                cell.colSpan = 5;
                row.append(cell);
                tableBody.append(row);
            }
        }

        async function loadAnnouncements() {
            tableBody.replaceChildren();
            const loadingRow = document.createElement('tr');
            const cell = createCell('Memuat pengumuman...');
            cell.colSpan = 5;
            loadingRow.append(cell);
            tableBody.append(loadingRow);

            const result = await window.WebBempAuth.apiRequest('/api/pengumuman/dashboard', { method: 'GET' });

            announcements = result.data || [];
            renderAnnouncements();
        }

        async function deleteAnnouncement(announcement, button) {
            if (!window.confirm(`Hapus pengumuman "${announcement.judul}"?`)) {
                return;
            }

            button.disabled = true;
            showMessage(message, '', false);

            try {
                await window.WebBempAuth.apiRequest(`/api/pengumuman/${announcement.id_pengumuman}`, {
                    method: 'DELETE',
                });

                showMessage(message, `Pengumuman "${announcement.judul}" berhasil dihapus.`, false);
                await loadAnnouncements();
            } catch (error) {
                showMessage(message, error.message, true);
                button.disabled = false;
            }
        }

        chips.forEach((chip) => {
            chip.addEventListener('click', () => {
                chips.forEach((item) => item.classList.remove('active'));
                chip.classList.add('active');
                selectedStatus = chip.dataset.statusFilter || '';
                renderAnnouncements();
            });
        });

        searchInput.addEventListener('input', renderAnnouncements);

        loadAnnouncements().catch((error) => showMessage(message, error.message, true));
    }

    function initMemberList() {
        const tableBody = document.getElementById('pengumuman-staf-list');

        if (!tableBody) {
            return;
        }

        const message = document.getElementById('pengumuman-staf-message');
        const searchInput = document.getElementById('pengumuman-staf-search');
        const dialog = document.getElementById('pengumuman-detail-dialog');
        const dialogForm = document.getElementById('pengumuman-detail-form');
        let announcements = [];

        function renderMemberAnnouncements() {
            const query = searchInput.value.trim().toLocaleLowerCase('id-ID');

            const visible = announcements.filter((announcement) => (
                `${announcement.judul} ${kategoriLabel(announcement)}`.toLocaleLowerCase('id-ID').includes(query)
            ));

            tableBody.replaceChildren();

            visible.forEach((announcement) => {
                const row = document.createElement('tr');
                const actionCell = document.createElement('td');
                const viewButton = document.createElement('button');

                viewButton.type = 'button';
                viewButton.className = 'staf-outline-btn';
                viewButton.textContent = 'Lihat';
                viewButton.addEventListener('click', () => openDetail(announcement));
                actionCell.append(viewButton);

                row.append(
                    createCell(announcement.judul),
                    createCell(kategoriLabel(announcement)),
                    createCell(formatDate(announcement.tanggal_publikasi)),
                    actionCell,
                );
                tableBody.append(row);
            });

            if (visible.length === 0) {
                const row = document.createElement('tr');
                const cell = createCell('Tidak ada pengumuman.');
                cell.colSpan = 4;
                row.append(cell);
                tableBody.append(row);
            }
        }

        function fillField(field, value) {
            if (!dialogForm) {
                return;
            }

            const target = dialogForm.querySelector(`[data-field="${field}"]`);

            if (target) {
                target.textContent = value === null || value === undefined || value === '' ? '-' : value;
            }
        }

        function openDetail(announcement) {
            document.getElementById('pengumuman-detail-title').textContent = announcement.judul;
            fillField('kategori', kategoriLabel(announcement));
            fillField('tanggal', formatDate(announcement.tanggal_publikasi));
            fillField('penulis', announcement.penulis);
            fillField('isi', announcement.isi);

            const image = dialogForm.querySelector('[data-field="gambar"]');

            if (image) {
                if (announcement.gambar_url) {
                    image.src = announcement.gambar_url;
                    image.hidden = false;
                } else {
                    image.hidden = true;
                    image.removeAttribute('src');
                }
            }

            dialog?.showModal();
        }

        dialogForm?.querySelector('[data-close-dialog]')?.addEventListener('click', () => {
            dialog.close();
        });

        searchInput.addEventListener('input', renderMemberAnnouncements);

        window.WebBempAuth.apiRequest('/api/pengumuman/dashboard', { method: 'GET' })
            .then((result) => {
                announcements = result.data || [];
                renderMemberAnnouncements();
            })
            .catch((error) => showMessage(message, error.message, true));
    }

    function initWidget() {
        const container = document.getElementById('staf-announcement-widget');

        if (!container) {
            return;
        }

        window.WebBempAuth.apiRequest('/api/pengumuman/dashboard', { method: 'GET' })
            .then((result) => {
                const latest = (result.data || []).slice(0, 3);
                container.replaceChildren();

                if (latest.length === 0) {
                    const empty = document.createElement('div');
                    empty.className = 'staf-announcement';
                    const span = document.createElement('span');
                    span.textContent = 'Belum ada pengumuman.';
                    empty.append(span);
                    container.append(empty);
                    return;
                }

                latest.forEach((announcement) => {
                    const item = document.createElement('div');
                    item.className = 'staf-announcement';

                    const title = document.createElement('span');
                    title.textContent = announcement.judul;

                    const date = document.createElement('span');
                    date.textContent = formatDate(announcement.tanggal_publikasi);

                    item.append(title, date);
                    container.append(item);
                });
            })
            .catch(() => {});
    }

    initList();
    initForm();
    initMemberList();
    initWidget();
})();
