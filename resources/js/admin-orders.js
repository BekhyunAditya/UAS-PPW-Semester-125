
document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.getElementById('orderSearchInput');
    const filterPills = document.querySelectorAll('#orderStatusPills .filter-pill');
    const tableBody = document.getElementById('ordersTableBody');
    const emptyState = document.getElementById('ordersEmptyState');

    const detailCard = document.getElementById('orderDetailCard');
    const detailOrderId = document.getElementById('detailOrderId');
    const detailOrderMeta = document.getElementById('detailOrderMeta');
    const detailImageBox = document.getElementById('detailImageBox');
    const detailItemsText = document.getElementById('detailItemsText');
    const detailTotalText = document.getElementById('detailTotalText');
    const detailCardMsg = document.getElementById('detailCardMsg');

    const statusModalOverlay = document.getElementById('statusModalOverlay');
    const modalOrderId = document.getElementById('modalOrderId');
    const modalOrderStatus = document.getElementById('modalOrderStatus');
    const updateStatusForm = document.getElementById('updateStatusForm');
    const saveButton = updateStatusForm.querySelector('[type="submit"]');

    const statusLabels = {
        accepted: 'Pesanan dikonfirmasi',
        arranging: 'Dirangkai',
        ready: 'Siap diambil',
        completed: 'Selesai',
    };

    let activeStatusFilter = 'all';

    function selectOrderRow(row) {
        if (!row) return;

        tableBody.querySelectorAll('tr').forEach((tr) => {
            tr.classList.remove('selected');
        });

        row.classList.add('selected');

        detailCard.dataset.activeIndex = row.dataset.index;
        detailOrderId.textContent = `Detail ${row.dataset.id}`;
        detailOrderMeta.textContent = `${row.dataset.customer} · ${row.dataset.schedule}`;
        detailItemsText.textContent = row.dataset.items;
        detailTotalText.textContent = row.dataset.total;
        detailCardMsg.textContent = `Pesan kartu: ${row.dataset.cardMsg}`;

        const imgUrl = row.dataset.img;

        if (imgUrl) {
            detailImageBox.innerHTML = `<img src="${imgUrl}" alt="${row.dataset.items}">`;
        } else {
            detailImageBox.innerHTML = `
                <div class="detail-img-placeholder">
                    <span class="material-symbols-outlined">local_florist</span>
                </div>
            `;
        }
    }

    function filterOrders() {
        const keyword = searchInput.value.toLowerCase().trim();
        const rows = Array.from(tableBody.querySelectorAll('tr'));
        let visibleCount = 0;

        rows.forEach((row) => {
            const matchSearch =
                row.dataset.id.toLowerCase().includes(keyword) ||
                row.dataset.customer.toLowerCase().includes(keyword) ||
                row.dataset.items.toLowerCase().includes(keyword);

            const matchStatus =
                activeStatusFilter === 'all' ||
                row.dataset.status === activeStatusFilter;

            if (matchSearch && matchStatus) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });

        emptyState.style.display = visibleCount === 0 ? 'flex' : 'none';
    }

    searchInput.addEventListener('input', filterOrders);

    filterPills.forEach((pill) => {
        pill.addEventListener('click', () => {
            filterPills.forEach((p) => p.classList.remove('active'));
            pill.classList.add('active');

            activeStatusFilter = pill.dataset.status;
            filterOrders();
        });
    });

    tableBody.addEventListener('click', (e) => {
        const row = e.target.closest('tr');
        if (row) selectOrderRow(row);
    });

    const openModalBtn = document.getElementById('openStatusModalBtn');

    if (openModalBtn) {
        openModalBtn.addEventListener('click', () => {
            const activeRow = tableBody.querySelector('tr.selected');

            if (!activeRow) return;

            modalOrderId.value = activeRow.dataset.id;
            modalOrderStatus.value = activeRow.dataset.status;

            statusModalOverlay.classList.add('open');
        });
    }

    function closeStatusModal() {
        statusModalOverlay.classList.remove('open');
    }

    document.getElementById('closeStatusModalBtn')
        .addEventListener('click', closeStatusModal);

    document.getElementById('cancelStatusModalBtn')
        .addEventListener('click', closeStatusModal);

    statusModalOverlay.addEventListener('click', (e) => {
        if (e.target === statusModalOverlay) {
            closeStatusModal();
        }
    });

    // Simpan perubahan status ke database
    updateStatusForm.addEventListener('submit', async (e) => {
        e.preventDefault();

        const activeIndex = detailCard.dataset.activeIndex;
        const activeRow = tableBody.querySelector(
            `tr[data-index="${activeIndex}"]`
        );

        if (!activeRow) return;

        const newStatus = modalOrderStatus.value;
        const orderId = activeRow.dataset.id.replace(/^#/, '');

        saveButton.disabled = true;
        saveButton.textContent = 'Menyimpan...';

        try {
            const response = await fetch(
                `/admin-orders/${encodeURIComponent(orderId)}/status`,
                {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector(
                            'meta[name="csrf-token"]'
                        ).content,
                    },
                    body: JSON.stringify({
                        status: newStatus,
                    }),
                }
            );

            const data = await response.json();
            

            if (!response.ok) {
                throw new Error(data.message || 'Gagal memperbarui status pesanan.');
            }

            // Perbarui data baris setelah database berhasil diubah
            activeRow.dataset.status = data.status;

            const statusPill = activeRow.querySelector('.order-status-pill');
            statusPill.className = `order-status-pill ${data.status}`;
            statusPill.textContent = data.status_label;

            filterOrders();
            closeStatusModal();

        } catch (error) {
            alert(error.message || 'Terjadi kesalahan saat menyimpan status.');
        } finally {
            saveButton.disabled = false;
            saveButton.textContent = 'Simpan Status';
        }
    });
});
