(function () {
    if (!window.WebBempAuth) {
        return;
    }

    const roleLabels = {
        STAFF: 'Staf',
        SEKRETARIS: 'Sekretaris',
        BENDAHARA: 'Bendahara',
        ADMIN: 'Admin',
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

    function initForm() {
        const form = document.getElementById('akun-form');

        if (!form) {
            return;
        }

        const message = document.getElementById('akun-form-message');
        const submitButton = document.getElementById('akun-submit');
        const title = document.getElementById('akun-form-title');
        const heading = document.getElementById('akun-form-heading');
        const divisionSelect = form.elements.id_divisi;
        const accountId = new URLSearchParams(window.location.search).get('id');
        const isEditing = Boolean(accountId);

        if (isEditing) {
            title.textContent = 'Ubah Akun';
            heading.textContent = 'Ubah Akun';
            submitButton.textContent = 'Simpan Perubahan';
            submitButton.disabled = true;

            ['akun-nim-group', 'akun-password-group', 'akun-password-confirmation-group'].forEach((id) => {
                const group = document.getElementById(id);
                if (group) {
                    group.hidden = true;
                }
            });

            form.elements.nim.required = false;
            form.elements.password.required = false;
            form.elements.password_confirmation.required = false;

            const statusGroup = document.getElementById('akun-status-group');
            if (statusGroup) {
                statusGroup.hidden = false;
            }
        }

        async function loadDivisions() {
            try {
                const result = await window.WebBempAuth.apiRequest('/api/divisi', { method: 'GET' });

                (result.data || []).forEach((division) => {
                    divisionSelect.append(new Option(division.nama_divisi, division.id_divisi));
                });
            } catch (error) {
                showMessage(message, error.message, true);
            }
        }

        async function loadAccount() {
            if (!isEditing) {
                return;
            }

            try {
                const result = await window.WebBempAuth.apiRequest(
                    `/api/akun/${encodeURIComponent(accountId)}`,
                    { method: 'GET' },
                );
                const account = result.data;

                form.elements.name.value = account.name || '';
                form.elements.email.value = account.email || '';
                form.elements.role.value = account.role || '';
                form.elements.status.value = account.status || 'AKTIF';
                form.elements.jabatan.value = account.jabatan || '';
                form.elements.no_whatsapp.value = account.no_whatsapp || '';
                form.elements.angkatan.value = account.angkatan ?? '';

                if (account.id_divisi != null) {
                    divisionSelect.value = String(account.id_divisi);
                }

                submitButton.disabled = false;
            } catch (error) {
                showMessage(message, error.message, true);
            }
        }

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            clearFieldErrors(form);
            showMessage(message, '', false);

            const divisionValue = form.elements.id_divisi.value;
            const jabatan = form.elements.jabatan.value.trim();
            const whatsapp = form.elements.no_whatsapp.value.trim();
            const angkatan = form.elements.angkatan.value;

            const payload = isEditing
                ? {
                    name: form.elements.name.value.trim(),
                    email: form.elements.email.value.trim(),
                    role: form.elements.role.value,
                    status: form.elements.status.value,
                    jabatan: jabatan || null,
                    id_divisi: divisionValue ? Number(divisionValue) : null,
                    no_whatsapp: whatsapp || null,
                    angkatan: angkatan ? Number(angkatan) : null,
                }
                : {
                    name: form.elements.name.value.trim(),
                    nim: form.elements.nim.value.trim(),
                    email: form.elements.email.value.trim(),
                    password: form.elements.password.value,
                    password_confirmation: form.elements.password_confirmation.value,
                    role: form.elements.role.value,
                    jabatan: jabatan || null,
                    id_divisi: divisionValue ? Number(divisionValue) : null,
                    no_whatsapp: whatsapp || null,
                    angkatan: angkatan ? Number(angkatan) : null,
                };

            const url = isEditing
                ? `/api/akun/${encodeURIComponent(accountId)}`
                : '/api/akun';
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
                    showMessage(message, 'Periksa kembali isian akun.', true);
                } else {
                    showMessage(message, error.message || 'Permintaan gagal. Silakan coba lagi.', true);
                }

                submitButton.disabled = false;
                submitButton.textContent = previousText;
            }
        });

        loadDivisions().then(loadAccount);
    }

    function initList() {
        const tableBody = document.getElementById('account-list');

        if (!tableBody) {
            return;
        }

        const roleFilter = document.getElementById('account-role-filter');
        const statusFilter = document.getElementById('account-status-filter');
        const searchInput = document.getElementById('account-search');
        const message = document.getElementById('account-message');
        const statusDialog = document.getElementById('account-status-dialog');
        const statusForm = document.getElementById('account-status-form');
        const statusDialogMessage = document.getElementById('account-status-message');
        const statusDialogTitle = document.getElementById('account-status-title');
        const statusDialogText = document.getElementById('account-status-text');
        const statusSubmitButton = document.getElementById('account-status-submit');
        const formUrl = tableBody.dataset.formUrl;
        let accounts = [];
        let pendingStatusAccount = null;
        let pendingNextStatus = null;

        function createCell(text) {
            const cell = document.createElement('td');
            cell.textContent = text;

            return cell;
        }

        function renderAccounts() {
            const query = searchInput.value.trim().toLocaleLowerCase('id-ID');

            const visibleAccounts = accounts.filter((account) => (
                `${account.name} ${account.nim}`.toLocaleLowerCase('id-ID').includes(query)
            ));

            tableBody.replaceChildren();

            visibleAccounts.forEach((account) => {
                const row = document.createElement('tr');
                const actionCell = document.createElement('td');
                const actions = document.createElement('div');

                actions.className = 'admin-actions';

                if (formUrl) {
                    const editLink = document.createElement('a');
                    editLink.className = 'staf-outline-btn';
                    editLink.href = `${formUrl}?id=${encodeURIComponent(account.id)}`;
                    editLink.textContent = 'Edit';
                    actions.append(editLink);
                }

                const toggleButton = document.createElement('button');
                toggleButton.type = 'button';
                toggleButton.className = 'staf-outline-btn';
                toggleButton.textContent = account.status === 'AKTIF' ? 'Nonaktifkan' : 'Aktifkan';
                toggleButton.addEventListener('click', () => openStatusDialog(account));
                actions.append(toggleButton);

                actionCell.append(actions);
                row.append(
                    createCell(account.nim),
                    createCell(account.name),
                    createCell(roleLabels[account.role] || account.role || '-'),
                    createCell(account.status === 'AKTIF' ? 'Aktif' : 'Nonaktif'),
                    actionCell,
                );
                tableBody.append(row);
            });

            if (visibleAccounts.length === 0) {
                const row = document.createElement('tr');
                const cell = createCell('Tidak ada akun yang cocok.');
                cell.colSpan = 5;
                row.append(cell);
                tableBody.append(row);
            }
        }

        async function loadAccounts() {
            tableBody.replaceChildren();

            const params = new URLSearchParams();

            if (roleFilter?.value) {
                params.set('role', roleFilter.value);
            }

            if (statusFilter?.value) {
                params.set('status', statusFilter.value);
            }

            const queryString = params.toString();
            const query = queryString ? `?${queryString}` : '';
            const result = await window.WebBempAuth.apiRequest(`/api/akun${query}`, { method: 'GET' });

            accounts = result.data || [];
            accounts.sort((a, b) => Number(a.status !== 'AKTIF') - Number(b.status !== 'AKTIF'));
            renderAccounts();
        }

        function openStatusDialog(account) {
            pendingStatusAccount = account;
            pendingNextStatus = account.status === 'AKTIF' ? 'NONAKTIF' : 'AKTIF';

            statusDialogTitle.textContent = pendingNextStatus === 'NONAKTIF' ? 'Nonaktifkan Akun' : 'Aktifkan Akun';
            statusDialogText.textContent = pendingNextStatus === 'NONAKTIF'
                ? `Nonaktifkan akun ${account.name} (${account.nim})? Akun ini tidak dapat login setelah dinonaktifkan.`
                : `Aktifkan kembali akun ${account.name} (${account.nim})? Akun ini dapat login setelah diaktifkan.`;
            statusSubmitButton.textContent = pendingNextStatus === 'NONAKTIF' ? 'Ya, Nonaktifkan' : 'Ya, Aktifkan';

            showMessage(statusDialogMessage, '', false);
            statusDialog.showModal();
        }

        statusForm?.querySelector('[data-close-dialog]')?.addEventListener('click', () => {
            statusDialog.close();
        });

        statusForm?.addEventListener('submit', async (event) => {
            event.preventDefault();

            if (!pendingStatusAccount || !pendingNextStatus) {
                return;
            }

            const account = pendingStatusAccount;
            const nextStatus = pendingNextStatus;

            statusSubmitButton.disabled = true;
            showMessage(statusDialogMessage, '', false);

            try {
                await window.WebBempAuth.apiRequest(`/api/akun/${account.id}`, {
                    method: 'PATCH',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ status: nextStatus }),
                });

                statusDialog.close();
                showMessage(
                    message,
                    nextStatus === 'NONAKTIF'
                        ? `Akun ${account.nim} telah dinonaktifkan.`
                        : `Akun ${account.nim} telah diaktifkan kembali.`,
                    false,
                );
                await loadAccounts();
            } catch (error) {
                showMessage(statusDialogMessage, error.message, true);
            } finally {
                statusSubmitButton.disabled = false;
            }
        });

        roleFilter?.addEventListener('change', () => {
            showMessage(message, '', false);
            loadAccounts().catch((error) => showMessage(message, error.message, true));
        });

        statusFilter?.addEventListener('change', () => {
            showMessage(message, '', false);
            loadAccounts().catch((error) => showMessage(message, error.message, true));
        });

        searchInput.addEventListener('input', renderAccounts);

        loadAccounts().catch((error) => showMessage(message, error.message, true));
    }

    initList();
    initForm();
})();
