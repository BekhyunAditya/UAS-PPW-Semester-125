(function () {
    if (!window.WebBempAuth) {
        return;
    }

    // Label tampilan -> nilai enum status_pembayaran di tabel pesanan_danus
    const statusLabels = {
        MENUNGGU: 'Menunggu',
        LUNAS: 'Terverifikasi',
        DITOLAK: 'Ditolak',
    };

    const tableBody = document.getElementById('paymentBody');

    if (!tableBody) {
        return;
    }

    const message = document.getElementById('payment-message');
    const searchInput = document.getElementById('searchPayment');
    const emptyState = document.getElementById('emptyPayment');
    const tabs = document.querySelectorAll('[data-status-filter]');

    const modal = document.getElementById('paymentModal');
    const modalIcon = document.getElementById('modalIcon');
    const modalTitle = document.getElementById('modalTitle');
    const modalMessage = document.getElementById('modalMessage');
    const modalNomor = document.getElementById('modalNomor');
    const modalTotal = document.getElementById('modalTotal');
    const modalStatus = document.getElementById('modalStatus');
    const modalError = document.getElementById('modalError');
    const modalAlasan = document.getElementById('modalAlasan');
    const btnKonfirmasi = document.getElementById('btnKonfirmasi');
    const btnBatal = document.getElementById('modalCancel');
    const btnTutup = document.getElementById('modalClose');

    let orders = [];
    let selectedStatus = 'MENUNGGU';
    let selectedOrder = null;
    let targetStatus = '';
    let isSaving = false;

    function showMessage(text, isError) {
        message.textContent = text;
        message.hidden = !text;
        message.classList.toggle('is-error', Boolean(isError));
    }

    function formatRupiah(value) {
        return `Rp ${Math.round(Number(value) || 0).toLocaleString('id-ID')}`;
    }

    function createCell(text) {
        const cell = document.createElement('td');
        cell.textContent = text;

        return cell;
    }

    function createOrderCell(order) {
        const cell = document.createElement('td');
        const small = document.createElement('small');

        cell.append(`#${order.kode_pesanan}`, document.createElement('br'));
        small.style.color = '#666';
        small.textContent = `${order.nama_pembeli || '-'} (${order.metode_pembayaran || '-'})`;
        cell.append(small);

        return cell;
    }

    function createProofCell(order) {
        const cell = document.createElement('td');

        if (!order.bukti_pembayaran_url) {
            const note = document.createElement('span');

            note.style.fontSize = '12px';
            note.style.color = '#666';
            note.textContent = order.metode_pembayaran === 'TUNAI' ? 'Bayar Tunai' : 'Belum diunggah';
            cell.append(note);

            return cell;
        }

        const proof = document.createElement('div');

        proof.className = 'payment-proof';

        proof.title = 'Lihat bukti pembayaran';
        proof.style.backgroundImage = `url("${encodeURI(order.bukti_pembayaran_url)}")`;
        proof.style.backgroundSize = 'cover';
        proof.style.backgroundPosition = 'center';
        proof.addEventListener('click', () => {
            window.open(order.bukti_pembayaran_url, '_blank', 'noopener');
        });

        cell.append(proof);

        return cell;
    }

    function createActionCell(order) {
        const cell = document.createElement('td');
        cell.className = 'verification-actions';

        if (order.status_pembayaran !== 'MENUNGGU') {
            return cell;
        }

        const acceptButton = document.createElement('button');
        acceptButton.type = 'button';
        acceptButton.className = 'accept-btn';
        acceptButton.textContent = 'Terima';
        acceptButton.addEventListener('click', () => openModal(order, 'LUNAS'));

        const rejectButton = document.createElement('button');
        rejectButton.type = 'button';
        rejectButton.className = 'reject-btn';
        rejectButton.textContent = 'Tolak';
        rejectButton.addEventListener('click', () => openModal(order, 'DITOLAK'));

        cell.append(acceptButton, rejectButton);

        return cell;
    }

    function renderOrders() {
        const keyword = searchInput.value.trim().toLocaleLowerCase('id-ID');

        const visible = orders.filter((order) => {
            const matchesStatus = order.status_pembayaran === selectedStatus;
            const matchesQuery = `${order.kode_pesanan} ${order.nama_pembeli || ''} ${order.metode_pembayaran || ''}`
                .toLocaleLowerCase('id-ID')
                .includes(keyword);

            return matchesStatus && matchesQuery;
        });

        tableBody.replaceChildren();

        visible.forEach((order) => {
            const row = document.createElement('tr');

            row.dataset.status = order.status_pembayaran;
            row.append(
                createOrderCell(order),
                createProofCell(order),
                createCell(formatRupiah(order.total)),
                createActionCell(order),
            );
            tableBody.append(row);
        });

        emptyState.hidden = visible.length > 0;
    }

    async function loadOrders() {
        try {
            const result = await window.WebBempAuth.apiRequest('/api/danus/pesanan', { method: 'GET' });

            orders = Array.isArray(result.data) ? result.data : [];
            showMessage('', false);
        } catch (error) {
            orders = [];
            showMessage(error.message, true);
        }

        renderOrders();
    }

    function openModal(order, status) {
        selectedOrder = order;
        targetStatus = status;

        modalNomor.textContent = `#${order.kode_pesanan}`;
        modalTotal.textContent = formatRupiah(order.total);
        modalStatus.textContent = statusLabels[status];
        modalError.hidden = true;
        modalError.textContent = '';
        modalAlasan.value = '';
        modalAlasan.hidden = status !== 'DITOLAK';

        if (status === 'LUNAS') {
            modalIcon.textContent = '✓';
            modalIcon.className = 'modal-icon success';
            modalTitle.textContent = 'Terima Pembayaran?';
            modalMessage.textContent = 'Pastikan bukti pembayaran sudah sesuai sebelum menerima pembayaran ini.';
            btnKonfirmasi.textContent = 'Ya, Terima';
            btnKonfirmasi.className = 'modal-confirm success';
        } else {
            modalIcon.textContent = '!';
            modalIcon.className = 'modal-icon danger';
            modalTitle.textContent = 'Tolak Pembayaran?';
            modalMessage.textContent = 'Apakah Anda yakin ingin menolak pembayaran ini?';
            btnKonfirmasi.textContent = 'Ya, Tolak';
            btnKonfirmasi.className = 'modal-confirm danger';
        }

        modal.classList.add('show');
        modal.setAttribute('aria-hidden', 'false');
    }

    function closeModal() {
        if (isSaving) {
            return;
        }

        modal.classList.remove('show');
        modal.setAttribute('aria-hidden', 'true');
        selectedOrder = null;
        targetStatus = '';
    }

    async function confirmPayment() {
        if (!selectedOrder || isSaving) {
            return;
        }

        const order = selectedOrder;
        const status = targetStatus;
        const originalLabel = btnKonfirmasi.textContent;

        isSaving = true;
        btnKonfirmasi.disabled = true;
        btnBatal.disabled = true;
        btnKonfirmasi.textContent = 'Memproses...';
        modalError.hidden = true;

        const payload = { status_pembayaran: status };

        if (status === 'DITOLAK') {
            payload.catatan = modalAlasan.value.trim() || 'Pembayaran ditolak bendahara.';
        }

        try {
            const result = await window.WebBempAuth.apiRequest(
                `/api/danus/pesanan/${encodeURIComponent(order.id_pesanan)}`,
                {
                    method: 'PATCH',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload),
                },
            );

            // Pakai data terbaru dari server bila ada; jika tidak, cukup ubah statusnya.
            Object.assign(order, result.data || { status_pembayaran: status });

            isSaving = false;
            closeModal();
            renderOrders();
            showMessage(
                status === 'LUNAS'
                    ? `Pembayaran #${order.kode_pesanan} berhasil diverifikasi.`
                    : `Pembayaran #${order.kode_pesanan} berhasil ditolak.`,
                false,
            );
        } catch (error) {
            modalError.textContent = error.message;
            modalError.hidden = false;
        } finally {
            isSaving = false;
            btnKonfirmasi.disabled = false;
            btnBatal.disabled = false;
            btnKonfirmasi.textContent = originalLabel;
        }
    }

    tabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            selectedStatus = tab.dataset.statusFilter;

            tabs.forEach((item) => item.classList.toggle('active', item === tab));
            renderOrders();
        });
    });

    searchInput.addEventListener('input', renderOrders);

    btnKonfirmasi.addEventListener('click', confirmPayment);
    btnBatal.addEventListener('click', closeModal);
    btnTutup.addEventListener('click', closeModal);

    modal.addEventListener('click', (event) => {
        if (event.target === modal) {
            closeModal();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeModal();
        }
    });

    loadOrders();
})();