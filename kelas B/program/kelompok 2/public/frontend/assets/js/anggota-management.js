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

    function initForm() {
        const form = document.getElementById('anggota-form');

        if (!form) {
            return;
        }

        const message = document.getElementById('anggota-form-message');
        const submitButton = document.getElementById('anggota-submit');
        const divisionSelect = form.elements.id_divisi;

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

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            clearFieldErrors(form);
            showMessage(message, '', false);

            const payload = {
                name: form.elements.name.value.trim(),
                nim: form.elements.nim.value.trim(),
                email: form.elements.email.value.trim(),
                no_whatsapp: form.elements.no_whatsapp.value.trim(),
                angkatan: form.elements.angkatan.value ? Number(form.elements.angkatan.value) : null,
                id_divisi: form.elements.id_divisi.value ? Number(form.elements.id_divisi.value) : null,
                jabatan: form.elements.jabatan.value || null,
            };
            const previousText = submitButton.textContent;

            submitButton.disabled = true;
            submitButton.textContent = 'Menyimpan...';

            try {
                const result = await window.WebBempAuth.apiRequest('/api/anggota', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload),
                });

                if (result.message) {
                    sessionStorage.setItem('anggota-created-message', result.message);
                }

                window.location.assign(form.dataset.listUrl);
            } catch (error) {
                if (error.status === 422) {
                    showFieldErrors(form, error.errors || {});
                    showMessage(message, 'Periksa kembali isian anggota.', true);
                } else {
                    showMessage(message, error.message || 'Permintaan gagal. Silakan coba lagi.', true);
                }

                submitButton.disabled = false;
                submitButton.textContent = previousText;
            }
        });

        loadDivisions();
    }

    function initList() {
        const tableBody = document.getElementById('member-list');

        if (!tableBody) {
            return;
        }

        const searchInput = document.getElementById('member-search');
        const message = document.getElementById('member-message');
        const chips = document.querySelectorAll('.staf-chip[data-status]');
        let members = [];
        let statusFilter = '';

        function createCell(text) {
            const cell = document.createElement('td');
            cell.textContent = text === null || text === undefined || text === '' ? '-' : text;

            return cell;
        }

        function createStatusCell(status) {
            const cell = document.createElement('td');
            const badge = document.createElement('span');
            badge.className = `staf-status ${status === 'AKTIF' ? 'green' : 'red'}`;
            badge.textContent = status === 'AKTIF' ? 'Aktif' : 'Nonaktif';
            cell.append(badge);

            return cell;
        }

        function renderMembers() {
            const query = (searchInput?.value || '').trim().toLocaleLowerCase('id-ID');

            const visible = members.filter((member) => {
                const matchesStatus = statusFilter === '' || member.status === statusFilter;
                const haystack = `${member.name} ${member.nim} ${member.jabatan || ''} ${member.divisi?.nama_divisi || ''}`
                    .toLocaleLowerCase('id-ID');

                return matchesStatus && haystack.includes(query);
            });

            tableBody.replaceChildren();

            visible.forEach((member) => {
                const row = document.createElement('tr');
                row.append(
                    createCell(member.name),
                    createCell(member.nim),
                    createCell(member.jabatan),
                    createCell(member.divisi?.nama_divisi),
                    createStatusCell(member.status),
                );
                tableBody.append(row);
            });

            if (visible.length === 0) {
                const row = document.createElement('tr');
                const cell = createCell('Tidak ada anggota yang cocok.');
                cell.colSpan = 5;
                row.append(cell);
                tableBody.append(row);
            }
        }

        async function loadMembers() {
            const result = await window.WebBempAuth.apiRequest('/api/anggota', { method: 'GET' });
            members = result.data || [];
            renderMembers();
        }

        chips.forEach((chip) => {
            chip.addEventListener('click', (event) => {
                event.preventDefault();
                statusFilter = chip.dataset.status || '';
                chips.forEach((item) => item.classList.toggle('active', item === chip));
                renderMembers();
            });
        });

        searchInput?.addEventListener('input', renderMembers);

        const createdMessage = sessionStorage.getItem('anggota-created-message');

        if (createdMessage) {
            sessionStorage.removeItem('anggota-created-message');
            showMessage(message, createdMessage, false);
        }

        loadMembers().catch((error) => showMessage(message, error.message, true));
    }

    initList();
    initForm();
})();
