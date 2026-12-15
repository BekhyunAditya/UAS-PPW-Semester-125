(function () {
    if (!window.WebBempAuth) {
        return;
    }

    const panel = document.getElementById('aduan-panel');

    if (!panel) {
        return;
    }

    const info = document.getElementById('aduan-admin-info');
    const kategori = document.getElementById('aduan-kategori');
    const filterStatus = document.getElementById('aduan-status-filter');
    const searchInput = document.getElementById('aduan-search');
    const tabel = document.getElementById('aduan-rows');
    const editor = document.getElementById('aduan-editor');
    const form = document.getElementById('aduan-editor-form');
    const infoEditor = document.getElementById('aduan-editor-info');
    const batal = document.getElementById('aduan-editor-cancel');
    const simpan = form.querySelector('[type="submit"]');
    const resultDialog = document.getElementById('aduan-admin-result-dialog');
    const resultText = document.getElementById('aduan-admin-result-text');
    const resultClose = document.getElementById('aduan-admin-result-close');

    resultClose?.addEventListener('click', () => {
        resultDialog?.close();
    });
    const tanggal = new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeZone: 'Asia/Jakarta' });
    const labelStatus = { masuk: 'Masuk', diproses: 'Diproses', selesai: 'Selesai' };
    let aduanDipilih;
    let daftarAduan = [];
    let nomorPermintaan = 0;

    function showInfo(element, text, isError) {
        element.textContent = text;
        element.hidden = !text;
        element.classList.toggle('is-error', Boolean(isError));
    }

    function fillField(field, value) {
        const target = form.querySelector(`[data-field="${field}"]`);

        if (target) {
            target.textContent = value === null || value === undefined || value === '' ? '-' : value;
        }
    }

    async function mintaAduan(path = '', options = {}) {
        const result = await window.WebBempAuth.apiRequest('/api/aduan' + path, {
            ...options,
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                ...(options.headers || {}),
            },
        });

        return result.data;
    }

    function renderAduan(daftar) {
        const query = (searchInput?.value || '').trim().toLocaleLowerCase('id-ID');
        const terlihat = daftar.filter((aduan) => (
            `${aduan.nama || ''} ${aduan.pesan || ''} ${aduan.subjek || ''}`.toLocaleLowerCase('id-ID').includes(query)
        ));

        tabel.replaceChildren();

        if (terlihat.length === 0) {
            const baris = tabel.insertRow();
            const sel = baris.insertCell();
            sel.colSpan = 6;
            sel.textContent = 'Belum ada aduan.';
            return;
        }

        for (const aduan of terlihat) {
            const baris = tabel.insertRow();
            const nilai = [
                aduan.created_at ? tanggal.format(new Date(aduan.created_at)) : '-',
                aduan.kategori,
                aduan.nama || 'Anonim',
                aduan.pesan,
                labelStatus[aduan.status] || aduan.status,
            ];

            for (const kolom of nilai) {
                baris.insertCell().textContent = kolom;
            }

            const selAksi = baris.insertCell();
            const edit = document.createElement('button');
            edit.type = 'button';
            edit.className = 'staf-outline-btn';
            edit.textContent = 'Edit';
            edit.addEventListener('click', () => {
                aduanDipilih = aduan;
                fillField('nama', aduan.nama || 'Anonim');
                fillField('kategori', aduan.kategori);
                fillField('pesan', aduan.pesan);
                form.elements.status.value = aduan.status;
                form.elements.tanggapan.value = aduan.tanggapan ?? '';
                showInfo(infoEditor, '', false);
                editor.showModal();
            });
            selAksi.append(edit);
        }
    }

    async function muatAduan(pesanSukses = '') {
        const permintaan = ++nomorPermintaan;
        const filter = new URLSearchParams();
        const kategoriAktif = kategori.querySelector('[aria-pressed="true"]')?.dataset.kategori;

        if (kategoriAktif) {
            filter.set('kategori', kategoriAktif);
        }

        if (filterStatus.value) {
            filter.set('status', filterStatus.value);
        }

        showInfo(info, 'Memuat aduan...', false);
        tabel.replaceChildren();

        try {
            const daftar = await mintaAduan(filter.size ? '?' + filter : '');

            if (permintaan !== nomorPermintaan || !daftar) {
                return;
            }

            daftarAduan = daftar;
            panel.hidden = false;
            showInfo(info, [pesanSukses, daftar.length ? '' : 'Belum ada aduan.'].filter(Boolean).join(' '), false);
            renderAduan(daftarAduan);
        } catch (error) {
            if (permintaan === nomorPermintaan) {
                showInfo(info, error.message || 'Gagal memuat aduan.', true);
            }
        }
    }

    kategori.addEventListener('click', (event) => {
        const tombol = event.target.closest('[data-kategori]');

        if (!tombol) {
            return;
        }

        for (const pilihan of kategori.querySelectorAll('[data-kategori]')) {
            pilihan.classList.toggle('active', pilihan === tombol);
            pilihan.setAttribute('aria-pressed', pilihan === tombol);
        }

        muatAduan();
    });

    filterStatus.addEventListener('change', () => muatAduan());
    searchInput?.addEventListener('input', () => renderAduan(daftarAduan));

    batal.addEventListener('click', () => editor.close());
    editor.addEventListener('cancel', (event) => {
        if (simpan.disabled) {
            event.preventDefault();
        }
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        simpan.disabled = true;
        batal.disabled = true;
        showInfo(infoEditor, '', false);

        const data = { status: form.elements.status.value };
        const tanggapan = form.elements.tanggapan.value.trim();

        if (tanggapan !== (aduanDipilih.tanggapan ?? '')) {
            data.tanggapan = tanggapan;
        }

        try {
            const hasil = await mintaAduan('/' + aduanDipilih.id_kritik_saran, {
                method: 'PATCH',
                body: JSON.stringify(data),
            });

            if (hasil) {
                editor.close();
                if (resultText) {
                    resultText.textContent = 'Aduan berhasil diperbarui.';
                }
                resultDialog?.showModal();
                await muatAduan();
            }
        } catch (error) {
            showInfo(infoEditor, error.message || 'Gagal memperbarui aduan.', true);
        } finally {
            simpan.disabled = false;
            batal.disabled = false;
        }
    });

    muatAduan();
})();
