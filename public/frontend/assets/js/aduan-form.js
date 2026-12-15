(() => {
    const form = document.getElementById('feedbackForm');

    if (!form) {
        return;
    }

    const info = document.getElementById('aduan-form-info');
    const tombol = form.querySelector('[type="submit"]');
    const pesanField = form.querySelectorAll('[data-aduan-error]');
    const resultDialog = document.getElementById('aduan-result-dialog');
    const resultTitle = document.getElementById('aduan-result-title');
    const resultText = document.getElementById('aduan-result-text');
    const resultClose = document.getElementById('aduan-result-close');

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

    function readCookie(name) {
        const cookie = document.cookie
            .split('; ')
            .find((value) => value.startsWith(`${name}=`));

        return cookie ? decodeURIComponent(cookie.substring(name.length + 1)) : null;
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        tombol.disabled = true;
        info.textContent = '';

        for (const pesan of pesanField) {
            pesan.textContent = '';
            pesan.hidden = true;
            const field = form.elements[pesan.dataset.aduanError];
            field?.removeAttribute('aria-invalid');
        }

        try {
            const csrfResponse = await fetch('/sanctum/csrf-cookie', {
                credentials: 'same-origin',
            });

            if (!csrfResponse.ok) {
                throw new Error('Tidak dapat menyiapkan perlindungan keamanan. Muat ulang halaman.');
            }

            const csrfToken = readCookie('XSRF-TOKEN');

            if (!csrfToken) {
                throw new Error('Token keamanan tidak ditemukan. Muat ulang halaman.');
            }

            const response = await fetch(form.getAttribute('action'), {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-XSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify(Object.fromEntries(new FormData(form))),
            });

            if (response.status === 429) {
                info.textContent = 'Terlalu banyak kiriman, coba lagi sebentar.';
                openResultModal('Gagal Mengirim', info.textContent);
                return;
            }

            const data = await response.json().catch(() => ({}));
            info.textContent = data.message || 'Aduan gagal dikirim.';

            if (response.status === 201) {
                openResultModal('Aduan Berhasil Terkirim', data.message || 'Aduan berhasil dikirim. Terima kasih atas masukan Anda.');
                form.reset();
                return;
            }

            if (response.status === 422) {
                const validationMessages = Object.values(data.errors || {}).flat();

                for (const pesan of pesanField) {
                    const field = pesan.dataset.aduanError;
                    const error = data.errors?.[field]?.[0];

                    if (error) {
                        pesan.textContent = error;
                        pesan.hidden = false;
                        form.elements[field]?.setAttribute('aria-invalid', 'true');
                    }
                }

                openResultModal(
                    'Periksa Kembali Isian Anda',
                    validationMessages.join(' ') || 'Ada isian yang belum benar. Silakan periksa kembali.',
                );
                return;
            }

            openResultModal('Gagal Mengirim', info.textContent);
        } catch {
            info.textContent = 'Aduan gagal dikirim. Coba lagi sebentar.';
            openResultModal('Gagal Mengirim', info.textContent);
        } finally {
            tombol.disabled = false;
        }
    });
})();
