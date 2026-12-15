(function () {
    const body = document.body;
    const isProdukPage = body.classList.contains('produk-page');
    const isOrdersPage = body.classList.contains('orders-page');
    const isVerifPage = body.classList.contains('verification-page');

    if (!isProdukPage && !isOrdersPage && !isVerifPage) return;

    const rupiah = (n) => 'Rp ' + Number(n || 0).toLocaleString('id-ID');
    const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;',
    }[c]));
    const api = (url, options = {}) => window.WebBempAuth.apiRequest(url, options);

    // 1. KELOLA PRODUK DANUS (/dashboard/bendahara/produk-danus)
    if (isProdukPage) {
        let kategoriAktif = 'Semua';
        let daftarProduk = [];

        const cap = (s) => s ? s.charAt(0).toUpperCase() + s.slice(1).toLowerCase() : 'Makanan';

        const renderProduk = () => {
            const tbody = document.getElementById('produkTable');
            const keyword = (document.getElementById('cariProduk')?.value || '').toLowerCase();
            if (!tbody) return;

            const filtered = daftarProduk.filter((p) => {
                if (!p.aktif) return false;
                const kat = cap(p.kategori);
                const cocokKat = kategoriAktif === 'Semua' || kat === kategoriAktif;
                const cocokCari = (p.nama_produk || '').toLowerCase().includes(keyword);
                return cocokKat && cocokCari;
            });

            if (filtered.length === 0) {
                tbody.innerHTML = '<tr><td colspan="5" style="text-align:center;">Belum ada produk danus aktif.</td></tr>';
                return;
            }

            tbody.innerHTML = filtered.map((p) => `
                <tr data-id="${p.id_menu}" data-kategori="${esc(cap(p.kategori))}">
                    <td>
                        <div class="produk-foto">
                            ${p.foto_url ? `<img src="${esc(p.foto_url)}" alt="${esc(p.nama_produk)}" onerror="this.style.display='none'">` : ''}
                        </div>
                    </td>
                    <td><strong>${esc(p.nama_produk)}</strong><br><small style="color:#666;">${esc(cap(p.kategori))}</small></td>
                    <td data-harga="${p.harga}">${rupiah(p.harga)}</td>
                    <td data-stok="${p.stok}">${p.stok}</td>
                    <td>
                        <button class="produk-edit-btn" onclick="editProduk(${p.id_menu})">Edit</button>
                        <button class="produk-delete-btn" onclick="hapusProduk(${p.id_menu})">Hapus</button>
                    </td>
                </tr>
            `).join('');
        };

        const loadProduk = async () => {
            try {
                const res = await api('/api/danus/menu?semua=1');
                daftarProduk = res.data?.menu || res.data || [];
                renderProduk();
            } catch (err) {
                alert(err.message || 'Gagal memuat produk danus.');
            }
        };

        window.filterProduk = (kategori, tombol) => {
            kategoriAktif = kategori;
            document.querySelectorAll('.filter-btn').forEach((b) => b.classList.remove('active'));
            if (tombol) tombol.classList.add('active');
            renderProduk();
        };

        window.cariProduk = () => renderProduk();

        const modal = document.getElementById('produkModal');
        const form = document.getElementById('produkForm');
        const fields = form.elements;
        const errorBox = document.getElementById('produkError');
        const submit = form.querySelector('[type="submit"]');
        let editId = null;

        const showError = (message, field) => {
            errorBox.textContent = message;
            errorBox.hidden = false;
            field?.focus();
            errorBox.scrollIntoView({ block: 'nearest' });
        };

        const openProduk = (item = null) => {
            editId = item?.id_menu ?? null;
            form.reset();
            errorBox.hidden = true;
            document.getElementById('produkModalTitle').textContent = item ? 'Edit Produk' : 'Tambah Produk';
            document.getElementById('produkFotoHint').hidden = !item;

            if (item) {
                for (const name of ['nama_produk', 'kategori', 'harga', 'stok', 'satuan', 'deskripsi']) {
                    fields[name].value = item[name] ?? fields[name].value;
                }
            }

            modal.classList.add('show');
            modal.showModal();
        };

        window.tambahProduk = () => openProduk();
        window.editProduk = (id) => {
            const item = daftarProduk.find((p) => Number(p.id_menu) === Number(id));
            if (item) openProduk(item);
        };

        const closeProduk = () => {
            modal.close();
            modal.classList.remove('show');
        };

        modal.querySelector('.order-modal-close').addEventListener('click', closeProduk);
        document.getElementById('produkBatal').addEventListener('click', closeProduk);
        modal.addEventListener('click', (event) => {
            if (event.target === modal) closeProduk();
        });
        modal.addEventListener('cancel', (event) => {
            event.preventDefault();
            closeProduk();
        });

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (submit.disabled) return;
            errorBox.hidden = true;

            fields.nama_produk.value = fields.nama_produk.value.trim();
            const invalid = form.querySelector(':invalid');
            if (invalid) {
                const messages = {
                    nama_produk: 'Nama produk wajib diisi, maksimal 120 karakter.',
                    harga: 'Harga wajib diisi dengan bilangan bulat minimal 1.',
                    stok: 'Stok wajib diisi dengan bilangan bulat minimal 0.',
                };
                return showError(messages[invalid.name] || invalid.validationMessage, invalid);
            }

            const file = fields.foto.files[0];
            if (file && !['image/jpeg', 'image/png'].includes(file.type)) {
                return showError('Foto harus berupa JPG atau PNG.', fields.foto);
            }
            if (file && file.size > 2 * 1024 * 1024) {
                return showError('Ukuran foto maksimal 2 MB.', fields.foto);
            }

            const data = new FormData(form);
            if (!file) data.delete('foto');
            const url = editId === null ? '/api/danus/menu' : '/api/danus/menu/' + editId;
            submit.disabled = true;
            try {
                await api(url, { method: 'POST', body: data });
                closeProduk();
                await loadProduk();
            } catch (err) {
                const firstError = Object.values(err.errors || {}).flat()[0];
                showError(firstError || err.message || 'Gagal menyimpan produk.');
            } finally {
                submit.disabled = false;
            }
        });

        window.hapusProduk = async (id) => {
            if (!confirm('Yakin ingin menghapus/menonaktifkan produk ini?')) return;
            try {
                await api(`/api/danus/menu/${id}`, { method: 'DELETE' });
                await loadProduk();
                alert('Produk berhasil dihapus!');
            } catch (err) {
                alert(err.message || 'Gagal menghapus produk.');
            }
        };

        document.addEventListener('DOMContentLoaded', loadProduk);
    }

    // 2. KELOLA PESANAN DANUS (/dashboard/bendahara/pesanan-danus)
    if (isOrdersPage) {
        let filterAktif = 'Semua';
        let daftarPesanan = [];
        let pesananTerpilih = null;

        const labelStatus = (p) => {
            if (p.status_pembayaran === 'DITOLAK' || p.status_pesanan === 'DIBATALKAN') return { text: 'Ditolak/Batal', cls: 'ditolak' };
            if (p.status_pesanan === 'DIAMBIL') return { text: 'Selesai', cls: 'selesai' };
            if (p.status_pesanan === 'SIAP_DIAMBIL') return { text: 'Siap Diambil', cls: 'proses' };
            if (p.status_pembayaran === 'LUNAS') return { text: 'Diterima', cls: 'diterima' };
            return { text: 'Menunggu', cls: 'menunggu' };
        };

        const renderPesanan = () => {
            const tbody = document.getElementById('ordersBody');
            const emptyBox = document.getElementById('ordersEmpty');
            const keyword = (document.getElementById('searchOrder')?.value || '').toLowerCase();
            if (!tbody) return;

            const filtered = daftarPesanan.filter((p) => {
                let cocokTab = filterAktif === 'Semua';
                if (filterAktif === 'Baru') cocokTab = p.status_pembayaran === 'MENUNGGU' && p.status_pesanan === 'DIBUAT';
                if (filterAktif === 'Diproses') cocokTab = (p.status_pembayaran === 'LUNAS' && p.status_pesanan === 'DIBUAT') || p.status_pesanan === 'SIAP_DIAMBIL';
                if (filterAktif === 'Selesai') cocokTab = p.status_pesanan === 'DIAMBIL';

                const teks = `${p.kode_pesanan} ${p.nama_pembeli} ${p.no_whatsapp || ''} ${p.metode_pembayaran}`.toLowerCase();
                return cocokTab && teks.includes(keyword);
            });

            tbody.innerHTML = filtered.map((p) => {
                const st = labelStatus(p);
                return `
                    <tr>
                        <td>#${esc(p.kode_pesanan)}</td>
                        <td>${esc(p.nama_pembeli)}<br><small style="color:#666;">${esc(p.metode_pembayaran)} • ${esc(p.metode_penerimaan)}</small></td>
                        <td>${rupiah(p.total)}</td>
                        <td><span class="order-status ${st.cls}">${st.text}</span></td>
                        <td><button class="order-detail-btn" onclick="lihatDetail(${p.id_pesanan})">Lihat</button></td>
                    </tr>
                `;
            }).join('');

            if (emptyBox) emptyBox.style.display = filtered.length === 0 ? 'block' : 'none';
        };

        const loadPesanan = async () => {
            try {
                const res = await api('/api/danus/pesanan');
                daftarPesanan = res.data?.pesanan || res.data || [];
                renderPesanan();
            } catch (err) {
                alert(err.message || 'Gagal memuat daftar pesanan.');
            }
        };

        window.filterPesanan = (status, tombol) => {
            filterAktif = status;
            document.querySelectorAll('.order-tab').forEach((b) => b.classList.remove('active'));
            if (tombol) tombol.classList.add('active');
            renderPesanan();
        };

        window.cariPesanan = () => renderPesanan();

        window.ubahStatusPesanan = async (id, payload) => {
            try {
                await api(`/api/danus/pesanan/${id}`, {
                    method: 'PATCH',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload),
                });
                await loadPesanan();
                window.tutupDetail();
                alert('Status pesanan berhasil diperbarui!');
            } catch (err) {
                alert(err.message || 'Gagal mengubah status pesanan.');
            }
        };

        window.catatPesananKeKas = async (id) => {
            if (!confirm('Catat pendapatan pesanan lunas ini ke buku kas?')) return;
            try {
                await api(`/api/danus/pesanan/${id}/catat-kas`, { method: 'POST' });
                await loadPesanan();
                window.tutupDetail();
                alert('Pesanan berhasil dicatat ke Kas!');
            } catch (err) {
                alert(err.message || 'Gagal mencatat pesanan ke Kas.');
            }
        };

        window.lihatDetail = (id) => {
            const p = daftarPesanan.find((item) => Number(item.id_pesanan) === Number(id));
            if (!p) return;
            pesananTerpilih = p;

            document.getElementById('detailNomor').innerText = `#${p.kode_pesanan}`;
            document.getElementById('detailPemesan').innerText = `${p.nama_pembeli} (${p.no_whatsapp || '-'})`;
            document.getElementById('detailTotal').innerText = `${rupiah(p.total)} (${p.metode_pembayaran})`;
            document.getElementById('detailStatus').innerText = `Bayar: ${p.status_pembayaran} | Pesanan: ${p.status_pesanan}`;

            const infoContainer = document.querySelector('.order-detail-info');
            let extraBox = document.getElementById('detailExtraBox');
            if (!extraBox && infoContainer) {
                extraBox = document.createElement('div');
                extraBox.id = 'detailExtraBox';
                extraBox.style.gridColumn = '1 / -1';
                extraBox.style.marginTop = '8px';
                infoContainer.appendChild(extraBox);
            }

            if (extraBox) {
                const itemsHtml = (p.items || [])
                    .map((i) => `<li>${esc(i.nama_produk)} x${i.jumlah} (${rupiah(i.subtotal)})</li>`)
                    .join('');
                const aksiBtns = [];
                if (p.status_pembayaran === 'LUNAS' && p.status_pesanan === 'DIBUAT') {
                    aksiBtns.push(`<button type="button" class="order-detail-btn" onclick="ubahStatusPesanan(${p.id_pesanan}, {status_pesanan:'SIAP_DIAMBIL'})">Tandai Siap Diambil</button>`);
                }
                if (['DIBUAT', 'SIAP_DIAMBIL'].includes(p.status_pesanan) && p.status_pembayaran === 'LUNAS') {
                    aksiBtns.push(`<button type="button" class="order-detail-btn" onclick="ubahStatusPesanan(${p.id_pesanan}, {status_pesanan:'DIAMBIL'})">Tandai Selesai / Diambil</button>`);
                }
                if (p.status_pembayaran === 'LUNAS' && !p.sudah_dicatat_kas) {
                    aksiBtns.push(`<button type="button" class="order-detail-btn" onclick="catatPesananKeKas(${p.id_pesanan})">+ Catat ke Kas</button>`);
                }
                if (!['DIAMBIL', 'DIBATALKAN'].includes(p.status_pesanan)) {
                    aksiBtns.push(`<button type="button" class="order-detail-btn" style="background:#dc2626;" onclick="ubahStatusPesanan(${p.id_pesanan}, {status_pesanan:'DIBATALKAN'})">Batalkan</button>`);
                }

                extraBox.innerHTML = `
                    <p style="margin:4px 0;"><strong>Penerimaan:</strong> ${esc(p.metode_penerimaan)} (${esc(p.jam_penerimaan || '-')}) ${p.lokasi_pengantaran ? '- ' + esc(p.lokasi_pengantaran) : ''}</p>
                    <p style="margin:6px 0 2px;"><strong>Item Dipesan:</strong></p>
                    <ul style="margin:0 0 10px 18px;padding:0;">${itemsHtml || '<li>-</li>'}</ul>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;">${aksiBtns.join('')}</div>
                `;
            }

            document.getElementById('orderModal')?.classList.add('show');
        };

        window.tutupDetail = () => document.getElementById('orderModal')?.classList.remove('show');

        document.addEventListener('DOMContentLoaded', loadPesanan);
    }

    // 3. VERIFIKASI PEMBAYARAN (/dashboard/bendahara/verifikasi-pembayaran)
    if (isVerifPage) {
        let filterAktif = 'Menunggu';
        let daftarPesanan = [];

        const renderVerifikasi = () => {
            const tbody = document.getElementById('paymentBody');
            const emptyBox = document.getElementById('emptyPayment');
            const keyword = (document.getElementById('searchPayment')?.value || '').toLowerCase();
            if (!tbody) return;

            const mapTab = { Menunggu: 'MENUNGGU', Terverifikasi: 'LUNAS', Ditolak: 'DITOLAK' };
            const targetStatus = mapTab[filterAktif] || 'MENUNGGU';

            const filtered = daftarPesanan.filter((p) => {
                const cocokStatus = p.status_pembayaran === targetStatus;
                const teks = `${p.kode_pesanan} ${p.nama_pembeli} ${p.metode_pembayaran}`.toLowerCase();
                return cocokStatus && teks.includes(keyword);
            });

            tbody.innerHTML = filtered.map((p) => {
                const adaBukti = Boolean(p.bukti_pembayaran_url);
                const buktiHtml = adaBukti
                    ? `<button type="button" class="order-detail-btn" onclick="lihatBukti(${p.id_pesanan}, true)">Lihat Bukti</button>`
                    : `<span style="font-size:12px;color:#666;">${p.metode_pembayaran === 'TUNAI' ? 'Bayar Tunai' : 'Belum diunggah'}</span>`;

                const aksiHtml = p.status_pembayaran === 'MENUNGGU'
                    ? `
                        <button class="accept-btn" onclick="terimaPembayaran(${p.id_pesanan})">Terima</button>
                        <button class="reject-btn" onclick="tolakPembayaran(${p.id_pesanan})">Tolak</button>
                      `
                    : `<span style="font-weight:600;">${esc(p.status_pembayaran)}</span>`;

                return `
                    <tr>
                        <td>#${esc(p.kode_pesanan)}<br><small style="color:#666;">${esc(p.nama_pembeli)} (${esc(p.metode_pembayaran)})</small></td>
                        <td>${buktiHtml}</td>
                        <td>${rupiah(p.total)}</td>
                        <td class="verification-actions">${aksiHtml}</td>
                    </tr>
                `;
            }).join('');

            if (emptyBox) emptyBox.style.display = filtered.length === 0 ? 'block' : 'none';
        };

        const loadVerifikasi = async () => {
            try {
                const res = await api('/api/danus/pesanan');
                daftarPesanan = res.data?.pesanan || res.data || [];
                renderVerifikasi();
            } catch (err) {
                alert(err.message || 'Gagal memuat data verifikasi pembayaran.');
            }
        };

        window.filterPembayaran = (status, tombol) => {
            filterAktif = status;
            document.querySelectorAll('.verification-tab').forEach((b) => b.classList.remove('active'));
            if (tombol) tombol.classList.add('active');
            renderVerifikasi();
        };

        window.cariPembayaran = () => renderVerifikasi();

        window.terimaPembayaran = async (id) => {
            if (!confirm('Terima dan verifikasi pembayaran pesanan ini sebagai LUNAS?')) return;
            try {
                await api(`/api/danus/pesanan/${id}`, {
                    method: 'PATCH',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ status_pembayaran: 'LUNAS' }),
                });
                await loadVerifikasi();
                alert('Pembayaran berhasil diverifikasi!');
            } catch (err) {
                alert(err.message || 'Gagal memverifikasi pembayaran.');
            }
        };

        window.tolakPembayaran = async (id) => {
            const alasan = prompt('Masukkan alasan penolakan pembayaran:', 'Bukti pembayaran tidak valid');
            if (alasan === null) return;
            try {
                await api(`/api/danus/pesanan/${id}`, {
                    method: 'PATCH',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        status_pembayaran: 'DITOLAK',
                        catatan: alasan.trim() || 'Pembayaran ditolak bendahara.',
                    }),
                });
                await loadVerifikasi();
                alert('Pembayaran berhasil ditolak!');
            } catch (err) {
                alert(err.message || 'Gagal menolak pembayaran.');
            }
        };

        window.lihatBukti = (id, adaBukti) => {
            if (!adaBukti) {
                alert('Pesanan ini belum mengunggah file bukti pembayaran.');
                return;
            }
            window.open(`/api/danus/pesanan/${id}/bukti`, '_blank', 'noopener');
        };

        document.addEventListener('DOMContentLoaded', loadVerifikasi);
    }
})();
