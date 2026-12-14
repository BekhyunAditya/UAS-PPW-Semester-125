(() => {
    const tabel = document.getElementById('proker-admin-baris');
    if (!tabel) {
        return;
    }

    const { apiRequest } = window.WebBempAuth;
    const pesan = document.getElementById('proker-admin-pesan');
    const filter = document.querySelectorAll('#proker-admin-kategori [data-kategori]');
    const cari = document.getElementById('proker-admin-cari');
    const tanggal = new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeZone: 'UTC' });
    let program;
    let kategori = '';

    function tampilkan() {
        if (!program) {
            return;
        }

        const kata = cari.value.trim().toLowerCase();
        const terlihat = program.filter((item) => (
            (!kategori || item.kategori === kategori) && item.judul.toLowerCase().includes(kata)
        ));
        tabel.replaceChildren();

        if (!terlihat.length) {
            const sel = tabel.insertRow().insertCell();
            sel.colSpan = 6;
            sel.textContent = 'Tidak ada program kerja.';
        }

        for (const item of terlihat) {
            const baris = tabel.insertRow();
            const foto = baris.insertCell();
            foto.textContent = '—';
            if (item.gambar_url) {
                const gambar = document.createElement('img');
                gambar.className = 'admin-foto';
                gambar.src = item.gambar_url;
                gambar.alt = '';
                foto.replaceChildren(gambar);
            }

            baris.insertCell().textContent = item.judul;
            baris.insertCell().textContent = item.kategori;
            baris.insertCell().textContent = item.tanggal_pelaksanaan
                ? tanggal.format(new Date(item.tanggal_pelaksanaan)) : '—';
            baris.insertCell().textContent = item.status;

            const edit = document.createElement('a');
            const alamatForm = new URL(tabel.dataset.formUrl, window.location.href);
            alamatForm.searchParams.set('id', item.id_program_kerja);
            edit.className = 'staf-outline-btn';
            edit.href = alamatForm.href;
            edit.textContent = 'Edit';

            const hapus = document.createElement('button');
            hapus.type = 'button';
            hapus.className = 'staf-outline-btn';
            hapus.textContent = 'Hapus';
            hapus.addEventListener('click', async () => {
                if (!window.confirm(`Hapus program "${item.judul}"?`)) {
                    return;
                }

                hapus.disabled = true;
                try {
                    const hasil = await apiRequest(`/api/proker/${item.id_program_kerja}`, { method: 'DELETE' });
                    program = program.filter((baris) => baris.id_program_kerja !== item.id_program_kerja);
                    tampilkan();
                    pesan.textContent = hasil.message;
                } catch (error) {
                    pesan.textContent = error.message;
                    hapus.disabled = false;
                }
            });

            const aksi = document.createElement('div');
            aksi.className = 'admin-actions';
            aksi.append(edit, hapus);
            baris.insertCell().append(aksi);
        }
    }

    filter.forEach((tombol) => {
        tombol.addEventListener('click', () => {
            kategori = tombol.dataset.kategori;
            filter.forEach((opsi) => {
                opsi.classList.toggle('active', opsi === tombol);
                opsi.setAttribute('aria-pressed', opsi === tombol);
            });
            tampilkan();
        });
    });
    cari.addEventListener('input', tampilkan);

    apiRequest('/api/proker?semua=1').then(({ data }) => {
        program = data;
        pesan.textContent = '';
        tampilkan();
    }).catch((error) => {
        pesan.textContent = error.message;
    });
})();
