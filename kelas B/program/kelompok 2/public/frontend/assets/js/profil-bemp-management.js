(function () {
    if (!window.WebBempAuth) {
        return;
    }

    const form = document.getElementById('profil-bemp-form');

    if (!form) {
        return;
    }

    const message = document.getElementById('profil-bemp-message');
    const submitButton = document.getElementById('profil-bemp-submit');
    const preview = document.getElementById('profil-bemp-image-preview');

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

    function fillPreview(url) {
        if (!preview || !url) {
            return;
        }

        preview.src = url;
        preview.hidden = false;
    }

    async function loadProfile() {
        try {
            const result = await window.WebBempAuth.apiRequest('/api/profil-bemp', { method: 'GET' });
            const profile = result.data;

            form.elements.nama_organisasi.value = profile.nama_organisasi || '';
            form.elements.deskripsi.value = profile.deskripsi || '';
            form.elements.visi.value = profile.visi || '';
            form.elements.misi.value = profile.misi || '';
            form.elements.email.value = profile.email || '';
            form.elements.alamat.value = profile.alamat || '';
            form.elements.instagram.value = profile.instagram || '';
            form.elements.tiktok.value = profile.tiktok || '';
            form.elements.youtube.value = profile.youtube || '';
            fillPreview(profile.gambar_url);
        } catch (error) {
            showMessage(error.message || 'Profil gagal dimuat.', true);
        }
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearFieldErrors();
        showMessage('', false);

        const formData = new FormData(form);
        formData.append('_method', 'PATCH');

        if (!form.elements.gambar.files || form.elements.gambar.files.length === 0) {
            formData.delete('gambar');
        }

        const previousText = submitButton.textContent;
        submitButton.disabled = true;
        submitButton.textContent = 'Menyimpan...';

        try {
            const result = await window.WebBempAuth.apiRequest('/api/profil-bemp', {
                method: 'POST',
                body: formData,
            });

            fillPreview(result.data?.gambar_url);
            form.elements.gambar.value = '';
            showMessage('Profil BEMP berhasil disimpan.', false);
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
