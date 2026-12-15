(function () {
    if (!window.WebBempAuth) {
        return;
    }

    const form = document.getElementById('profil-form');

    if (!form) {
        return;
    }

    const message = document.getElementById('profil-message');
    const submitButton = document.getElementById('profil-submit');
    const cardName = document.getElementById('profil-card-name');
    const cardJabatan = document.getElementById('profil-card-jabatan');

    function showMessage(text, isError) {
        message.textContent = text;
        message.hidden = !text;
        message.classList.toggle('is-error', Boolean(isError));
    }

    function clearFieldErrors() {
        form.querySelectorAll('[data-error-for]').forEach((element) => {
            element.textContent = '';
            element.hidden = true;
        });
    }

    function showFieldErrors(errors) {
        Object.entries(errors).forEach(([field, messages]) => {
            const target = form.querySelector(`[data-error-for="${field}"]`);

            if (!target) {
                return;
            }

            target.textContent = Array.isArray(messages) ? messages[0] : String(messages);
            target.hidden = false;
        });
    }

    function fillProfile(user, divisions) {
        form.elements.name.value = user.name || '';
        form.elements.email.value = user.email || '';
        form.elements.no_whatsapp.value = user.no_whatsapp || '';
        form.elements.angkatan.value = user.angkatan ?? '';
        document.getElementById('profil-nim').value = user.nim || '';
        document.getElementById('profil-jabatan').value = user.jabatan || '-';

        const division = (divisions || []).find((item) => item.id_divisi === user.id_divisi);
        document.getElementById('profil-divisi').value = division?.nama_divisi || '-';

        if (cardName) {
            cardName.textContent = user.name || '-';
        }

        if (cardJabatan) {
            cardJabatan.textContent = user.jabatan || 'Staf BEMP';
        }
    }

    async function loadProfile() {
        try {
            const [meResult, divisionsResult] = await Promise.all([
                window.WebBempAuth.apiRequest('/api/me', { method: 'GET' }),
                window.WebBempAuth.apiRequest('/api/divisi', { method: 'GET' }).catch(() => ({ data: [] })),
            ]);

            fillProfile(meResult.data, divisionsResult.data || []);
        } catch (error) {
            showMessage(error.message || 'Profil gagal dimuat.', true);
        }
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearFieldErrors();
        showMessage('', false);

        const whatsapp = form.elements.no_whatsapp.value.trim();
        const angkatan = form.elements.angkatan.value;
        const payload = {
            name: form.elements.name.value.trim(),
            email: form.elements.email.value.trim(),
            no_whatsapp: whatsapp || null,
            angkatan: angkatan ? Number(angkatan) : null,
        };
        const previousText = submitButton.textContent;

        submitButton.disabled = true;
        submitButton.textContent = 'Menyimpan...';

        try {
            const result = await window.WebBempAuth.apiRequest('/api/me', {
                method: 'PATCH',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload),
            });

            if (cardName) {
                cardName.textContent = result.data?.name || payload.name;
            }

            showMessage('Profil berhasil diperbarui.', false);
        } catch (error) {
            if (error.status === 422) {
                showFieldErrors(error.errors || {});
                showMessage('Periksa kembali isian profil.', true);
            } else {
                showMessage(error.message || 'Permintaan gagal. Silakan coba lagi.', true);
            }
        } finally {
            submitButton.disabled = false;
            submitButton.textContent = previousText;
        }
    });

    loadProfile();
})();
