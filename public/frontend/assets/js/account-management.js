(function () {
    const tableBody = document.getElementById('account-list');
    const roleFilter = document.getElementById('account-role-filter');
    const searchInput = document.getElementById('account-search');
    const message = document.getElementById('account-message');
    const createDialog = document.getElementById('create-account-dialog');
    const createForm = document.getElementById('create-account-form');
    const createButton = document.getElementById('create-account-button');

    if (!tableBody || !window.WebBempAuth) {
        return;
    }

    const roles = ['STAFF', 'SEKRETARIS', 'BENDAHARA', 'ADMIN'];
    const roleLabels = {
        STAFF: 'Staf',
        SEKRETARIS: 'Sekretaris',
        BENDAHARA: 'Bendahara',
        ADMIN: 'Admin',
    };
    let accounts = [];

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

    function createRoleSelect(account) {
        const select = document.createElement('select');
        select.className = 'account-role-select';
        select.setAttribute('aria-label', `Role ${account.name}`);

        roles.forEach((role) => {
            const option = document.createElement('option');
            option.value = role;
            option.textContent = roleLabels[role];
            option.selected = role === account.role;
            select.append(option);
        });

        return select;
    }

    function renderAccounts() {
        const role = roleFilter.value;
        const query = searchInput.value.trim().toLocaleLowerCase('id-ID');

        const visibleAccounts = accounts.filter((account) => {
            const matchesRole = !role || account.role === role;
            const matchesQuery = `${account.name} ${account.nim}`.toLocaleLowerCase('id-ID').includes(query);

            return matchesRole && matchesQuery;
        });

        tableBody.replaceChildren();

        visibleAccounts.forEach((account) => {
            const row = document.createElement('tr');
            const roleCell = document.createElement('td');
            const statusCell = document.createElement('td');
            const actionCell = document.createElement('td');
            const roleSelect = createRoleSelect(account);
            const statusSelect = document.createElement('select');
            const saveButton = document.createElement('button');
            const actions = document.createElement('div');
            const activeOption = new Option('Aktif', 'AKTIF', account.status === 'AKTIF', account.status === 'AKTIF');
            const inactiveOption = new Option('Nonaktif', 'NONAKTIF', account.status === 'NONAKTIF', account.status === 'NONAKTIF');

            roleCell.append(roleSelect);
            statusSelect.className = 'account-status-select';
            statusSelect.setAttribute('aria-label', `Status ${account.name}`);
            statusSelect.append(activeOption, inactiveOption);
            statusCell.append(statusSelect);

            saveButton.type = 'button';
            saveButton.className = 'staf-outline-btn';
            saveButton.textContent = 'Simpan';
            saveButton.addEventListener('click', () => {
                updateAccount(account, roleSelect.value, statusSelect.value, saveButton);
            });

            actions.className = 'admin-actions';
            actions.append(saveButton);
            actionCell.append(actions);
            row.append(
                createCell(account.nim),
                createCell(account.name),
                roleCell,
                statusCell,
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

        const query = roleFilter.value
            ? `?role=${encodeURIComponent(roleFilter.value)}`
            : '';
        const result = await window.WebBempAuth.apiRequest(`/api/akun${query}`, { method: 'GET' });

        accounts = result.data || [];
        renderAccounts();
    }

    async function updateAccount(account, role, status, button) {
        button.disabled = true;
        showMessage('', false);

        try {
            await window.WebBempAuth.apiRequest(`/api/akun/${account.id}`, {
                method: 'PATCH',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ role, status }),
            });

            showMessage(`Akun ${account.nim} berhasil diperbarui.`, false);
            await loadAccounts();
        } catch (error) {
            showMessage(error.message, true);
            button.disabled = false;
        }
    }

    createButton.addEventListener('click', () => createDialog.showModal());

    createDialog.querySelector('[data-close-dialog]').addEventListener('click', () => {
        createDialog.close();
    });

    createForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        showMessage('', false);

        const submitButton = createForm.querySelector('[type="submit"]');
        submitButton.disabled = true;

        const formData = new FormData(createForm);
        const payload = Object.fromEntries(formData.entries());
        delete payload.password_confirmation;

        if (formData.get('password') !== formData.get('password_confirmation')) {
            showMessage('Konfirmasi password tidak sama.', true);
            submitButton.disabled = false;

            return;
        }

        try {
            const result = await window.WebBempAuth.apiRequest('/api/akun', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload),
            });

            createDialog.close();
            createForm.reset();
            showMessage(`Akun ${result.data.nim} berhasil dibuat.`, false);
            await loadAccounts();
        } catch (error) {
            showMessage(error.message, true);
        } finally {
            submitButton.disabled = false;
        }
    });

    roleFilter.addEventListener('change', () => {
        showMessage('', false);
        loadAccounts().catch((error) => showMessage(error.message, true));
    });

    searchInput.addEventListener('input', renderAccounts);

    loadAccounts().catch((error) => showMessage(error.message, true));
})();
