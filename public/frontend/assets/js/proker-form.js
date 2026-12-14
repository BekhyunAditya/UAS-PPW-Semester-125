(() => {
    const form = document.getElementById('program-kerja-form');
    if (!form) {
        return;
    }

    const { apiRequest } = window.WebBempAuth;
    const pesan = document.getElementById('proker-form-pesan');
    const simpan = form.querySelector('[type="submit"]');
    const fieldErrors = form.querySelectorAll('[data-error-for]');
    const id = new URLSearchParams(window.location.search).get('id');
    const alamat = id ? `/api/proker/${encodeURIComponent(id)}` : '/api/proker';

    function aturTeks(elemen, teks) {
        if (elemen) {
            elemen.textContent = teks;
        }
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        simpan?.toggleAttribute('disabled', true);
        aturTeks(pesan, 'Menyimpan program kerja...');
        fieldErrors.forEach((target) => {
            target.hidden = true;
            form.elements[target.dataset.errorFor]?.removeAttribute('aria-invalid');
        });

        const data = new FormData(form);
        if (!form.elements.gambar?.files?.length) {
            data.delete('gambar');
        }
        if (id) {
            // Kirim multipart sebagai POST agar PHP membaca gambar saat PATCH.
            data.set('_method', 'PATCH');
        }

        try {
            await apiRequest(alamat, { method: 'POST', body: data });
            window.location.assign(form.dataset.listUrl);
        } catch (error) {
            aturTeks(pesan, error.message);
            fieldErrors.forEach((target) => {
                const field = target.dataset.errorFor;
                const detail = error.errors?.[field]?.[0];
                if (detail) {
                    target.textContent = detail;
                    target.hidden = false;
                    form.elements[field]?.setAttribute('aria-invalid', 'true');
                }
            });
            simpan?.toggleAttribute('disabled', false);
        }
    });

    if (!id) {
        simpan?.toggleAttribute('disabled', false);
        return;
    }

    document.title = 'Ubah Program Kerja | BEMP Ilmu Komputer';
    aturTeks(document.getElementById('proker-form-judul'), 'Ubah Program Kerja');
    aturTeks(document.getElementById('proker-form-jejak'), 'Ubah Program Kerja');
    aturTeks(simpan, 'Simpan Perubahan');
    aturTeks(pesan, 'Memuat program kerja...');

    apiRequest(alamat).then(({ data }) => {
        for (const field of ['judul', 'ringkasan', 'deskripsi', 'kategori', 'status', 'tanggal_pelaksanaan']) {
            const input = form.elements[field];
            if (input) {
                input.value = data[field] ?? '';
            }
        }

        const gambar = document.getElementById('proker-gambar-saat-ini');
        if (gambar && data.gambar_url) {
            gambar.src = data.gambar_url;
            gambar.hidden = false;
        }

        aturTeks(pesan, '');
        simpan?.toggleAttribute('disabled', false);
    }).catch((error) => {
        aturTeks(pesan, error.message);
    });
})();
