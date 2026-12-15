(function () {
    if (!window.WebBempAuth) {
        return;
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

    function initials(name) {
        return (name || '?')
            .trim()
            .split(/\s+/)
            .slice(0, 2)
            .map((part) => part.charAt(0).toUpperCase())
            .join('') || '?';
    }

    function initForm() {
        const form = document.getElementById('struktur-form');

        if (!form) {
            return;
        }

        const message = document.getElementById('struktur-form-message');
        const submitButton = document.getElementById('struktur-submit');
        const title = document.getElementById('struktur-form-title');
        const heading = document.getElementById('struktur-form-heading');
        const preview = document.getElementById('struktur-image-preview');
        const strukturId = new URLSearchParams(window.location.search).get('id');
        const isEditing = Boolean(strukturId);

        if (isEditing) {
            title.textContent = 'Ubah Jabatan';
            heading.textContent = 'Ubah Jabatan';
            submitButton.textContent = 'Simpan Perubahan';
            submitButton.disabled = true;
        }

        async function loadStruktur() {
            if (!isEditing) {
                return;
            }

            try {
                const result = await window.WebBempAuth.apiRequest(
                    `/api/struktur/dashboard/${encodeURIComponent(strukturId)}`,
                    { method: 'GET' },
                );
                const item = result.data;

                form.elements.nama.value = item.nama || '';
                form.elements.jabatan.value = item.jabatan || '';
                form.elements.urutan.value = item.urutan ?? 0;

                if (item.foto_url && preview) {
                    preview.src = item.foto_url;
                    preview.hidden = false;
                }

                submitButton.disabled = false;
            } catch (error) {
                showMessage(message, error.message || 'Data struktur tidak ditemukan.', true);
            }
        }

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            clearFieldErrors(form);
            showMessage(message, '', false);

            const formData = new FormData(form);

            if (!form.elements.foto.files || form.elements.foto.files.length === 0) {
                formData.delete('foto');
            }

            if (isEditing) {
                formData.append('_method', 'PATCH');
            }

            const url = isEditing
                ? `/api/struktur/${encodeURIComponent(strukturId)}`
                : '/api/struktur';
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
                    showMessage(message, 'Periksa kembali isian struktur.', true);
                } else {
                    showMessage(message, error.message || 'Permintaan gagal. Silakan coba lagi.', true);
                }

                submitButton.disabled = false;
                submitButton.textContent = previousText;
            }
        });

        loadStruktur();
    }

    function initList() {
        const tableBody = document.getElementById('struktur-list');

        if (!tableBody) {
            return;
        }

        const message = document.getElementById('struktur-message');
        const formUrl = tableBody.dataset.formUrl;
        const deleteDialog = document.getElementById('struktur-delete-dialog');
        const deleteForm = document.getElementById('struktur-delete-form');
        const deleteText = document.getElementById('struktur-delete-text');
        const deleteMessage = document.getElementById('struktur-delete-message');
        const deleteSubmit = document.getElementById('struktur-delete-submit');
        let pendingDelete = null;

        function createCell(text) {
            const cell = document.createElement('td');
            cell.textContent = text === null || text === undefined || text === '' ? '-' : text;

            return cell;
        }

        function createPhotoCell(item) {
            const cell = document.createElement('td');

            if (item.foto_url) {
                const image = document.createElement('img');
                image.src = item.foto_url;
                image.alt = item.nama || '';
                image.className = 'sekretaris-foto';
                image.style.objectFit = 'cover';
                cell.append(image);
            } else {
                const span = document.createElement('span');
                span.className = 'sekretaris-foto';
                span.textContent = initials(item.nama);
                span.style.display = 'inline-flex';
                span.style.alignItems = 'center';
                span.style.justifyContent = 'center';
                span.style.fontSize = '9px';
                span.style.fontWeight = '700';
                span.style.color = '#315653';
                cell.append(span);
            }

            return cell;
        }

        function renderStruktur(items) {
            tableBody.replaceChildren();

            if (!items || items.length === 0) {
                const row = document.createElement('tr');
                const cell = createCell('Belum ada struktur organisasi.');
                cell.colSpan = 5;
                row.append(cell);
                tableBody.append(row);
                return;
            }

            items.forEach((item) => {
                const row = document.createElement('tr');
                const actionCell = document.createElement('td');
                const actions = document.createElement('div');

                actions.className = 'admin-actions';

                if (formUrl) {
                    const editLink = document.createElement('a');
                    editLink.className = 'staf-outline-btn';
                    editLink.href = `${formUrl}?id=${encodeURIComponent(item.id_struktur)}`;
                    editLink.textContent = 'Edit';
                    actions.append(editLink);
                }

                const deleteButton = document.createElement('button');
                deleteButton.type = 'button';
                deleteButton.className = 'staf-outline-btn';
                deleteButton.textContent = 'Hapus';
                deleteButton.addEventListener('click', () => openDeleteDialog(item));
                actions.append(deleteButton);

                actionCell.append(actions);
                row.append(
                    createPhotoCell(item),
                    createCell(item.nama),
                    createCell(item.jabatan),
                    createCell(item.urutan),
                    actionCell,
                );
                tableBody.append(row);
            });
        }

        async function loadStruktur() {
            tableBody.replaceChildren();
            const row = document.createElement('tr');
            const cell = createCell('Memuat struktur...');
            cell.colSpan = 5;
            row.append(cell);
            tableBody.append(row);

            const result = await window.WebBempAuth.apiRequest('/api/struktur/dashboard', { method: 'GET' });
            renderStruktur(result.data || []);
        }

        function openDeleteDialog(item) {
            pendingDelete = item;
            deleteText.textContent = `Hapus ${item.nama} (${item.jabatan}) dari struktur organisasi?`;
            showMessage(deleteMessage, '', false);
            deleteDialog.showModal();
        }

        deleteForm?.querySelector('[data-close-dialog]')?.addEventListener('click', () => {
            deleteDialog.close();
        });

        deleteForm?.addEventListener('submit', async (event) => {
            event.preventDefault();

            if (!pendingDelete) {
                return;
            }

            deleteSubmit.disabled = true;
            showMessage(deleteMessage, '', false);

            try {
                await window.WebBempAuth.apiRequest(
                    `/api/struktur/${encodeURIComponent(pendingDelete.id_struktur)}`,
                    { method: 'DELETE' },
                );

                deleteDialog.close();
                showMessage(message, `Jabatan ${pendingDelete.nama} berhasil dihapus.`, false);
                await loadStruktur();
            } catch (error) {
                showMessage(deleteMessage, error.message, true);
            } finally {
                deleteSubmit.disabled = false;
            }
        });

        loadStruktur().catch((error) => showMessage(message, error.message, true));
    }

    initList();
    initForm();
})();
