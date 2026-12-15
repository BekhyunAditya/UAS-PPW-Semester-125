(function () {
    const page = document.body;
    const isKasPage = page.classList.contains('bendahara-page');
    const isKategoriPage = page.classList.contains('kategori-page');
    const isLaporanPage = Boolean(document.querySelector('.staf-money-grid'));

    if (!isKasPage && !isKategoriPage && !isLaporanPage) return;

    const rupiah = (n) => 'Rp ' + Number(n || 0).toLocaleString('id-ID');
    const escapeHtml = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;',
    }[c]));

    const formatTanggal = (iso) => {
        if (!iso) return '-';
        const d = new Date(String(iso).slice(0, 10) + 'T00:00:00');
        return Number.isNaN(d.getTime())
            ? String(iso).slice(0, 10)
            : d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
    };

    const api = (url, options = {}) => window.WebBempAuth.apiRequest(url, options);

    const setupModal = (label, endpoint, reload) => {
        const prefix = label.toLowerCase();
        const modal = document.getElementById(prefix + 'Modal');
        const form = document.getElementById(prefix + 'Form');
        const errorBox = document.getElementById(prefix + 'Error');
        const submit = form.querySelector('[type="submit"]');
        let editId = null;

        const showError = (message, field) => {
            errorBox.textContent = message;
            errorBox.hidden = false;
            field?.focus();
            errorBox.scrollIntoView({ block: 'nearest' });
        };

        const close = () => {
            modal.close();
            modal.classList.remove('show');
        };

        modal.querySelector('.order-modal-close').addEventListener('click', close);
        document.getElementById(prefix + 'Batal').addEventListener('click', close);
        modal.addEventListener('click', (event) => {
            if (event.target === modal) close();
        });
        modal.addEventListener('cancel', (event) => {
            event.preventDefault();
            close();
        });

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (submit.disabled) return;
            errorBox.hidden = true;

            const fields = form.elements;
            const text = fields.keterangan || fields.nama_kategori;
            text.value = text.value.trim();
            const invalid = form.querySelector(':invalid');
            if (invalid) {
                const messages = {
                    tanggal: 'Tanggal transaksi wajib diisi.',
                    id_kategori: 'Pilih kategori yang sesuai dengan jenis transaksi.',
                    keterangan: 'Keterangan wajib diisi, maksimal 255 karakter.',
                    jumlah: 'Jumlah wajib diisi dengan bilangan bulat minimal 1, tanpa titik atau Rp.',
                    nama_kategori: 'Nama kategori wajib diisi, maksimal 80 karakter.',
                };
                return showError(messages[invalid.name] || invalid.validationMessage, invalid);
            }

            const data = Object.fromEntries(new FormData(form));
            if (fields.jumlah) {
                if (!/^[0-9]+$/.test(data.jumlah)) {
                    return showError('Masukkan jumlah dalam angka tanpa titik atau Rp.', fields.jumlah);
                }
                data.jumlah = Number(data.jumlah);
                data.id_kategori = Number(data.id_kategori);
            }

            const editing = editId !== null;
            submit.disabled = true;
            try {
                await api(editing ? endpoint + '/' + editId : endpoint, {
                    method: editing ? 'PATCH' : 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(data),
                });
                close();
                await reload();
            } catch (err) {
                const firstError = Object.values(err.errors || {}).flat()[0];
                showError(firstError || err.message || 'Gagal menyimpan data.');
            } finally {
                submit.disabled = false;
            }
        });

        return (id = null, values = {}) => {
            if (submit.disabled) return;
            editId = id;
            form.reset();
            errorBox.hidden = true;
            document.getElementById(prefix + 'ModalTitle').textContent = (id === null ? 'Tambah ' : 'Edit ') + label;
            for (const [name, value] of Object.entries(values)) {
                form.elements[name].value = value ?? '';
            }
            modal.classList.add('show');
            modal.showModal();
        };
    };

    // 1. KELOLA CATATAN KAS (/dashboard/bendahara)
    if (isKasPage) {
        let filterAktif = 'Semua';
        let daftarTransaksi = [];
        let daftarKategori = [];

        const renderTransaksi = () => {
            const tbody = document.getElementById('transactionBody');
            const keyword = (document.getElementById('searchTransaction')?.value || '').toLowerCase();
            if (!tbody) return;

            const filtered = daftarTransaksi.filter((item) => {
                const jenisLabel = item.jenis === 'MASUK' ? 'Pemasukan' : 'Pengeluaran';
                const cocokJenis = filterAktif === 'Semua' || jenisLabel === filterAktif;
                const teks = `${formatTanggal(item.tanggal)} ${item.kategori?.nama_kategori || ''} ${item.keterangan || ''} ${jenisLabel}`.toLowerCase();
                return cocokJenis && teks.includes(keyword);
            });

            if (filtered.length === 0) {
                tbody.innerHTML = '<tr><td colspan="5" style="text-align:center;">Belum ada transaksi kas.</td></tr>';
                return;
            }

            tbody.innerHTML = filtered.map((item) => {
                const jenisLabel = item.jenis === 'MASUK' ? 'Pemasukan' : 'Pengeluaran';
                const namaKat = escapeHtml(item.kategori?.nama_kategori || '-');
                const ket = escapeHtml(item.keterangan || '');
                return `
                    <tr data-id="${item.id_kas}" data-type="${jenisLabel}">
                        <td>${escapeHtml(formatTanggal(item.tanggal))}</td>
                        <td><strong>${namaKat}</strong>${ket ? `<br><small style="color:#666;">${ket}</small>` : ''}</td>
                        <td>${jenisLabel}</td>
                        <td>${rupiah(item.jumlah)}</td>
                        <td>
                            <button class="action-btn" onclick="editTransaksi(${item.id_kas})">Edit</button>
                            <button class="action-btn delete" onclick="hapusTransaksi(${item.id_kas})">Hapus</button>
                        </td>
                    </tr>
                `;
            }).join('');
        };

        const loadData = async () => {
            try {
                const [kasRes, katRes] = await Promise.all([
                    api('/api/kas'),
                    api('/api/kategori-kas'),
                ]);
                daftarTransaksi = kasRes.data?.transaksi || [];
                daftarKategori = katRes.data || [];
                updateKategori(fields.id_kategori.value);
                renderTransaksi();
            } catch (err) {
                alert(err.message || 'Gagal memuat data kas.');
            }
        };

        const fields = document.getElementById('transaksiForm').elements;
        const updateKategori = (selectedId = '') => {
            const options = daftarKategori.filter((kat) => !kat.jenis || kat.jenis === fields.jenis.value);
            const placeholder = options.length ? 'Pilih kategori' : 'Belum ada kategori untuk jenis ini';
            fields.id_kategori.replaceChildren(new Option(placeholder, ''));
            for (const kat of options) {
                fields.id_kategori.add(new Option(kat.nama_kategori, kat.id_kategori));
            }
            fields.id_kategori.value = selectedId;
        };

        fields.jenis.addEventListener('change', () => updateKategori());

        window.filterTransaksi = (jenis, tombol) => {
            filterAktif = jenis;
            document.querySelectorAll('.filter-btn').forEach((btn) => btn.classList.remove('active'));
            if (tombol) tombol.classList.add('active');
            renderTransaksi();
        };

        window.cariTransaksi = () => renderTransaksi();

        const openTransaksi = setupModal('Transaksi', '/api/kas', loadData);
        window.tambahTransaksi = () => {
            const tanggal = new Date().toLocaleDateString('sv-SE', { timeZone: 'Asia/Jakarta' });
            openTransaksi(null, { tanggal });
            updateKategori();
        };

        window.editTransaksi = (id) => {
            const item = daftarTransaksi.find((t) => Number(t.id_kas) === Number(id));
            if (!item) return;
            openTransaksi(id, {
                tanggal: item.tanggal.slice(0, 10),
                jenis: item.jenis,
                keterangan: item.keterangan,
                jumlah: item.jumlah,
            });
            updateKategori(item.id_kategori);
        };

        window.hapusTransaksi = async (id) => {
            if (!confirm('Yakin ingin menghapus transaksi ini?')) return;
            try {
                await api(`/api/kas/${id}`, { method: 'DELETE' });
                await loadData();
                alert('Transaksi kas berhasil dihapus!');
            } catch (err) {
                alert(err.message || 'Gagal menghapus transaksi kas.');
            }
        };

        document.addEventListener('DOMContentLoaded', loadData);
    }

    // 2. KELOLA KATEGORI KAS (/dashboard/bendahara/kategori-kas)
    if (isKategoriPage) {
        let daftarKategori = [];

        const renderKategori = () => {
            const tbody = document.getElementById('kategoriTable');
            if (!tbody) return;

            if (daftarKategori.length === 0) {
                tbody.innerHTML = '<tr><td colspan="3" style="text-align:center;">Belum ada kategori kas.</td></tr>';
                return;
            }

            tbody.innerHTML = daftarKategori.map((kat) => {
                const isKeluar = kat.jenis === 'KELUAR';
                const label = kat.jenis === 'MASUK' ? 'Pemasukan' : (kat.jenis === 'KELUAR' ? 'Pengeluaran' : 'Umum');
                const kelas = isKeluar ? 'pengeluaran' : 'pemasukan';
                return `
                    <tr>
                        <td>${escapeHtml(kat.nama_kategori)}</td>
                        <td><span class="jenis-badge ${kelas}">${label}</span></td>
                        <td>
                            <button class="kategori-edit-btn" onclick="editKategori(${kat.id_kategori})">Edit</button>
                            <button class="kategori-delete-btn" onclick="hapusKategori(${kat.id_kategori})">Hapus</button>
                        </td>
                    </tr>
                `;
            }).join('');
        };

        const loadKategori = async () => {
            try {
                const res = await api('/api/kategori-kas');
                daftarKategori = res.data || [];
                renderKategori();
            } catch (err) {
                alert(err.message || 'Gagal memuat kategori kas.');
            }
        };

        const openKategori = setupModal('Kategori', '/api/kategori-kas', loadKategori);
        window.tambahKategori = () => openKategori();
        window.editKategori = (id) => {
            const kat = daftarKategori.find((k) => Number(k.id_kategori) === Number(id));
            if (!kat) return;
            openKategori(id, { nama_kategori: kat.nama_kategori, jenis: kat.jenis });
        };

        window.hapusKategori = async (id) => {
            if (!confirm('Apakah kamu yakin ingin menghapus kategori ini?')) return;
            try {
                await api(`/api/kategori-kas/${id}`, { method: 'DELETE' });
                await loadKategori();
                alert('Kategori berhasil dihapus!');
            } catch (err) {
                alert(err.message || 'Gagal menghapus kategori.');
            }
        };

        document.addEventListener('DOMContentLoaded', loadKategori);
    }

    // 3. LAPORAN KEUANGAN STAF (/dashboard/staf/laporan-keuangan)
    if (isLaporanPage) {
        document.addEventListener('DOMContentLoaded', async () => {
            try {
                const res = await api('/api/kas');
                const ringkasan = res.data?.ringkasan || {};
                const transaksi = res.data?.transaksi || [];

                const cards = document.querySelectorAll('.staf-money-card h3');
                if (cards[0]) cards[0].textContent = rupiah(ringkasan.total_masuk);
                if (cards[1]) cards[1].textContent = rupiah(ringkasan.total_keluar);
                if (cards[2]) cards[2].textContent = rupiah(ringkasan.saldo);

                const tbody = document.querySelector('.staf-table tbody');
                if (tbody) {
                    tbody.innerHTML = transaksi.length === 0
                        ? '<tr><td colspan="4" style="text-align:center;">Belum ada riwayat kas.</td></tr>'
                        : transaksi.map((t) => `
                            <tr>
                                <td>${escapeHtml(formatTanggal(t.tanggal))}</td>
                                <td>${escapeHtml(t.kategori?.nama_kategori || '-')}</td>
                                <td>${escapeHtml(t.keterangan || '-')}</td>
                                <td>${t.jenis === 'KELUAR' ? '- ' : '+ '}${rupiah(t.jumlah)}</td>
                            </tr>
                        `).join('');
                }
            } catch (err) {
                if (window.WebBempAuth?.showPageError) {
                    window.WebBempAuth.showPageError(err.message || 'Gagal memuat laporan keuangan.');
                }
            }
        });
    }
})();
