(function () {
    const CART_KEY = 'bempDanusCart';
    const ORDER_KEY = 'bempDanusLastOrder';

    const isCatalogPage = Boolean(document.getElementById('productContainer'));
    const isDetailPage = Boolean(document.getElementById('addToCartButton'));
    const isCheckoutPage = Boolean(document.getElementById('create-order'));
    const isConfirmPage = Boolean(document.getElementById('confirmationItems'));

    if (!isCatalogPage && !isDetailPage && !isCheckoutPage && !isConfirmPage) return;

    const rupiah = (n) => 'Rp' + Number(n || 0).toLocaleString('id-ID');
    const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;',
    }[c]));

    const getCart = () => {
        try {
            const raw = JSON.parse(localStorage.getItem(CART_KEY));
            return Array.isArray(raw) ? raw : [];
        } catch {
            return [];
        }
    };

    const saveCart = (cart) => localStorage.setItem(CART_KEY, JSON.stringify(cart));

    const fetchJson = async (url, options = {}) => {
        const res = await fetch(url, {
            ...options,
            headers: {
                Accept: 'application/json',
                ...(options.headers || {}),
            },
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) {
            const firstErr = data.errors ? Object.values(data.errors).flat()[0] : null;
            throw new Error(firstErr || data.message || 'Permintaan gagal diproses.');
        }
        return data;
    };

    const resolveImg = (menu) => menu.foto_url || '/frontend/assets/es-teh-manis.jpg';

    // 1. HALAMAN KATALOG DANUS (/danus)
    if (isCatalogPage) {
        let menus = [];
        let selectedCategory = 'all';

        const updateCartBar = () => {
            const cart = getCart();
            const count = cart.reduce((s, i) => s + Number(i.quantity || 0), 0);
            const total = cart.reduce((s, i) => s + Number(i.price || 0) * Number(i.quantity || 0), 0);
            const countEl = document.getElementById('cartCount');
            const totalEl = document.getElementById('cartTotal');
            if (countEl) countEl.textContent = `${count} produk di keranjang`;
            if (totalEl) totalEl.textContent = rupiah(total);
        };

        const renderProducts = () => {
            const container = document.getElementById('productContainer');
            const emptyMsg = document.getElementById('emptyMessage');
            const keyword = (document.getElementById('searchProduct')?.value || '').toLowerCase();
            if (!container) return;

            const filtered = menus.filter((m) => {
                const cat = (m.kategori || 'makanan').toLowerCase();
                const matchCat = selectedCategory === 'all' || cat === selectedCategory;
                const matchName = (m.nama_produk || '').toLowerCase().includes(keyword);
                return matchCat && matchName;
            });

            if (emptyMsg) emptyMsg.hidden = filtered.length !== 0;

            container.innerHTML = filtered.map((m) => {
                const stok = Number(m.stok || 0);
                const habis = !m.aktif || stok <= 0;
                const badgeCls = habis ? 'stock-empty' : (stok <= 3 ? 'stock-low' : 'stock-available');
                const badgeText = habis ? 'Sold Out' : (stok <= 3 ? 'Stok menipis' : 'Tersedia');
                const stokDesc = habis ? 'Stok habis' : `Stok: ${stok} ${esc(m.satuan || 'porsi')}`;

                return `
                    <article class="danus-card-new" data-category="${esc((m.kategori || '').toLowerCase())}" data-name="${esc((m.nama_produk || '').toLowerCase())}">
                        <div class="danus-image-new">
                            <img src="${esc(resolveImg(m))}" alt="${esc(m.nama_produk)}" onerror="this.src='/frontend/assets/es-teh-manis.jpg'">
                        </div>
                        <div class="danus-info-new">
                            <h3>${esc(m.nama_produk)}</h3>
                            <p class="danus-price-new">${rupiah(m.harga)}</p>
                            <span class="stock-badge ${badgeCls}">${badgeText}</span>
                            <p class="stock-description">${stokDesc}</p>
                            <button class="btn-add-new" data-id="${m.id_menu}" ${habis ? 'disabled' : ''}>
                                ${habis ? 'Stok Habis' : '+ Tambah'}
                            </button>
                            <a href="/danus/produk?id=${m.id_menu}&product=${encodeURIComponent(m.slug || '')}" class="btn-detail-new">
                                Lihat Detail &rarr;
                            </a>
                        </div>
                    </article>
                `;
            }).join('');

            container.querySelectorAll('.btn-add-new:not(:disabled)').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const idMenu = Number(btn.dataset.id);
                    const prod = menus.find((x) => Number(x.id_menu) === idMenu);
                    if (!prod) return;

                    const cart = getCart();
                    const existing = cart.find((item) => Number(item.id_menu) === idMenu || item.name === prod.nama_produk);
                    const maxStok = Math.min(Number(prod.stok || 0), 20);

                    if (existing) {
                        if (existing.quantity >= maxStok) {
                            alert('Jumlah pesanan sudah mencapai batas stok/maksimal.');
                            return;
                        }
                        existing.id_menu = prod.id_menu;
                        existing.quantity += 1;
                    } else {
                        cart.push({
                            id_menu: prod.id_menu,
                            slug: prod.slug,
                            name: prod.nama_produk,
                            price: Number(prod.harga),
                            quantity: 1,
                            stock: Number(prod.stok),
                            image: resolveImg(prod),
                        });
                    }

                    saveCart(cart);
                    updateCartBar();
                });
            });
        };

        document.addEventListener('DOMContentLoaded', async () => {
            document.querySelectorAll('.danus-filter-btn').forEach((btn) => {
                btn.addEventListener('click', () => {
                    document.querySelectorAll('.danus-filter-btn').forEach((b) => b.classList.remove('active'));
                    btn.classList.add('active');
                    selectedCategory = btn.dataset.category || 'all';
                    renderProducts();
                });
            });

            document.getElementById('searchProduct')?.addEventListener('input', renderProducts);

            document.getElementById('checkoutButton')?.addEventListener('click', () => {
                if (getCart().length === 0) {
                    alert('Keranjang masih kosong. Silakan pilih produk terlebih dahulu.');
                    return;
                }
                window.location.href = '/danus/checkout';
            });

            updateCartBar();

            try {
                const [menuRes, cfgRes] = await Promise.all([
                    fetchJson('/api/danus/menu'),
                    fetchJson('/api/danus/pengaturan').catch(() => null),
                ]);
                menus = menuRes.data?.menu || menuRes.data || [];
                renderProducts();

                const event = cfgRes?.data;
                if (event?.lokasi_pengambilan) {
                    const locEl = document.querySelectorAll('.danus-information-item p')[1];
                    if (locEl) locEl.textContent = event.lokasi_pengambilan;
                }
            } catch (err) {
                console.error(err);
            }
        });
    }

    // 2. HALAMAN DETAIL PRODUK (/danus/produk)
    if (isDetailPage) {
        document.addEventListener('DOMContentLoaded', async () => {
            try {
                const res = await fetchJson('/api/danus/menu');
                const menus = res.data?.menu || res.data || [];
                const params = new URLSearchParams(window.location.search);
                const idParam = params.get('id');
                const slugParam = params.get('product');

                const product = menus.find((m) =>
                    (idParam && String(m.id_menu) === String(idParam)) ||
                    (slugParam && m.slug === slugParam)
                ) || menus[0];

                if (!product) return;

                let quantity = 1;
                const stock = Number(product.stok || 0);
                const maxQty = Math.min(stock, 20);

                document.getElementById('productImage').src = resolveImg(product);
                document.getElementById('productName').textContent = product.nama_produk;
                document.getElementById('breadcrumbProduct').textContent = product.nama_produk;
                document.getElementById('productPrice').textContent = rupiah(product.harga);
                document.getElementById('productCategory').textContent = product.kategori || 'Danus';
                document.getElementById('productDescription').textContent = product.deskripsi || 'Produk Danus BEMP Ilmu Komputer.';

                const stockBadge = document.getElementById('productStockBadge');
                const stockText = document.getElementById('productStockText');
                const addBtn = document.getElementById('addToCartButton');
                const qtyInput = document.getElementById('productQuantity');
                const subEl = document.getElementById('productSubtotal');
                const msgEl = document.getElementById('detailMessage');

                if (stock <= 0 || !product.aktif) {
                    stockBadge.textContent = 'Sold Out';
                    stockBadge.classList.add('stock-empty');
                    stockText.textContent = 'Stok sedang habis';
                    addBtn.disabled = true;
                    addBtn.textContent = 'Stok Habis';
                } else if (stock <= 3) {
                    stockBadge.textContent = 'Stok Menipis';
                    stockBadge.classList.add('stock-low');
                    stockText.textContent = `Tersisa ${stock} produk`;
                } else {
                    stockBadge.textContent = 'Tersedia';
                    stockBadge.classList.add('stock-available');
                    stockText.textContent = `Stok: ${stock} produk`;
                }

                const updateSubtotal = () => {
                    qtyInput.value = quantity;
                    subEl.textContent = rupiah(Number(product.harga) * quantity);
                };

                document.getElementById('decreaseQuantity')?.addEventListener('click', () => {
                    if (quantity > 1) {
                        quantity -= 1;
                        updateSubtotal();
                    }
                });

                document.getElementById('increaseQuantity')?.addEventListener('click', () => {
                    if (quantity < maxQty) {
                        quantity += 1;
                        updateSubtotal();
                    } else {
                        msgEl.textContent = 'Jumlah sudah mencapai batas stok/maksimal.';
                    }
                });

                addBtn?.addEventListener('click', () => {
                    const cart = getCart();
                    const existing = cart.find((i) => Number(i.id_menu) === Number(product.id_menu) || i.name === product.nama_produk);
                    const currentQty = existing ? Number(existing.quantity) : 0;

                    if (currentQty + quantity > maxQty) {
                        msgEl.textContent = 'Jumlah melebihi stok yang tersedia.';
                        return;
                    }

                    if (existing) {
                        existing.id_menu = product.id_menu;
                        existing.quantity += quantity;
                    } else {
                        cart.push({
                            id_menu: product.id_menu,
                            slug: product.slug,
                            name: product.nama_produk,
                            price: Number(product.harga),
                            quantity,
                            stock,
                            image: resolveImg(product),
                        });
                    }

                    saveCart(cart);
                    msgEl.textContent = `${product.nama_produk} berhasil ditambahkan ke keranjang!`;
                    msgEl.classList.add('success');
                });

                updateSubtotal();
            } catch (err) {
                console.error(err);
            }
        });
    }

    // 3. HALAMAN CHECKOUT (/danus/checkout)
    if (isCheckoutPage) {
        let cart = getCart();

        const getTotal = () => cart.reduce((sum, item) => sum + Number(item.price) * Number(item.quantity), 0);

        const renderCart = () => {
            const cartList = document.getElementById('checkout-cart-list');
            const summaryList = document.getElementById('checkout-summary-list');
            if (!cartList || !summaryList) return;

            cartList.innerHTML = '';
            summaryList.innerHTML = '';

            if (cart.length === 0) {
                cartList.innerHTML = '<div class="empty-cart">Keranjang Anda masih kosong. <a href="/danus">Lihat produk Danus</a></div>';
            }

            cart.forEach((item, index) => {
                const subtotal = Number(item.price) * Number(item.quantity);
                const imgSrc = item.image
                    ? (item.image.startsWith('http') || item.image.startsWith('/') ? item.image : `/frontend/${item.image}`)
                    : '';

                const row = document.createElement('div');
                row.className = 'checkout-cart-item';
                row.innerHTML = `
                    <div class="cart-product-image">
                        ${imgSrc ? `<img src="${esc(imgSrc)}" alt="${esc(item.name)}" onerror="this.style.display='none'">` : '<span>Foto</span>'}
                    </div>
                    <div class="cart-product-info">
                        <strong>${esc(item.name)}</strong>
                        <p>${rupiah(item.price)}</p>
                    </div>
                    <div class="cart-quantity">
                        <button type="button" onclick="changeQuantity(${index}, -1)">&minus;</button>
                        <span>${item.quantity}</span>
                        <button type="button" onclick="changeQuantity(${index}, 1)">+</button>
                    </div>
                    <strong class="cart-subtotal">${rupiah(subtotal)}</strong>
                    <button type="button" class="cart-remove" onclick="removeItem(${index})">Hapus</button>
                `;
                cartList.appendChild(row);

                const sumRow = document.createElement('div');
                sumRow.className = 'summary-item';
                sumRow.innerHTML = `<span>${esc(item.name)} &times; ${item.quantity}</span><strong>${rupiah(subtotal)}</strong>`;
                summaryList.appendChild(sumRow);
            });

            document.getElementById('checkout-total').textContent = rupiah(getTotal());
            saveCart(cart);
        };

        window.changeQuantity = (index, delta) => {
            if (!cart[index]) return;
            cart[index].quantity += delta;
            if (cart[index].quantity <= 0) cart.splice(index, 1);
            renderCart();
        };

        window.removeItem = (index) => {
            cart.splice(index, 1);
            renderCart();
        };

        const updateReceiveMethod = () => {
            const selected = document.querySelector('input[name="receive-method"]:checked')?.value || 'pickup';
            const pickupOpt = document.getElementById('pickup-option');
            const deliveryOpt = document.getElementById('delivery-option');
            const pickupDet = document.getElementById('pickup-detail');
            const deliveryDet = document.getElementById('delivery-detail');
            const sumMethod = document.getElementById('summary-receive-method');
            const sumDetail = document.getElementById('summary-receive-detail');

            if (selected === 'delivery') {
                pickupOpt?.classList.remove('selected');
                deliveryOpt?.classList.add('selected');
                if (pickupDet) pickupDet.style.display = 'none';
                if (deliveryDet) deliveryDet.style.display = 'block';
                const addr = document.getElementById('delivery-address')?.value.trim() || 'Alamat pemesan';
                const time = document.getElementById('delivery-time')?.value || '-';
                if (sumMethod) sumMethod.textContent = 'Diantar ke Lokasi Pemesan';
                if (sumDetail) sumDetail.textContent = `Jam ${time} • ${addr}`;
            } else {
                deliveryOpt?.classList.remove('selected');
                pickupOpt?.classList.add('selected');
                if (deliveryDet) deliveryDet.style.display = 'none';
                if (pickupDet) pickupDet.style.display = 'block';
                const time = document.getElementById('pickup-time')?.value || '12.00 - 14.00';
                if (sumMethod) sumMethod.textContent = 'Ambil di Tempat';
                if (sumDetail) sumDetail.textContent = `Jam ${time} • Lobi Gedung Dewi Sartika, UNJ`;
            }
        };

        const extractHourMinute = (raw) => {
            const m = String(raw || '').match(/(\d{1,2})[:.](\d{2})/);
            if (!m) return null;
            return `${m[1].padStart(2, '0')}:${m[2]}`;
        };

        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('input[name="receive-method"]').forEach((r) => {
                r.addEventListener('change', updateReceiveMethod);
            });
            ['pickup-time', 'delivery-address', 'delivery-time'].forEach((id) => {
                document.getElementById(id)?.addEventListener('input', updateReceiveMethod);
                document.getElementById(id)?.addEventListener('change', updateReceiveMethod);
            });

            renderCart();
            updateReceiveMethod();

            const submitBtn = document.getElementById('create-order');
            submitBtn?.addEventListener('click', async () => {
                if (cart.length === 0) {
                    alert('Keranjang masih kosong.');
                    return;
                }

                const name = document.getElementById('customer-name').value.trim();
                const phone = document.getElementById('customer-phone').value.trim();
                if (!name) {
                    alert('Nama lengkap wajib diisi.');
                    document.getElementById('customer-name').focus();
                    return;
                }
                if (!/^(08|62)[0-9]{8,13}$/.test(phone)) {
                    alert('Masukkan nomor WhatsApp yang benar (diawali 08 atau 62).');
                    document.getElementById('customer-phone').focus();
                    return;
                }

                const receiveMethod = document.querySelector('input[name="receive-method"]:checked')?.value || 'pickup';
                let jamRaw = '';
                let alamat = null;

                if (receiveMethod === 'pickup') {
                    jamRaw = document.getElementById('pickup-time')?.value || '';
                    if (!jamRaw) {
                        alert('Silakan pilih jam pengambilan.');
                        return;
                    }
                } else {
                    alamat = document.getElementById('delivery-address')?.value.trim() || '';
                    jamRaw = document.getElementById('delivery-time')?.value || '';
                    if (!alamat) {
                        alert('Lokasi pengantaran wajib diisi.');
                        return;
                    }
                    if (!jamRaw) {
                        alert('Silakan pilih jam pengantaran.');
                        return;
                    }
                }

                const paymentMethod = (document.querySelector('input[name="payment-method"]:checked')?.value || 'TUNAI').toUpperCase();

                submitBtn.disabled = true;
                submitBtn.textContent = 'Memproses Pesanan...';

                try {
                    let menus = [];
                    if (cart.some((i) => !i.id_menu)) {
                        const mRes = await fetchJson('/api/danus/menu');
                        menus = mRes.data?.menu || mRes.data || [];
                    }

                    const itemsPayload = cart.map((item) => {
                        let idMenu = item.id_menu;
                        if (!idMenu) {
                            const found = menus.find((m) => m.nama_produk.toLowerCase() === String(item.name).toLowerCase());
                            idMenu = found?.id_menu;
                        }
                        return { id_menu: Number(idMenu), jumlah: Number(item.quantity) };
                    });

                    if (itemsPayload.some((i) => !i.id_menu)) {
                        throw new Error('Ada produk di keranjang yang sudah tidak tersedia. Silakan pilih ulang di halaman Danus.');
                    }

                    const res = await fetchJson('/api/danus/pesanan', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            nama_pembeli: name,
                            no_whatsapp: phone,
                            metode_pembayaran: paymentMethod,
                            metode_penerimaan: receiveMethod === 'delivery' ? 'ANTAR' : 'AMBIL',
                            jam_penerimaan: extractHourMinute(jamRaw),
                            lokasi_pengantaran: alamat,
                            items: itemsPayload,
                        }),
                    });

                    const created = res.data || {};
                    localStorage.setItem(ORDER_KEY, JSON.stringify({
                        ...created,
                        phone,
                        scheduleDisplay: jamRaw,
                    }));
                    localStorage.removeItem(CART_KEY);

                    window.location.href = `/danus/konfirmasi?kode=${encodeURIComponent(created.kode_pesanan)}`;
                } catch (err) {
                    alert(err.message || 'Gagal membuat pesanan danus.');
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Buat Pesanan \u2192';
                }
            });
        });
    }

    // 4. HALAMAN KONFIRMASI PESANAN (/danus/konfirmasi)
    if (isConfirmPage) {
        document.addEventListener('DOMContentLoaded', async () => {
            let localOrder = null;
            try {
                localOrder = JSON.parse(localStorage.getItem(ORDER_KEY));
            } catch {
                localOrder = null;
            }

            const params = new URLSearchParams(window.location.search);
            const kodeParam = params.get('kode') || localOrder?.kode_pesanan;

            let order = localOrder;
            if (kodeParam) {
                try {
                    const res = await fetchJson(`/api/danus/pesanan/${encodeURIComponent(kodeParam)}`);
                    order = { ...(localOrder || {}), ...(res.data || {}) };
                    localStorage.setItem(ORDER_KEY, JSON.stringify(order));
                } catch (err) {
                    console.error(err);
                }
            }

            if (!order) {
                document.getElementById('confirmationItems').innerHTML = '<p class="empty-order">Data pesanan tidak ditemukan.</p>';
                return;
            }

            const code = order.kode_pesanan || '-';
            const items = order.items || [];
            const total = Number(order.total || 0);

            document.getElementById('orderCode').textContent = code;
            document.getElementById('confirmationTotal').textContent = rupiah(total);
            document.getElementById('paymentAmount').textContent = rupiah(total);
            document.getElementById('customerName').textContent = `${order.nama_pembeli || '-'}${order.phone ? ' • ' + order.phone : ''}`;
            document.getElementById('receiveSchedule').textContent = order.jam_penerimaan || order.scheduleDisplay || '-';

            document.getElementById('confirmationItems').innerHTML = items.length === 0
                ? '<p class="empty-order">Detail produk tidak tersedia.</p>'
                : items.map((i) => `
                    <div class="confirmation-item" style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid #eee;">
                        <div>
                            <strong>${esc(i.nama_produk)}</strong>
                            <small style="display:block;color:#666;">${i.jumlah} &times; ${rupiah(i.harga_satuan)}</small>
                        </div>
                        <strong>${rupiah(i.subtotal)}</strong>
                    </div>
                `).join('');

            const isDelivery = String(order.metode_penerimaan || '').toUpperCase() === 'ANTAR';
            if (isDelivery) {
                document.getElementById('receiveMethod').textContent = 'Diantar';
                document.getElementById('pickupLocation').textContent = 'Pengantaran ke lokasi pemesan';



@'
(function () {
    const CART_KEY = 'bempDanusCart';
    const ORDER_KEY = 'bempDanusLastOrder';

    const isCatalogPage = Boolean(document.getElementById('productContainer'));
    const isDetailPage = Boolean(document.getElementById('addToCartButton'));
    const isCheckoutPage = Boolean(document.getElementById('create-order'));
    const isConfirmPage = Boolean(document.getElementById('confirmationItems'));

    if (!isCatalogPage && !isDetailPage && !isCheckoutPage && !isConfirmPage) return;

    const rupiah = (n) => 'Rp' + Number(n || 0).toLocaleString('id-ID');
    const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;',
    }[c]));

    const getCart = () => {
        try {
            const raw = JSON.parse(localStorage.getItem(CART_KEY));
            return Array.isArray(raw) ? raw : [];
        } catch {
            return [];
        }
    };

    const saveCart = (cart) => localStorage.setItem(CART_KEY, JSON.stringify(cart));

    const fetchJson = async (url, options = {}) => {
        const res = await fetch(url, {
            ...options,
            headers: {
                Accept: 'application/json',
                ...(options.headers || {}),
            },
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) {
            const firstErr = data.errors ? Object.values(data.errors).flat()[0] : null;
            throw new Error(firstErr || data.message || 'Permintaan gagal diproses.');
        }
        return data;
    };

    const resolveImg = (menu) => menu.foto_url || '/frontend/assets/es-teh-manis.jpg';

    // 1. HALAMAN KATALOG DANUS (/danus)
    if (isCatalogPage) {
        let menus = [];
        let selectedCategory = 'all';

        const updateCartBar = () => {
            const cart = getCart();
            const count = cart.reduce((s, i) => s + Number(i.quantity || 0), 0);
            const total = cart.reduce((s, i) => s + Number(i.price || 0) * Number(i.quantity || 0), 0);
            const countEl = document.getElementById('cartCount');
            const totalEl = document.getElementById('cartTotal');
            if (countEl) countEl.textContent = `${count} produk di keranjang`;
            if (totalEl) totalEl.textContent = rupiah(total);
        };

        const renderProducts = () => {
            const container = document.getElementById('productContainer');
            const emptyMsg = document.getElementById('emptyMessage');
            const keyword = (document.getElementById('searchProduct')?.value || '').toLowerCase();
            if (!container) return;

            const filtered = menus.filter((m) => {
                const cat = (m.kategori || 'makanan').toLowerCase();
                const matchCat = selectedCategory === 'all' || cat === selectedCategory;
                const matchName = (m.nama_produk || '').toLowerCase().includes(keyword);
                return matchCat && matchName;
            });

            if (emptyMsg) emptyMsg.hidden = filtered.length !== 0;

            container.innerHTML = filtered.map((m) => {
                const stok = Number(m.stok || 0);
                const habis = !m.aktif || stok <= 0;
                const badgeCls = habis ? 'stock-empty' : (stok <= 3 ? 'stock-low' : 'stock-available');
                const badgeText = habis ? 'Sold Out' : (stok <= 3 ? 'Stok menipis' : 'Tersedia');
                const stokDesc = habis ? 'Stok habis' : `Stok: ${stok} ${esc(m.satuan || 'porsi')}`;

                return `
                    <article class="danus-card-new" data-category="${esc((m.kategori || '').toLowerCase())}" data-name="${esc((m.nama_produk || '').toLowerCase())}">
                        <div class="danus-image-new">
                            <img src="${esc(resolveImg(m))}" alt="${esc(m.nama_produk)}" onerror="this.src='/frontend/assets/es-teh-manis.jpg'">
                        </div>
                        <div class="danus-info-new">
                            <h3>${esc(m.nama_produk)}</h3>
                            <p class="danus-price-new">${rupiah(m.harga)}</p>
                            <span class="stock-badge ${badgeCls}">${badgeText}</span>
                            <p class="stock-description">${stokDesc}</p>
                            <button class="btn-add-new" data-id="${m.id_menu}" ${habis ? 'disabled' : ''}>
                                ${habis ? 'Stok Habis' : '+ Tambah'}
                            </button>
                            <a href="/danus/produk?id=${m.id_menu}&product=${encodeURIComponent(m.slug || '')}" class="btn-detail-new">
                                Lihat Detail &rarr;
                            </a>
                        </div>
                    </article>
                `;
            }).join('');

            container.querySelectorAll('.btn-add-new:not(:disabled)').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const idMenu = Number(btn.dataset.id);
                    const prod = menus.find((x) => Number(x.id_menu) === idMenu);
                    if (!prod) return;
                    const cart = getCart();
                    const existing = cart.find((item) => Number(item.id_menu) === idMenu || item.name === prod.nama_produk);
                    const maxStok = Math.min(Number(prod.stok || 0), 20);
                    if (existing) {
                        if (existing.quantity >= maxStok) { alert('Jumlah pesanan sudah mencapai batas stok/maksimal.'); return; }
                        existing.id_menu = prod.id_menu;
                        existing.quantity += 1;
                    } else {
                        cart.push({ id_menu: prod.id_menu, slug: prod.slug, name: prod.nama_produk, price: Number(prod.harga), quantity: 1, stock: Number(prod.stok), image: resolveImg(prod) });
                    }
                    saveCart(cart);
                    updateCartBar();
                });
            });
        };

        document.addEventListener('DOMContentLoaded', async () => {
            document.querySelectorAll('.danus-filter-btn').forEach((btn) => {
                btn.addEventListener('click', () => {
                    document.querySelectorAll('.danus-filter-btn').forEach((b) => b.classList.remove('active'));
                    btn.classList.add('active');
                    selectedCategory = btn.dataset.category || 'all';
                    renderProducts();
                });
            });
            document.getElementById('searchProduct')?.addEventListener('input', renderProducts);
            document.getElementById('checkoutButton')?.addEventListener('click', () => {
                if (getCart().length === 0) { alert('Keranjang masih kosong. Silakan pilih produk terlebih dahulu.'); return; }
                window.location.href = '/danus/checkout';
            });
            updateCartBar();
            try {
                const [menuRes, cfgRes] = await Promise.all([fetchJson('/api/danus/menu'), fetchJson('/api/danus/pengaturan').catch(() => null)]);
                menus = menuRes.data?.menu || menuRes.data || [];
                renderProducts();
                if (cfgRes?.data?.lokasi_pengambilan) {
                    const locEl = document.querySelectorAll('.danus-information-item p')[1];
                    if (locEl) locEl.textContent = cfgRes.data.lokasi_pengambilan;
                }
            } catch (err) { console.error(err); }
        });
    }
    // 2. HALAMAN DETAIL PRODUK (/danus/produk)
    if (isDetailPage) {
        document.addEventListener('DOMContentLoaded', async () => {
            try {
                const res = await fetchJson('/api/danus/menu');
                const menus = res.data?.menu || res.data || [];
                const params = new URLSearchParams(window.location.search);
                const idParam = params.get('id');
                const slugParam = params.get('product');
                const product = menus.find((m) => (idParam && String(m.id_menu) === String(idParam)) || (slugParam && m.slug === slugParam)) || menus[0];
                if (!product) return;

                let quantity = 1;
                const stock = Number(product.stok || 0);
                const maxQty = Math.min(stock, 20);

                document.getElementById('productImage').src = resolveImg(product);
                document.getElementById('productName').textContent = product.nama_produk;
                document.getElementById('breadcrumbProduct').textContent = product.nama_produk;
                document.getElementById('productPrice').textContent = rupiah(product.harga);
                document.getElementById('productCategory').textContent = product.kategori || 'Danus';
                document.getElementById('productDescription').textContent = product.deskripsi || 'Produk Danus BEMP Ilmu Komputer.';

                const stockBadge = document.getElementById('productStockBadge');
                const stockText = document.getElementById('productStockText');
                const addBtn = document.getElementById('addToCartButton');
                const qtyInput = document.getElementById('productQuantity');
                const subEl = document.getElementById('productSubtotal');
                const msgEl = document.getElementById('detailMessage');

                if (stock <= 0 || !product.aktif) {
                    stockBadge.textContent = 'Sold Out'; stockBadge.classList.add('stock-empty');
                    stockText.textContent = 'Stok sedang habis'; addBtn.disabled = true; addBtn.textContent = 'Stok Habis';
                } else if (stock <= 3) {
                    stockBadge.textContent = 'Stok Menipis'; stockBadge.classList.add('stock-low');
                    stockText.textContent = `Tersisa ${stock} produk`;
                } else {
                    stockBadge.textContent = 'Tersedia'; stockBadge.classList.add('stock-available');
                    stockText.textContent = `Stok: ${stock} produk`;
                }

                const updateSubtotal = () => { qtyInput.value = quantity; subEl.textContent = rupiah(Number(product.harga) * quantity); };
                document.getElementById('decreaseQuantity')?.addEventListener('click', () => { if (quantity > 1) { quantity -= 1; updateSubtotal(); } });
                document.getElementById('increaseQuantity')?.addEventListener('click', () => {
                    if (quantity < maxQty) { quantity += 1; updateSubtotal(); }
                    else { msgEl.textContent = 'Jumlah sudah mencapai batas stok/maksimal.'; }
                });
                addBtn?.addEventListener('click', () => {
                    const cart = getCart();
                    const existing = cart.find((i) => Number(i.id_menu) === Number(product.id_menu) || i.name === product.nama_produk);
                    if ((existing ? Number(existing.quantity) : 0) + quantity > maxQty) { msgEl.textContent = 'Jumlah melebihi stok yang tersedia.'; return; }
                    if (existing) { existing.id_menu = product.id_menu; existing.quantity += quantity; }
                    else { cart.push({ id_menu: product.id_menu, slug: product.slug, name: product.nama_produk, price: Number(product.harga), quantity, stock, image: resolveImg(product) }); }
                    saveCart(cart);
                    msgEl.textContent = `${product.nama_produk} berhasil ditambahkan ke keranjang!`;
                    msgEl.classList.add('success');
                });
                updateSubtotal();
            } catch (err) { console.error(err); }
        });
    }
    // 3. HALAMAN CHECKOUT (/danus/checkout)
    if (isCheckoutPage) {
        let cart = getCart();
        const getTotal = () => cart.reduce((sum, item) => sum + Number(item.price) * Number(item.quantity), 0);

        const renderCart = () => {
            const cartList = document.getElementById('checkout-cart-list');
            const summaryList = document.getElementById('checkout-summary-list');
            if (!cartList || !summaryList) return;
            cartList.innerHTML = ''; summaryList.innerHTML = '';
            if (cart.length === 0) {
                cartList.innerHTML = '<div class="empty-cart">Keranjang Anda masih kosong. <a href="/danus">Lihat produk Danus</a></div>';
            }
            cart.forEach((item, index) => {
                const subtotal = Number(item.price) * Number(item.quantity);
                const imgSrc = item.image ? (item.image.startsWith('http') || item.image.startsWith('/') ? item.image : `/frontend/${item.image}`) : '';
                const row = document.createElement('div');
                row.className = 'checkout-cart-item';
                row.innerHTML = `
                    <div class="cart-product-image">${imgSrc ? `<img src="${esc(imgSrc)}" alt="${esc(item.name)}" onerror="this.style.display='none'">` : '<span>Foto</span>'}</div>
                    <div class="cart-product-info"><strong>${esc(item.name)}</strong><p>${rupiah(item.price)}</p></div>
                    <div class="cart-quantity"><button type="button" onclick="changeQuantity(${index}, -1)">&minus;</button><span>${item.quantity}</span><button type="button" onclick="changeQuantity(${index}, 1)">+</button></div>
                    <strong class="cart-subtotal">${rupiah(subtotal)}</strong>
                    <button type="button" class="cart-remove" onclick="removeItem(${index})">Hapus</button>
                `;
                cartList.appendChild(row);
                const sumRow = document.createElement('div');
                sumRow.className = 'summary-item';
                sumRow.innerHTML = `<span>${esc(item.name)} &times; ${item.quantity}</span><strong>${rupiah(subtotal)}</strong>`;
                summaryList.appendChild(sumRow);
            });
            document.getElementById('checkout-total').textContent = rupiah(getTotal());
            saveCart(cart);
        };

        window.changeQuantity = (index, delta) => { if (!cart[index]) return; cart[index].quantity += delta; if (cart[index].quantity <= 0) cart.splice(index, 1); renderCart(); };
        window.removeItem = (index) => { cart.splice(index, 1); renderCart(); };

        const updateReceiveMethod = () => {
            const selected = document.querySelector('input[name="receive-method"]:checked')?.value || 'pickup';
            const isDel = selected === 'delivery';
            document.getElementById('pickup-option')?.classList.toggle('selected', !isDel);
            document.getElementById('delivery-option')?.classList.toggle('selected', isDel);
            const pDet = document.getElementById('pickup-detail'); if (pDet) pDet.style.display = isDel ? 'none' : 'block';
            const dDet = document.getElementById('delivery-detail'); if (dDet) dDet.style.display = isDel ? 'block' : 'none';
            const sumM = document.getElementById('summary-receive-method');
            const sumD = document.getElementById('summary-receive-detail');
            if (isDel) {
                if (sumM) sumM.textContent = 'Diantar ke Lokasi Pemesan';
                if (sumD) sumD.textContent = `Jam ${document.getElementById('delivery-time')?.value || '-'} • ${document.getElementById('delivery-address')?.value.trim() || 'Alamat pemesan'}`;
            } else {
                if (sumM) sumM.textContent = 'Ambil di Tempat';
                if (sumD) sumD.textContent = `Jam ${document.getElementById('pickup-time')?.value || '12.00 - 14.00'} • Lobi Gedung Dewi Sartika, UNJ`;
            }
        };

        const extractHourMinute = (raw) => { const m = String(raw || '').match(/(\d{1,2})[:.](\d{2})/); return m ? `${m[1].padStart(2, '0')}:${m[2]}` : null; };

        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('input[name="receive-method"]').forEach((r) => r.addEventListener('change', updateReceiveMethod));
            ['pickup-time', 'delivery-address', 'delivery-time'].forEach((id) => {
                document.getElementById(id)?.addEventListener('input', updateReceiveMethod);
                document.getElementById(id)?.addEventListener('change', updateReceiveMethod);
            });
            renderCart(); updateReceiveMethod();

            const submitBtn = document.getElementById('create-order');
            submitBtn?.addEventListener('click', async () => {
                if (cart.length === 0) { alert('Keranjang masih kosong.'); return; }
                const name = document.getElementById('customer-name').value.trim();
                const phone = document.getElementById('customer-phone').value.trim();
                if (!name) { alert('Nama lengkap wajib diisi.'); return; }
                if (!/^(08|62)[0-9]{8,13}$/.test(phone)) { alert('Masukkan nomor WhatsApp yang benar (diawali 08 atau 62).'); return; }

                const receiveMethod = document.querySelector('input[name="receive-method"]:checked')?.value || 'pickup';
                const jamRaw = receiveMethod === 'pickup' ? (document.getElementById('pickup-time')?.value || '') : (document.getElementById('delivery-time')?.value || '');
                const alamat = receiveMethod === 'delivery' ? (document.getElementById('delivery-address')?.value.trim() || '') : null;
                if (receiveMethod === 'delivery' && !alamat) { alert('Lokasi pengantaran wajib diisi.'); return; }
                if (!jamRaw) { alert('Silakan pilih jam pengambilan/pengantaran.'); return; }

                const paymentMethod = (document.querySelector('input[name="payment-method"]:checked')?.value || 'TUNAI').toUpperCase();
                submitBtn.disabled = true; submitBtn.textContent = 'Memproses Pesanan...';

                try {
                    let menus = [];
                    if (cart.some((i) => !i.id_menu)) { const mRes = await fetchJson('/api/danus/menu'); menus = mRes.data?.menu || mRes.data || []; }
                    const itemsPayload = cart.map((item) => {
                        let idMenu = item.id_menu;
                        if (!idMenu) { idMenu = menus.find((m) => m.nama_produk.toLowerCase() === String(item.name).toLowerCase())?.id_menu; }
                        return { id_menu: Number(idMenu), jumlah: Number(item.quantity) };
                    });
                    if (itemsPayload.some((i) => !i.id_menu)) throw new Error('Ada produk di keranjang yang sudah tidak tersedia.');

                    const res = await fetchJson('/api/danus/pesanan', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            nama_pembeli: name, no_whatsapp: phone, metode_pembayaran: paymentMethod,
                            metode_penerimaan: receiveMethod === 'delivery' ? 'ANTAR' : 'AMBIL',
                            jam_penerimaan: extractHourMinute(jamRaw), lokasi_pengantaran: alamat, items: itemsPayload,
                        }),
                    });
                    const created = res.data || {};
                    localStorage.setItem(ORDER_KEY, JSON.stringify({ ...created, phone, scheduleDisplay: jamRaw }));
                    localStorage.removeItem(CART_KEY);
                    window.location.href = `/danus/konfirmasi?kode=${encodeURIComponent(created.kode_pesanan)}`;
                } catch (err) {
                    alert(err.message || 'Gagal membuat pesanan danus.');
                    submitBtn.disabled = false; submitBtn.textContent = 'Buat Pesanan \u2192';
                }
            });
        });
    }
    // 4. HALAMAN KONFIRMASI PESANAN (/danus/konfirmasi)
    if (isConfirmPage) {
        document.addEventListener('DOMContentLoaded', async () => {
            let localOrder = null;
            try { localOrder = JSON.parse(localStorage.getItem(ORDER_KEY)); } catch { localOrder = null; }
            const params = new URLSearchParams(window.location.search);
            const kodeParam = params.get('kode') || localOrder?.kode_pesanan;

            let order = localOrder;
            if (kodeParam) {
                try {
                    const res = await fetchJson(`/api/danus/pesanan/${encodeURIComponent(kodeParam)}`);
                    order = { ...(localOrder || {}), ...(res.data || {}) };
                    localStorage.setItem(ORDER_KEY, JSON.stringify(order));
                } catch (err) { console.error(err); }
            }
            if (!order) { document.getElementById('confirmationItems').innerHTML = '<p class="empty-order">Data pesanan tidak ditemukan.</p>'; return; }

            const code = order.kode_pesanan || '-';
            const items = order.items || [];
            const total = Number(order.total || 0);

            document.getElementById('orderCode').textContent = code;
            document.getElementById('confirmationTotal').textContent = rupiah(total);
            document.getElementById('paymentAmount').textContent = rupiah(total);
            document.getElementById('customerName').textContent = `${order.nama_pembeli || '-'}${order.phone ? ' • ' + order.phone : ''}`;
            document.getElementById('receiveSchedule').textContent = order.jam_penerimaan || order.scheduleDisplay || '-';

            document.getElementById('confirmationItems').innerHTML = items.length === 0
                ? '<p class="empty-order">Detail produk tidak tersedia.</p>'
                : items.map((i) => `<div class="confirmation-item" style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid #eee;"><div><strong>${esc(i.nama_produk)}</strong><small style="display:block;color:#666;">${i.jumlah} &times; ${rupiah(i.harga_satuan)}</small></div><strong>${rupiah(i.subtotal)}</strong></div>`).join('');

            if (String(order.metode_penerimaan || '').toUpperCase() === 'ANTAR') {
                document.getElementById('receiveMethod').textContent = 'Diantar';
                document.getElementById('pickupLocation').textContent = 'Pengantaran ke lokasi pemesan';
                document.getElementById('deliveryInformation').hidden = false;
                document.getElementById('deliveryAddress').textContent = order.lokasi_pengantaran || '-';
                document.getElementById('deliverySchedule').textContent = order.jam_penerimaan || order.scheduleDisplay || '-';
            } else {
                document.getElementById('receiveMethod').textContent = 'Ambil di Tempat';
            }

            const statusEl = document.getElementById('orderStatus');
            if (String(order.metode_pembayaran || '').toUpperCase() === 'TUNAI') {
                document.getElementById('qrisPanel').hidden = true;
                document.getElementById('cashPanel').hidden = false;
                statusEl.textContent = order.status_pembayaran === 'LUNAS' ? 'Status: Lunas' : 'Status: Tercatat (Bayar Tunai)';
            } else {
                document.getElementById('qrisPanel').hidden = false;
                document.getElementById('cashPanel').hidden = true;
                const mapSt = { MENUNGGU: 'Status: Menunggu Pembayaran / Verifikasi', LUNAS: 'Status: Pembayaran Lunas Terverifikasi', DITOLAK: 'Status: Pembayaran Ditolak' };
                statusEl.textContent = mapSt[order.status_pembayaran] || 'Status: Menunggu Pembayaran';
                fetchJson('/api/danus/pengaturan').then((cfg) => {
                    const qrisImg = document.querySelector('#qrisPanel img');
                    if (qrisImg && cfg.data?.gambar_qris_url) qrisImg.src = cfg.data.gambar_qris_url;
                }).catch(() => {});

                let remaining = 30 * 60;
                const timerEl = document.getElementById('paymentTimer');
                const interval = setInterval(() => {
                    const m = Math.floor(remaining / 60), s = remaining % 60;
                    if (timerEl) timerEl.textContent = `${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
                    if (remaining <= 0) { clearInterval(interval); timerEl?.classList.add('timer-expired'); }
                    remaining -= 1;
                }, 1000);
            }

            const proofInput = document.getElementById('paymentProof');
            const proofLabel = document.getElementById('proofFileName');
            proofInput?.addEventListener('change', async function () {
                if (!this.files || this.files.length === 0) return;
                const file = this.files[0];
                if (proofLabel) proofLabel.textContent = `Mengunggah ${file.name}...`;
                try {
                    const fd = new FormData();
                    fd.append('bukti_pembayaran', file);
                    const upRes = await fetchJson(`/api/danus/pesanan/${encodeURIComponent(code)}/bukti`, { method: 'POST', body: fd });
                    if (proofLabel) proofLabel.textContent = `Berhasil diunggah: ${file.name}`;
                    if (upRes.data) localStorage.setItem(ORDER_KEY, JSON.stringify({ ...order, ...upRes.data }));
                    alert('Bukti pembayaran berhasil diunggah! Menunggu verifikasi Bendahara.');
                } catch (err) {
                    if (proofLabel) proofLabel.textContent = `Gagal mengunggah: ${err.message}`;
                    alert(err.message || 'Gagal mengunggah bukti pembayaran.');
                }
            });

            document.getElementById('copyOrderButton')?.addEventListener('click', () => {
                navigator.clipboard?.writeText(code).then(() => alert(`Kode pesanan berhasil disalin: ${code}`)).catch(() => alert(`Kode pesanan: ${code}`));
            });
        });
    }
})();
