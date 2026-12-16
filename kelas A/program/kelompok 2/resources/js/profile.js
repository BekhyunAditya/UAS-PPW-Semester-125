document.addEventListener('DOMContentLoaded', () => {
    // ================= 1. NAVIGASI TAB & QUERY PARAMETER =================
    const tabBtns = document.querySelectorAll('.tab-btn');
    const tabPanels = document.querySelectorAll('.tab-panel');
    const navPesananku = document.getElementById('navPesananku');

    function activateTab(target) {
        const targetBtn = document.querySelector(`.tab-btn[data-tab="${target}"]`);
        const targetPanel = document.getElementById(`tab-${target}`);
        if (!targetBtn || !targetPanel) return;

        tabBtns.forEach((b) => b.classList.remove('active'));
        tabPanels.forEach((p) => p.classList.remove('active'));

        targetBtn.classList.add('active');
        targetPanel.classList.add('active');

        if (navPesananku) {
            navPesananku.classList.toggle('active', target === 'riwayat');
        }
    }

    tabBtns.forEach((btn) => {
        btn.addEventListener('click', () => activateTab(btn.dataset.tab));
    });

    function syncTabFromUrl() {
        const urlTab = new URLSearchParams(window.location.search).get('tab');
        const hashTab = window.location.hash ? window.location.hash.replace('#tab-', '') : null;
        const target = urlTab || hashTab;
        if (target) activateTab(target);
    }

    syncTabFromUrl();
    window.addEventListener('hashchange', syncTabFromUrl);

    // ================= 2. ACCORDION SIDEBAR =================
    document.querySelectorAll('[data-accordion]').forEach((header) => {
        header.addEventListener('click', () => {
            header.closest('.sidebar-group')?.classList.toggle('collapsed');
        });
    });

    // ================= 3. FILTER STATUS RIWAYAT PESANAN =================
    const filterPills = document.querySelectorAll('.filter-pill');
    const orderCards = document.querySelectorAll('.order-card');

    filterPills.forEach((pill) => {
        pill.addEventListener('click', () => {
            const filter = pill.dataset.filter;

            filterPills.forEach((p) => p.classList.remove('active'));
            pill.classList.add('active');

            orderCards.forEach((card) => {
                card.style.display = (filter === 'semua' || card.dataset.status === filter)
                    ? 'block'
                    : 'none';
            });
        });
    });

    // ================= 4. PENCARIAN ALAMAT =================
    const searchInput = document.getElementById('addressSearchInput');
    if (searchInput) {
        searchInput.addEventListener('input', (e) => {
            const keyword = e.target.value.toLowerCase();
            document.querySelectorAll('#addressList .address-card').forEach((card) => {
                const text = card.textContent.toLowerCase();
                card.style.display = text.includes(keyword) ? 'block' : 'none';
            });
        });
    }

    // ================= 5. PREVIEW FOTO PROFIL =================
    const photoInput = document.getElementById('photoInput');
    const photoPreview = document.getElementById('photoPreview');

    if (photoInput && photoPreview) {
        photoInput.addEventListener('change', (e) => {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = (ev) => {
                    photoPreview.style.backgroundImage = `url('${ev.target.result}')`;
                };
                reader.readAsDataURL(file);
            }
        });
    }

    // ================= 6. POP-UP DETAIL TRANSAKSI & LACAK PESANAN =================
    const modalLacak = document.getElementById('modalLacak');
    const modalDetail = document.getElementById('modalDetail');
    let activeOrderData = null;

    function renderProductRows(containerId, items) {
        const container = document.getElementById(containerId);
        if (!container) return;
        container.innerHTML = items.map((item) => `
            <div class="modal-product-row" style="margin-bottom: 10px;">
                <div class="order-thumb" style="${item.img ? `background-image:url('${item.img}');background-size:cover;background-position:center;` : ''}"></div>
                <div class="order-product-info">
                    <h4>${item.name}</h4>
                    <p>${item.qty} barang x ${item.price}</p>
                    ${item.notes ? `<p style="font-size:11.5px;color:#9a8a91;">${item.notes}</p>` : ''}
                </div>
            </div>
        `).join('');
    }

    function openDetailModal(data) {
        activeOrderData = data;

        const badge = document.getElementById('detailStatusBadge');
        if (badge) {
            badge.textContent = data.is_done ? 'Pesanan Selesai' : 'Sedang berlangsung';
            badge.className = `status-badge ${data.is_done ? 'badge-success' : 'badge-warning'}`;
        }

        const setText = (id, val) => {
            const el = document.getElementById(id);
            if (el) el.textContent = val;
        };

        setText('detailNoPesanan', data.id_order);
        setText('detailTglBeli', data.date);
        renderProductRows('detailProductList', data.items);

        // ---- Info pengiriman: nama penerima & alamat terpisah ----
        const phone = (data.recipient_phone && data.recipient_phone !== '-') ? ' · ' + data.recipient_phone : '';
        setText('detailRecipientName', data.recipient_name + phone);
        setText('detailCourier', data.courier);
        setText('detailTrackingNo', data.tracking_no);   // auto untuk pengiriman, '-' untuk pickup

        const addrEl = document.getElementById('detailAddress');
        if (addrEl) addrEl.textContent = data.shipping_addr;   // alamat saja; pickup = '-'

        setText('detailPaymentMethod', data.payment_method);
        setText('detailSubtotal', data.subtotal);

        const giftRow = document.getElementById('detailGiftRow');
        if (giftRow) {
            if (data.gift_card) {
                giftRow.style.display = 'flex';
                setText('detailGiftCard', data.gift_card);
            } else {
                giftRow.style.display = 'none';
            }
        }

        setText('detailShippingCost', data.shipping_cost);
        setText('detailTotal', data.total);

        modalLacak?.classList.remove('show');
        modalDetail?.classList.add('show');
    }

    function openLacakModal(data) {
        activeOrderData = data;

        const noEl = document.getElementById('lacakNoPesanan');
        const tglEl = document.getElementById('lacakTglBeli');

        if (noEl) noEl.textContent = data.id_order;
        if (tglEl) tglEl.textContent = data.date;

        renderProductRows('lacakProductList', data.items);

        document.querySelectorAll('.lacak-step-time').forEach((el) => {
            el.textContent = data.short_date;
        });

        // Status pesanan dari database
        const status = (data.status || 'accepted').toLowerCase();

        const statusSteps = {
            diterima: 1,
            accepted: 1,
            arranging: 2,
            ready: 3,
            completed: 4,
            selesai: 4
        };

        const currentStep = statusSteps[status] || 1;
        const progress = currentStep * 25;

        // Progress bar
        const progressText = document.getElementById('lacakProgressText');
        const progressBar = document.getElementById('lacakProgressBar');

        if (progressText) progressText.textContent = `${progress}%`;
        if (progressBar) progressBar.style.width = `${progress}%`;

        // Badge status utama
        const statusBadge = document.getElementById('lacakStatusBadge');

        const statusLabels = {
            diterima: 'Pesanan dikonfirmasi',
            accepted: 'Pesanan dikonfirmasi',
            arranging: 'Dirangkai',
            ready: 'Siap diambil',
            completed: 'Selesai',
            selesai: 'Selesai'
        };

        if (statusBadge) {
            statusBadge.textContent = statusLabels[status] || 'Sedang berlangsung';
            statusBadge.className = `status-badge ${
                currentStep === 4 ? 'badge-success' : 'badge-warning'
            }`;
        }

        // Update timeline
        const timelineItems = document.querySelectorAll('#modalLacak .timeline-item');

        timelineItems.forEach((item, index) => {
            const step = index + 1;
            const badge = item.querySelector('.timeline-content + .status-badge');

            if (badge) {
                if (step < currentStep) {
                    badge.textContent = 'Selesai';
                    badge.className = 'status-badge badge-success';
                } else if (step === currentStep) {
                    badge.textContent = 'Saat ini';
                    badge.className = 'status-badge badge-warning';
                } else {
                    badge.textContent = 'Menunggu';
                    badge.className = 'status-badge badge-warning';
                }
            }
        });

        modalDetail?.classList.remove('show');
        modalLacak?.classList.add('show');
    }
    // Klik tombol "Lihat Detail Transaksi" / "Lacak Pesanan" pada card order
    document.querySelector('.order-list')?.addEventListener('click', (e) => {
        const detailBtn = e.target.closest('.btn-open-detail');
        const lacakBtn = e.target.closest('.btn-open-lacak');
        if (!detailBtn && !lacakBtn) return;

        const card = e.target.closest('.order-card');
        if (!card || !card.dataset.order) return;

        const orderData = JSON.parse(card.dataset.order);
        if (detailBtn) openDetailModal(orderData);
        if (lacakBtn) openLacakModal(orderData);
    });

    // Tombol "Lihat Detail Transaksi" dari dalam modal Lacak Pesanan
    document.getElementById('btnSwitchToDetail')?.addEventListener('click', () => {
        if (activeOrderData) openDetailModal(activeOrderData);
    });

    // ================= 7. KONTROL UMUM MODAL (BUKA / TUTUP / SWITCH) =================
    document.querySelectorAll('[data-open-modal]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const modal = document.getElementById(btn.dataset.openModal);
            if (modal) modal.classList.add('show');
        });
    });

    document.querySelectorAll('[data-close-modal]').forEach((btn) => {
        btn.addEventListener('click', () => {
            btn.closest('.modal-overlay')?.classList.remove('show');
        });
    });

    document.querySelectorAll('.modal-overlay').forEach((overlay) => {
        overlay.addEventListener('click', (e) => {
            if (e.target === overlay) {
                overlay.classList.remove('show');
            }
        });
    });

    document.querySelectorAll('[data-switch-modal]').forEach((btn) => {
        btn.addEventListener('click', () => {
            btn.closest('.modal-overlay')?.classList.remove('show');
            const targetModal = document.getElementById(btn.dataset.switchModal);
            if (targetModal) targetModal.classList.add('show');
        });
    });

    // ================= 8. INLINE EDITING NAMA & EMAIL =================
    document.querySelectorAll('.btn-inline-edit').forEach((btn) => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();

            const row = btn.closest('.info-row');
            const valueSpan = row.querySelector('.info-value');
            const type = row.dataset.type || 'text';
            const rawValue = row.dataset.raw || valueSpan.textContent.trim();

            valueSpan.style.display = 'none';
            btn.style.display = 'none';

            const inputEl = document.createElement('input');
            inputEl.type = type;
            inputEl.value = rawValue;
            inputEl.className = 'inline-edit-input';

            row.insertBefore(inputEl, btn);
            inputEl.focus();

            let finished = false;
            const finishEdit = (save) => {
                if (finished) return;
                finished = true;

                const newVal = inputEl.value.trim();
                if (save && newVal !== '') {
                    row.dataset.raw = newVal;
                    valueSpan.textContent = newVal;

                    if (row.querySelector('.info-label')?.textContent.trim() === 'Nama') {
                        const sidebarName = document.querySelector('.user-display-name');
                        if (sidebarName) sidebarName.textContent = newVal;
                    }
                }

                inputEl.remove();
                valueSpan.style.display = '';
                btn.style.display = '';
            };

            inputEl.addEventListener('keydown', (ev) => {
                if (ev.key === 'Enter') {
                    ev.preventDefault();
                    finishEdit(true);
                } else if (ev.key === 'Escape') {
                    finishEdit(false);
                }
            });

            inputEl.addEventListener('blur', () => finishEdit(true));
        });
    });
});