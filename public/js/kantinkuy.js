/**
 * KantinKuy — Core Vanilla JavaScript (ES6+ & Fetch API)
 *
 * Menangani:
 * 1. Format Rupiah dengan Intl.NumberFormat('id-ID')
 * 2. Sistem Notifikasi Toast (tambah menu, checkout, batal, error)
 * 3. Modal Live Queue + polling real-time & pembatalan pesanan
 * 4. Filter kategori + pencarian real-time (Fetch API /api/menus)
 * 5. Keranjang responsif (Sticky Sidebar desktop + Slide-over Drawer mobile)
 */

(() => {
    'use strict';

    // Formatter Rupiah standar Indonesia
    const rupiahFormatter = new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
        maximumFractionDigits: 0,
    });

    window.formatRupiah = (amount) => rupiahFormatter.format(Number(amount) || 0);

    const getCsrfToken = () =>
        document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const escapeHtml = (str) =>
        String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');

    // =========================================================================
    // 1. GLOBAL TOAST NOTIFICATION
    // =========================================================================
    window.showToast = (message, type = 'success') => {
        const container = document.getElementById('toast-container');
        if (!container) return;

        const styles = {
            success: 'bg-emerald-600 text-white border-emerald-700',
            error: 'bg-red-600 text-white border-red-700',
            warning: 'bg-orange-500 text-white border-orange-600',
            info: 'bg-slate-800 text-white border-slate-900',
        };

        const icons = {
            success: '&#10003;',
            error: '&#10007;',
            warning: '!',
            info: 'i',
        };

        const toast = document.createElement('div');
        toast.className = `toast-enter pointer-events-auto flex items-start gap-2.5 px-4 py-3 rounded-xl shadow-lg border text-sm font-medium ${styles[type] || styles.info}`;
        toast.innerHTML = `
            <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-white/20 text-xs font-bold shrink-0 mt-0.5">${icons[type] || 'i'}</span>
            <span class="flex-1 leading-snug">${escapeHtml(message)}</span>
            <button type="button" class="text-white/80 hover:text-white text-base leading-none ml-1" aria-label="Tutup">&times;</button>
        `;

        const dismiss = () => {
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(8px)';
            toast.style.transition = 'all 0.2s ease';
            setTimeout(() => toast.remove(), 200);
        };

        toast.querySelector('button')?.addEventListener('click', dismiss);
        container.appendChild(toast);
        setTimeout(dismiss, 4000);
    };

    // =========================================================================
    // 2. LIVE QUEUE MODAL & HEADER BADGE (PEMBELI)
    // =========================================================================
    const liveQueueBtn = document.getElementById('open-live-queue-btn');
    const liveQueueModal = document.getElementById('live-queue-modal');
    const liveQueueBody = document.getElementById('live-queue-body');
    const headerQueueCount = document.getElementById('header-active-queue-count');
    const liveQueuePing = document.getElementById('live-queue-ping');
    let liveQueueTimer = null;

    const statusBadgeClass = (status) => {
        switch (status) {
            case 'diterima':
                return 'bg-slate-100 text-slate-700 border-slate-200';
            case 'disiapkan':
                return 'bg-orange-100 text-orange-700 border-orange-200';
            case 'siap_diambil':
                return 'bg-emerald-100 text-emerald-700 border-emerald-200';
            case 'selesai':
                return 'bg-emerald-600 text-white border-emerald-700';
            case 'dibatalkan':
                return 'bg-red-100 text-red-700 border-red-200';
            default:
                return 'bg-slate-100 text-slate-700 border-slate-200';
        }
    };

    const statusLabelText = (status) => {
        const labels = {
            diterima: 'Diterima',
            disiapkan: 'Sedang Disiapkan',
            siap_diambil: 'Siap Diambil',
            selesai: 'Selesai',
            dibatalkan: 'Dibatalkan',
        };
        return labels[status] || status;
    };

    const renderLiveQueueOrders = (orders) => {
        if (!liveQueueBody) return;

        if (!orders || orders.length === 0) {
            liveQueueBody.innerHTML = `
                <div class="text-center py-10">
                    <div class="w-12 h-12 rounded-2xl bg-slate-200/70 text-slate-500 flex items-center justify-center mx-auto mb-3 text-xl font-bold">#</div>
                    <p class="text-sm font-semibold text-slate-700">Belum ada antrean aktif saat ini.</p>
                    <p class="text-xs text-slate-500 mt-1">Pilih menu dari katalog dan checkout untuk mendapatkan nomor antrean.</p>
                </div>
            `;
            return;
        }

        liveQueueBody.innerHTML = orders
            .map((order) => {
                const stepsHtml = (order.timeline?.steps || [])
                    .map((step) => {
                        const dotCls = step.completed
                            ? 'bg-emerald-500 border-emerald-500 text-white'
                            : 'bg-white border-slate-300 text-slate-400';
                        const textCls = step.current
                            ? 'text-emerald-700 font-bold'
                            : step.completed
                                ? 'text-slate-700 font-medium'
                                : 'text-slate-400';
                        return `
                            <div class="flex-1 flex flex-col items-center text-center">
                                <div class="w-6 h-6 rounded-full border-2 flex items-center justify-center text-[11px] font-bold ${dotCls}">
                                    ${step.completed ? '&#10003;' : '&bull;'}
                                </div>
                                <span class="mt-1.5 text-[11px] leading-tight ${textCls}">${escapeHtml(step.label)}</span>
                            </div>
                        `;
                    })
                    .join('');

                const itemsHtml = (order.items || [])
                    .map(
                        (item) => `
                        <li class="flex justify-between text-xs text-slate-600">
                            <span>${item.qty}x ${escapeHtml(item.nama_menu)}</span>
                            <span class="font-medium text-slate-800">${window.formatRupiah(item.subtotal)}</span>
                        </li>
                    `
                    )
                    .join('');

                const cancelSection = order.timeline?.can_be_cancelled
                    ? `
                        <button type="button"
                                data-cancel-order-url="${escapeHtml(order.cancel_url)}"
                                data-kode="${escapeHtml(order.kode_antrean)}"
                                class="js-live-cancel-btn px-3 py-1.5 rounded-lg text-xs font-semibold bg-red-50 hover:bg-red-100 text-red-600 border border-red-200 transition">
                            Batalkan Pesanan
                        </button>
                    `
                    : `<span class="text-[11px] text-slate-400">Tidak dapat dibatalkan (status: ${escapeHtml(statusLabelText(order.status))})</span>`;

                return `
                    <article class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
                        <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="text-lg font-extrabold text-slate-900">${escapeHtml(order.kode_antrean)}</span>
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold border ${statusBadgeClass(order.status)}">
                                        ${escapeHtml(statusLabelText(order.status))}
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500 mt-0.5">
                                    Pickup: <strong class="text-slate-700">${escapeHtml(order.pickup_time)}</strong> &bull; ${escapeHtml(order.created_at)}
                                </p>
                            </div>
                            <div class="text-right">
                                <span class="block text-[11px] text-slate-400">Total</span>
                                <span class="text-sm font-extrabold text-orange-600">${window.formatRupiah(order.total_harga)}</span>
                            </div>
                        </div>

                        <!-- Timeline 4 Tahap -->
                        <div class="grid grid-cols-4 gap-1 py-4 border-b border-slate-100">
                            ${stepsHtml}
                        </div>

                        <ul class="py-2.5 space-y-1">
                            ${itemsHtml}
                        </ul>

                        ${order.catatan ? `<p class="text-xs text-orange-700 bg-orange-50 border border-orange-100 rounded-lg px-2.5 py-1.5 mb-2.5">Catatan: ${escapeHtml(order.catatan)}</p>` : ''}

                        <div class="pt-2 flex items-center justify-between gap-2">
                            ${cancelSection}
                        </div>
                    </article>
                `;
            })
            .join('');

        // Bind tombol batal di dalam Modal Live Queue
        liveQueueBody.querySelectorAll('.js-live-cancel-btn').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const url = btn.getAttribute('data-cancel-order-url');
                const kode = btn.getAttribute('data-kode');
                if (!confirm(`Yakin ingin membatalkan pesanan ${kode}?`)) return;

                btn.disabled = true;
                try {
                    const res = await fetch(url, {
                        method: 'DELETE',
                        headers: {
                            Accept: 'application/json',
                            'X-CSRF-TOKEN': getCsrfToken(),
                        },
                    });
                    const data = await res.json();
                    if (!res.ok) {
                        window.showToast(data.message || 'Gagal membatalkan pesanan.', 'error');
                    } else {
                        window.showToast(data.message || `Pesanan ${kode} dibatalkan.`, 'warning');
                        await fetchLiveQueue();
                    }
                } catch {
                    window.showToast('Terjadi kesalahan jaringan saat membatalkan pesanan.', 'error');
                } finally {
                    btn.disabled = false;
                }
            });
        });
    };

    const fetchLiveQueue = async () => {
        if (!liveQueueBtn) return;
        const url = liveQueueBtn.getAttribute('data-live-queue-url');
        if (!url) return;

        try {
            const res = await fetch(url, {
                headers: { Accept: 'application/json' },
            });
            if (!res.ok) return;
            const payload = await res.json();
            const activeCount = payload?.data?.active_count ?? 0;

            if (headerQueueCount) headerQueueCount.textContent = String(activeCount);
            if (liveQueuePing) {
                liveQueuePing.classList.toggle('animate-ping', activeCount > 0);
                liveQueuePing.classList.toggle('hidden', activeCount === 0);
            }
            renderLiveQueueOrders(payload?.data?.orders || []);
        } catch {
            // Abaikan error polling background agar tidak mengganggu UX
        }
    };

    const openLiveQueueModal = () => {
        if (!liveQueueModal) return;
        liveQueueModal.classList.remove('hidden');
        liveQueueModal.classList.add('flex');
        fetchLiveQueue();
        if (liveQueueTimer) clearInterval(liveQueueTimer);
        liveQueueTimer = setInterval(fetchLiveQueue, 15000);
    };

    const closeLiveQueueModal = () => {
        if (!liveQueueModal) return;
        liveQueueModal.classList.add('hidden');
        liveQueueModal.classList.remove('flex');
        if (liveQueueTimer) {
            clearInterval(liveQueueTimer);
            liveQueueTimer = null;
        }
    };

    window.openLiveQueueModal = openLiveQueueModal;
    window.refreshLiveQueueBadge = fetchLiveQueue;

    liveQueueBtn?.addEventListener('click', openLiveQueueModal);
    document.getElementById('close-live-queue-btn')?.addEventListener('click', closeLiveQueueModal);
    document.getElementById('close-live-queue-footer-btn')?.addEventListener('click', closeLiveQueueModal);
    document.getElementById('refresh-live-queue-btn')?.addEventListener('click', () => {
        fetchLiveQueue();
        window.showToast('Status antrean diperbarui.', 'info');
    });
    liveQueueModal?.addEventListener('click', (e) => {
        if (e.target === liveQueueModal) closeLiveQueueModal();
    });

    // =========================================================================
    // 3. KATALOG REAL-TIME FILTER & KERANJANG RESPONSIF (HALAMAN KATALOG)
    // =========================================================================
    const catalogRoot = document.getElementById('kantinkuy-catalog-app');
    if (!catalogRoot) return;

    const initialMenus = JSON.parse(catalogRoot.getAttribute('data-menus') || '[]');
    const isPembeli = catalogRoot.getAttribute('data-is-pembeli') === 'true';
    const isGuest = catalogRoot.getAttribute('data-is-guest') === 'true';
    const userId = catalogRoot.getAttribute('data-user-id') || 'guest';
    const checkoutUrl = catalogRoot.getAttribute('data-checkout-url') || '/orders';
    const menusApiUrl = catalogRoot.getAttribute('data-menus-api-url') || '/api/menus';

    const CART_STORAGE_KEY = `kantinkuy_cart_${userId}`;

    let menuMap = new Map(initialMenus.map((m) => [Number(m.id), m]));
    let activeKategori = 'Semua';
    let searchQuery = '';
    let cart = loadCart();

    function loadCart() {
        try {
            const raw = localStorage.getItem(CART_STORAGE_KEY);
            const parsed = raw ? JSON.parse(raw) : [];
            return Array.isArray(parsed) ? parsed : [];
        } catch {
            return [];
        }
    }

    function saveCart() {
        try {
            localStorage.setItem(CART_STORAGE_KEY, JSON.stringify(cart));
        } catch {
            // Ignore storage quota errors
        }
    }

    const menuGrid = document.getElementById('menu-grid');
    const menuEmptyState = document.getElementById('menu-empty-state');
    const menuCountLabel = document.getElementById('menu-count-label');
    const searchInput = document.getElementById('menu-search');
    const categoryTabs = document.querySelectorAll('.js-category-tab');

    // Pencocokan gambar lokal (.png) di folder public/images/ berdasarkan nama menu
    const getMenuImageUrl = (menu) => {
        if (menu.gambar) return menu.gambar;

        const nama = (menu.nama_menu || '').toLowerCase();
        if (nama.includes('ayam geprek')) return '/images/ayam-geprek.png';
        if (nama.includes('es jeruk')) return '/images/es-jeruk.png';
        if (nama.includes('es teh')) return '/images/es-teh.png';
        if (nama.includes('kentang goreng')) return '/images/kentang-goreng.png';
        if (nama.includes('kopi susu')) return '/images/kopi-susu.png';
        if (nama.includes('mie ayam')) return '/images/mie-ayam.png';
        if (nama.includes('nasi goreng')) return '/images/nasi-goreng.png';
        if (nama.includes('pisang cokelat') || nama.includes('pisang coklat')) return '/images/pisang-cokelat.png';
        if (nama.includes('risol mayo')) return '/images/risol-mayo.png';

        return null;
    };

    // Visual placeholder bersih berbasis kategori jika gambar == null
    const categoryVisual = (kategori) => {
        switch (kategori) {
            case 'Makanan':
                return { bg: 'from-orange-100 to-amber-50', badge: 'bg-orange-100 text-orange-700', tag: 'Makanan Berat' };
            case 'Minuman':
                return { bg: 'from-emerald-100 to-teal-50', badge: 'bg-emerald-100 text-emerald-700', tag: 'Minuman Segar' };
            default:
                return { bg: 'from-slate-200 to-slate-100', badge: 'bg-slate-200 text-slate-700', tag: 'Cemilan / Snack' };
        }
    };

    const getCartQty = (menuId) => {
        const found = cart.find((item) => Number(item.menu_id) === Number(menuId));
        return found ? Number(found.qty) : 0;
    };

    const renderMenus = (menus) => {
        if (!menuGrid) return;

        menus.forEach((m) => menuMap.set(Number(m.id), m));

        if (menuCountLabel) {
            menuCountLabel.textContent = `${menus.length} menu ditampilkan`;
        }

        if (menus.length === 0) {
            menuGrid.innerHTML = '';
            menuEmptyState?.classList.remove('hidden');
            return;
        }

        menuEmptyState?.classList.add('hidden');

        menuGrid.innerHTML = menus
            .map((menu) => {
                const visual = categoryVisual(menu.kategori);
                const qtyInCart = getCartQty(menu.id);
                const available = Boolean(menu.is_tersedia);
                const fotoUrl = getMenuImageUrl(menu);

                const imageHeader = fotoUrl
                    ? `<img src="${escapeHtml(fotoUrl)}" alt="${escapeHtml(menu.nama_menu)}" class="w-full h-36 object-cover">`
                    : `
                        <div class="w-full h-36 bg-gradient-to-br ${visual.bg} flex flex-col items-center justify-center p-4 relative">
                            <span class="text-xs font-bold uppercase tracking-widest text-slate-500/80">${escapeHtml(visual.tag)}</span>
                            <span class="mt-1 text-2xl font-extrabold text-slate-800/20 select-none">${escapeHtml(menu.kategori)}</span>
                        </div>
                    `;

                let actionControl = '';
                if (!available) {
                    actionControl = `
                        <button type="button" disabled
                                class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-slate-100 text-slate-400 cursor-not-allowed">
                            Stok Habis
                        </button>
                    `;
                } else if (qtyInCart > 0) {
                    actionControl = `
                        <div class="inline-flex items-center gap-1.5 bg-orange-50 border border-orange-200 rounded-xl p-1">
                            <button type="button" data-action="dec" data-id="${menu.id}"
                                    class="js-cart-action w-7 h-7 rounded-lg bg-white hover:bg-orange-100 text-orange-600 font-bold text-sm shadow-xs transition">-</button>
                            <span class="min-w-[22px] text-center text-xs font-extrabold text-slate-800">${qtyInCart}</span>
                            <button type="button" data-action="inc" data-id="${menu.id}"
                                    class="js-cart-action w-7 h-7 rounded-lg bg-orange-500 hover:bg-orange-600 text-white font-bold text-sm transition">+</button>
                        </div>
                    `;
                } else {
                    actionControl = `
                        <button type="button" data-action="add" data-id="${menu.id}"
                                class="js-cart-action px-3.5 py-2 rounded-xl text-xs font-semibold bg-orange-500 hover:bg-orange-600 text-white shadow-xs transition">
                            + Tambah
                        </button>
                    `;
                }

                return `
                    <article class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs hover:shadow-md transition flex flex-col ${available ? '' : 'opacity-70'}">
                        <div class="relative">
                            ${imageHeader}
                            <span class="absolute top-3 left-3 px-2.5 py-1 rounded-full text-[11px] font-bold ${visual.badge}">
                                ${escapeHtml(menu.kategori)}
                            </span>
                            ${!available ? '<span class="absolute bottom-2.5 right-3 px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-900/80 text-white">Habis</span>' : ''}
                        </div>

                        <div class="p-4 flex-1 flex flex-col">
                            <h3 class="text-base font-bold text-slate-900 leading-snug">${escapeHtml(menu.nama_menu)}</h3>
                            <p class="text-xs text-slate-500 mt-1.5 leading-relaxed flex-1">${escapeHtml(menu.deskripsi)}</p>

                            <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                                <div>
                                    <span class="block text-[10px] font-medium uppercase tracking-wide text-slate-400">Harga</span>
                                    <span class="text-base font-extrabold text-slate-900">${window.formatRupiah(menu.harga)}</span>
                                </div>
                                ${actionControl}
                            </div>
                        </div>
                    </article>
                `;
            })
            .join('');

        bindCatalogActionButtons();
    };

    const bindCatalogActionButtons = () => {
        menuGrid?.querySelectorAll('.js-cart-action').forEach((btn) => {
            btn.addEventListener('click', () => {
                const menuId = Number(btn.getAttribute('data-id'));
                const action = btn.getAttribute('data-action');
                if (action === 'add' || action === 'inc') {
                    addToCart(menuId, action === 'add');
                } else if (action === 'dec') {
                    updateCartQty(menuId, -1);
                }
            });
        });
    };

    // Filter real-time menggunakan Fetch API ke GET /api/menus?kategori=...&q=...
    let searchDebounce = null;
    let currentFilteredMenus = [...initialMenus];

    const fetchFilteredMenus = async () => {
        const params = new URLSearchParams();
        if (activeKategori && activeKategori !== 'Semua') params.set('kategori', activeKategori);
        if (searchQuery.trim() !== '') params.set('q', searchQuery.trim());

        try {
            const res = await fetch(`${menusApiUrl}?${params.toString()}`, {
                headers: { Accept: 'application/json' },
            });
            if (!res.ok) throw new Error('API fallback');
            const json = await res.json();
            currentFilteredMenus = json?.data?.menus || [];
            renderMenus(currentFilteredMenus);
        } catch {
            // Fallback client-side jika offline/error jaringan
            const q = searchQuery.trim().toLowerCase();
            currentFilteredMenus = initialMenus.filter((m) => {
                const matchCat = activeKategori === 'Semua' || m.kategori === activeKategori;
                const matchQ =
                    q === '' ||
                    m.nama_menu.toLowerCase().includes(q) ||
                    m.deskripsi.toLowerCase().includes(q);
                return matchCat && matchQ;
            });
            renderMenus(currentFilteredMenus);
        }
    };

    categoryTabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            activeKategori = tab.getAttribute('data-kategori') || 'Semua';
            categoryTabs.forEach((t) => {
                const isActive = t === tab;
                t.classList.toggle('bg-orange-500', isActive);
                t.classList.toggle('text-white', isActive);
                t.classList.toggle('shadow-xs', isActive);
                t.classList.toggle('bg-white', !isActive);
                t.classList.toggle('text-slate-600', !isActive);
                t.classList.toggle('border', !isActive);
                t.classList.toggle('border-slate-200', !isActive);
            });
            fetchFilteredMenus();
        });
    });

    searchInput?.addEventListener('input', (e) => {
        searchQuery = e.target.value || '';
        clearTimeout(searchDebounce);
        searchDebounce = setTimeout(fetchFilteredMenus, 180);
    });

    // =========================================================================
    // 4. CART STATE MANAGEMENT & RENDERING (DESKTOP SIDEBAR + MOBILE DRAWER)
    // =========================================================================
    function addToCart(menuId, showAddToast = true) {
        const menu = menuMap.get(menuId);
        if (!menu || !menu.is_tersedia) return;

        const existing = cart.find((item) => Number(item.menu_id) === menuId);
        if (existing) {
            if (existing.qty >= 50) {
                window.showToast('Maksimal 50 porsi per menu.', 'warning');
                return;
            }
            existing.qty += 1;
        } else {
            cart.push({
                menu_id: menuId,
                nama_menu: menu.nama_menu,
                harga: Number(menu.harga),
                qty: 1,
            });
        }

        saveCart();
        renderCart();
        renderMenus(currentFilteredMenus);

        if (showAddToast) {
            window.showToast(`"${menu.nama_menu}" ditambahkan ke keranjang.`, 'success');
        }
    }

    function updateCartQty(menuId, delta) {
        const idx = cart.findIndex((item) => Number(item.menu_id) === menuId);
        if (idx === -1) return;

        const nextQty = cart[idx].qty + delta;
        if (nextQty <= 0) {
            const removedName = cart[idx].nama_menu;
            cart.splice(idx, 1);
            window.showToast(`"${removedName}" dihapus dari keranjang.`, 'info');
        } else if (nextQty <= 50) {
            cart[idx].qty = nextQty;
        }

        saveCart();
        renderCart();
        renderMenus(currentFilteredMenus);
    }

    function clearCart() {
        cart = [];
        saveCart();
        renderCart();
        renderMenus(currentFilteredMenus);
    }

    const renderCartIntoContainer = (itemsContainer, totalEl, countBadgeEl, submitBtn) => {
        if (!itemsContainer) return;

        const totalQty = cart.reduce((sum, item) => sum + Number(item.qty), 0);
        const totalPrice = cart.reduce((sum, item) => sum + Number(item.harga) * Number(item.qty), 0);

        if (countBadgeEl) countBadgeEl.textContent = String(totalQty);
        if (totalEl) totalEl.textContent = window.formatRupiah(totalPrice);
        if (submitBtn) submitBtn.disabled = cart.length === 0;

        if (cart.length === 0) {
            itemsContainer.innerHTML = `
                <div class="text-center py-8 px-3">
                    <div class="w-11 h-11 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-2.5 text-lg font-bold">0</div>
                    <p class="text-sm font-semibold text-slate-600">Keranjang masih kosong</p>
                    <p class="text-xs text-slate-400 mt-1">Klik tombol <strong>+ Tambah</strong> pada menu favorit Anda.</p>
                </div>
            `;
            return;
        }

        itemsContainer.innerHTML = cart
            .map(
                (item) => `
                <div class="flex items-start justify-between gap-2.5 py-2.5 border-b border-slate-100 last:border-b-0">
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-bold text-slate-800 truncate">${escapeHtml(item.nama_menu)}</p>
                        <p class="text-[11px] text-slate-500">${window.formatRupiah(item.harga)} &times; ${item.qty}</p>
                    </div>
                    <div class="flex flex-col items-end gap-1 shrink-0">
                        <span class="text-xs font-extrabold text-slate-900">${window.formatRupiah(item.harga * item.qty)}</span>
                        <div class="inline-flex items-center gap-1 bg-slate-100 rounded-lg p-0.5">
                            <button type="button" data-cart-dec="${item.menu_id}"
                                    class="w-6 h-6 rounded-md bg-white hover:bg-slate-200 text-slate-700 text-xs font-bold transition">-</button>
                            <span class="min-w-[18px] text-center text-[11px] font-bold">${item.qty}</span>
                            <button type="button" data-cart-inc="${item.menu_id}"
                                    class="w-6 h-6 rounded-md bg-orange-500 hover:bg-orange-600 text-white text-xs font-bold transition">+</button>
                        </div>
                    </div>
                </div>
            `
            )
            .join('');

        itemsContainer.querySelectorAll('[data-cart-dec]').forEach((btn) => {
            btn.addEventListener('click', () => updateCartQty(Number(btn.getAttribute('data-cart-dec')), -1));
        });
        itemsContainer.querySelectorAll('[data-cart-inc]').forEach((btn) => {
            btn.addEventListener('click', () => updateCartQty(Number(btn.getAttribute('data-cart-inc')), 1));
        });
    };

    const renderCart = () => {
        const totalQty = cart.reduce((sum, item) => sum + Number(item.qty), 0);
        const totalPrice = cart.reduce((sum, item) => sum + Number(item.harga) * Number(item.qty), 0);

        // Desktop sticky sidebar
        renderCartIntoContainer(
            document.getElementById('desktop-cart-items'),
            document.getElementById('desktop-cart-total'),
            document.getElementById('desktop-cart-count'),
            document.getElementById('desktop-checkout-btn')
        );

        // Mobile slide-over drawer
        renderCartIntoContainer(
            document.getElementById('mobile-cart-items'),
            document.getElementById('mobile-cart-total'),
            document.getElementById('mobile-cart-count'),
            document.getElementById('mobile-checkout-btn')
        );

        // Mobile floating bar
        const mobileBar = document.getElementById('mobile-cart-bar');
        const mobileBarCount = document.getElementById('mobile-bar-count');
        const mobileBarTotal = document.getElementById('mobile-bar-total');
        if (mobileBarCount) mobileBarCount.textContent = `${totalQty} item`;
        if (mobileBarTotal) mobileBarTotal.textContent = window.formatRupiah(totalPrice);
        if (mobileBar) {
            mobileBar.classList.toggle('hidden', totalQty === 0);
            mobileBar.classList.toggle('flex', totalQty > 0);
        }
    };

    // Mobile slide-over drawer controls
    const mobileDrawer = document.getElementById('mobile-cart-drawer');
    const openMobileDrawer = () => {
        mobileDrawer?.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    };
    const closeMobileDrawer = () => {
        mobileDrawer?.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    };

    document.getElementById('open-mobile-cart-btn')?.addEventListener('click', openMobileDrawer);
    document.getElementById('close-mobile-cart-btn')?.addEventListener('click', closeMobileDrawer);
    document.getElementById('mobile-cart-backdrop')?.addEventListener('click', closeMobileDrawer);

    // =========================================================================
    // 5. CHECKOUT VIA FETCH API (POST /orders)
    // =========================================================================
    const bindCheckoutForm = (formId, pickupId, catatanId, submitBtnId) => {
        const form = document.getElementById(formId);
        if (!form) return;

        form.addEventListener('submit', async (e) => {
            e.preventDefault();

            if (!isPembeli) {
                window.showToast(
                    isGuest
                        ? 'Silakan login sebagai Pembeli untuk menyelesaikan checkout.'
                        : 'Akun Admin/Dapur tidak dapat melakukan checkout pesanan.',
                    'warning'
                );
                return;
            }

            if (cart.length === 0) {
                window.showToast('Keranjang masih kosong. Pilih minimal 1 menu.', 'warning');
                return;
            }

            const pickupTime = document.getElementById(pickupId)?.value || '';
            const catatan = document.getElementById(catatanId)?.value || '';
            const submitBtn = document.getElementById(submitBtnId);

            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.dataset.originalText = submitBtn.textContent;
                submitBtn.textContent = 'Memproses pesanan...';
            }

            try {
                const res = await fetch(checkoutUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                    },
                    body: JSON.stringify({
                        pickup_time: pickupTime,
                        catatan,
                        items: cart.map((item) => ({
                            menu_id: Number(item.menu_id),
                            qty: Number(item.qty),
                        })),
                    }),
                });

                const payload = await res.json();

                if (!res.ok) {
                    const firstErr = payload?.errors
                        ? Object.values(payload.errors).flat()[0]
                        : payload?.message;
                    window.showToast(firstErr || 'Checkout gagal. Periksa kembali pesanan Anda.', 'error');
                    return;
                }

                // Sukses: kosongkan keranjang, reset catatan, tampilkan toast & buka Live Queue
                clearCart();
                const noteEl = document.getElementById(catatanId);
                if (noteEl) noteEl.value = '';
                closeMobileDrawer();

                window.showToast(
                    payload.message || `Pesanan ${payload?.data?.kode_antrean || ''} berhasil dibuat!`,
                    'success'
                );

                await fetchLiveQueue();
                openLiveQueueModal();
            } catch {
                window.showToast('Gagal terhubung ke server. Coba lagi sesaat.', 'error');
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = cart.length === 0;
                    submitBtn.textContent = submitBtn.dataset.originalText || 'Buat Pesanan Preorder';
                }
            }
        });
    };

    bindCheckoutForm('desktop-checkout-form', 'desktop-pickup-time', 'desktop-catatan', 'desktop-checkout-btn');
    bindCheckoutForm('mobile-checkout-form', 'mobile-pickup-time', 'mobile-catatan', 'mobile-checkout-btn');

    // Render awal katalog & keranjang saat halaman dimuat
    renderMenus(initialMenus);
    renderCart();
})();