<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Keranjang & Pemesanan - Florea</title>
    <link rel="icon" type="image/png" href="{{ asset('images/Florea-logo.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,200..800&family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
    @vite([
        'resources/css/global.css',
        'resources/css/keranjang.css',
        'resources/js/global.js',
        'resources/js/keranjang.js'
    ])

    {{-- Guard: kalau isi keranjang berubah (habis order / dikosongin lalu isi baru),
         buang draft form & kartu ucapan lama di localStorage SEBELUM keranjang.js restore --}}
    @php $cartSig = $cart->pluck('id')->sort()->implode('-'); @endphp
    <script>
    (function () {
        try {
            var sig = @json($cartSig);
            if (localStorage.getItem('floreaCartSig') !== sig) {
                ['floreaCheckoutForm', 'floreaCheckoutData', 'floreaKeranjang']
                    .forEach(function (k) { localStorage.removeItem(k); });
                localStorage.setItem('floreaCartSig', sig);
            }
        } catch (e) {}
    })();
    </script>
</head>
<body>
    @include('navbarafter')

    <main class="cart-page" data-card-page="/kartu">
        @php
            $cartItems = [];
            foreach ($cart as $c) {
                $cartItems[] = [
                    'cart_id' => $c->id,
                    'id'      => $c->id_product ?? ('custom-' . $c->id),
                    'name'    => $c->name,
                    'price'   => $c->price,
                    'img'     => $c->img ?: 'Florea-logo.png',
                    'qty'     => $c->qty,
                    'stock'   => 99,
                    'notes'   => $c->notes,
                ];
            }
            $savedAddresses = [];
            foreach ($addresses as $a) {
                $savedAddresses[] = [
                    'id'        => $a->id,
                    'label'     => $a->label,
                    'recipient' => $a->recipient,
                    'phone'     => $a->phone,
                    'address'   => $a->address,
                    'shipping'  => $a->shipping,
                ];
            }
        @endphp

        <div class="page-heading">
            <h1 class="page-title">KERANJANG & PEMESANAN</h1>
            <p class="page-subtitle">Periksa pesananmu dan lengkapi detail pengirimannya!</p>
        </div>

        <div class="checkout-layout">
            <div class="checkout-steps">
                <section class="step-card">
                    <div class="step-header">
                        <span class="step-number">1</span>
                        <h2 class="step-title">KERANJANG</h2>
                    </div>

                    <div class="cart-items">
                        @foreach ($cartItems as $item)
                            <div
                                class="cart-item {{ $item['stock'] <= 0 ? 'is-unavailable' : '' }}"
                                data-cart-id="{{ $item['cart_id'] }}"
                                data-id="{{ $item['id'] }}"
                                data-price="{{ $item['price'] }}"
                                data-qty="{{ $item['qty'] }}"
                                data-stock="{{ $item['stock'] }}"
                            >
                                <div class="item-row">
                                    <div class="item-info">
                                        <div class="item-photo-box">
                                            <img class="item-photo" src="{{ asset('images/' . $item['img']) }}" alt="{{ $item['name'] }}">
                                        </div>
                                        <div class="item-detail">
                                            <div>
                                                <h3 class="item-name">{{ $item['name'] }}</h3>
                                                <p class="item-price">Rp{{ number_format($item['price'], 0, ',', '.') }}</p>

                                                @if (!empty($item['notes']))
                                                    <ul class="item-custom-notes" style="margin:6px 0 0;padding-left:16px;font-size:12px;color:#6E5D65;line-height:1.6;">
                                                        @foreach (explode(';', $item['notes']) as $part)
                                                            @if (trim($part) !== '')
                                                                <li>{{ trim($part) }}</li>
                                                            @endif
                                                        @endforeach
                                                    </ul>
                                                @endif
                                            </div>
                                            <div class="quantity-picker">
                                                <button type="button" class="quantity-button quantity-minus">
                                                    <span class="material-symbols-outlined">remove</span>
                                                </button>
                                                <span class="quantity-number">{{ $item['qty'] }}</span>
                                                <button type="button" class="quantity-button quantity-plus">
                                                    <span class="material-symbols-outlined">add</span>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="item-side">
                                        <p class="item-total">Rp{{ number_format($item['price'] * $item['qty'], 0, ',', '.') }}</p>
                                        <button type="button" class="delete-item">
                                            <span class="material-symbols-outlined">delete</span>
                                            <span>Hapus</span>
                                        </button>
                                    </div>
                                </div>

                                <div class="stock-error-banner is-hidden">
                                    <span class="material-symbols-outlined">error</span>
                                    <p class="stock-error-text"></p>
                                </div>

                                <div class="gift-card-box">
                                    <div class="gift-card-header">
                                        <span class="gift-card-label">
                                            <span class="material-symbols-outlined">redeem</span>
                                            Kartu Ucapan
                                        </span>
                                        <span class="gift-card-note">Opsional · Rp5.000 per kartu · <span class="gift-card-count">0/{{ $item['qty'] }}</span> terisi</span>
                                        <button type="button" class="outline-button add-card-button compact-add-button"><span class="material-symbols-outlined">add</span></button>
                                    </div>

                                    <div class="gift-card-list"></div>

                                    <div class="gift-card-row gift-card-slot">
                                        <div class="gift-card-preview">
                                            <div class="gift-card-thumbnail"></div>
                                            <p class="gift-card-message gift-card-empty">Belum ada kartu</p>
                                        </div>
                                        <div class="gift-card-actions">
                                            <button type="button" class="outline-button add-card-button"><span class="material-symbols-outlined">add</span></button>
                                        </div>
                                    </div>

                                    <div class="same-card-option">
                                        <label class="same-card-label">
                                            <input type="checkbox" class="same-card-checkbox">
                                            <span>Pakai kartu yang sama untuk semua buket</span>
                                        </label>
                                        <p class="same-card-hint is-hidden">Sisakan satu kartu saja untuk memakai kartu yang sama.</p>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>

                <section class="step-card">
                    <div class="step-header">
                        <span class="step-number">2</span>
                        <h2 class="step-title">DATA PENERIMA</h2>
                    </div>

                    <div class="field-row">
                        <div class="field">
                            <label for="recipient-name">NAMA PENERIMA</label>
                            <input type="text" id="recipient-name" class="text-input" placeholder="Masukkan nama penerima">
                        </div>
                        <div class="field">
                            <label for="recipient-phone">NO. HP</label>
                            <input type="tel" id="recipient-phone" class="text-input" placeholder="Contoh: 081234567890">
                        </div>
                    </div>
                </section>

                <section class="step-card">
                    <div class="step-header">
                        <span class="step-number">3</span>
                        <h2 class="step-title">ANTAR ATAU AMBIL</h2>
                    </div>

                    <div class="field-row">
                        <label class="delivery-option selected">
                            <input type="radio" name="delivery-method" value="delivery" checked>
                            <span class="option-top">
                                <span class="material-symbols-outlined option-icon">local_shipping</span>
                                <span class="material-symbols-outlined option-checked">check_circle</span>
                                <span class="option-unchecked"></span>
                            </span>
                            <span class="option-name">Pengiriman</span>
                            <span class="option-description">Buketnya dikirimkan ke alamatmu</span>
                        </label>

                        <label class="delivery-option">
                            <input type="radio" name="delivery-method" value="pickup">
                            <span class="option-top">
                                <span class="material-symbols-outlined option-icon">storefront</span>
                                <span class="material-symbols-outlined option-checked">check_circle</span>
                                <span class="option-unchecked"></span>
                            </span>
                            <span class="option-name">Ambil di Toko</span>
                            <span class="option-description">Ambil buketnya di toko kami</span>
                        </label>
                    </div>

                    <div class="field delivery-only">
                        <div class="address-header-row">
                            <label for="recipient-address">ALAMAT PENERIMA</label>
                            <div class="address-mode-tabs">
                                <button type="button" class="address-tab-btn active" data-mode="saved">Alamat Tersimpan</button>
                                <button type="button" class="address-tab-btn" data-mode="manual">Isi Manual</button>
                            </div>
                        </div>

                        <!-- Pilihan Alamat dari Profile -->
                        <div class="saved-address-list" id="saved-address-list">
                            @foreach ($savedAddresses as $index => $addr)
                                <label class="saved-address-card {{ $index === 0 ? 'selected' : '' }}">
                                    <input
                                        type="radio"
                                        name="saved-address"
                                        value="{{ $addr['id'] }}"
                                        data-recipient="{{ $addr['recipient'] }}"
                                        data-phone="{{ $addr['phone'] }}"
                                        data-address="{{ $addr['address'] }}"
                                        data-shipping="{{ $addr['shipping'] }}"
                                        {{ $index === 0 ? 'checked' : '' }}
                                    >
                                    <div class="saved-address-top">
                                        <span class="saved-address-badge">{{ $addr['label'] }}</span>
                                        <span class="saved-address-shipping">Ongkir {{ 'Rp' . number_format($addr['shipping'], 0, ',', '.') }}</span>
                                    </div>
                                    <p class="saved-address-text">{{ $addr['address'] }}</p>
                                </label>
                            @endforeach
                        </div>

                        <!-- Input Alamat Manual -->
                        <div class="manual-address-box is-hidden" id="manual-address-box">
                            <input
                                type="text"
                                id="recipient-address"
                                class="text-input"
                                placeholder="Nama jalan, nomor rumah, RT/RW, kelurahan, kecamatan, kota..."
                            >
                            <small class="shipping-estimate-note">Estimasi ongkir flat area Jabodetabek: <strong>Rp20.000</strong></small>
                        </div>
                    </div>

                    <div class="field-row">
                        <div class="field">
                            <label for="delivery-date" id="delivery-date-label">TANGGAL DIANTAR</label>
                            <div class="input-with-icon">
                                <span class="material-symbols-outlined input-icon-left">calendar_month</span>
                                <input type="date" id="delivery-date" class="text-input date-input">
                            </div>
                        </div>
                        <div class="field">
                            <label for="delivery-time" id="delivery-time-label">JAM DIANTAR</label>
                            <div class="input-with-icon">
                                <select id="delivery-time" class="text-input select-input">
                                    <option value="" selected disabled>Pilih jam</option>
                                    <option>09.00 - 11.00</option>
                                    <option>11.00 - 13.00</option>
                                    <option>13.00 - 15.00</option>
                                    <option>15.00 - 17.00</option>
                                </select>
                                <span class="material-symbols-outlined input-icon-right">keyboard_arrow_down</span>
                            </div>
                        </div>
                    </div>

                    <div class="field delivery-only">
                        <label for="courier-note">CATATAN UNTUK KURIR <span class="optional-label">(OPSIONAL)</span></label>
                        <input type="text" id="courier-note" class="text-input" placeholder="Contoh: Titip di satpam, pagar warna putih...">
                    </div>
                </section>

            </div>

            <div class="order-summary">
                <h2 class="summary-title">RINGKASAN PESANAN</h2>
                <hr class="summary-divider">

                <ul class="summary-list summary-items"></ul>
                <hr class="summary-divider">

                <ul class="summary-list">
                    <li class="summary-row"><span class="summary-label">Subtotal</span><strong class="summary-value summary-subtotal">Rp0</strong></li>
                    <li class="summary-row"><span class="summary-label summary-gift-label">Kartu Ucapan × 0</span><strong class="summary-value summary-gift-total">Rp0</strong></li>
                    <li class="summary-row"><span class="summary-label">Ongkos Kirim</span><span class="summary-label summary-shipping">Isi Alamat Dahulu</span></li>
                </ul>
                <hr class="summary-divider">

                <div class="summary-total-row">
                    <span>Total</span>
                    <strong class="summary-total">RP0</strong>
                </div>

                <button type="button" class="primary-button checkout-trigger">Lanjut ke Pembayaran</button>
                
                <p class="summary-note">
                    <span class="material-symbols-outlined">lock</span>
                    Pesanan baru dibuat setelah pembayaran
                </p>
            </div>
        </div>

        <div class="empty-cart-state is-hidden" id="empty-cart-state">
            <div class="empty-cart-circle">
                <span class="material-symbols-outlined">shopping_cart</span>
            </div>

            <h2 class="empty-cart-title">Keranjangmu masih kosong</h2>
            <p class="empty-cart-desc">
                Yuk, pilih buket dari katalog atau rancang sendiri buket impianmu.
            </p>

            <div class="empty-cart-actions">
                <a href="{{ url('/catalogue') }}" class="btn-empty-primary">Lihat Katalog</a>
                <a href="{{ url('/custom-buket') }}" class="btn-empty-secondary">Order Custom</a>
            </div>
        </div>

        <!-- Sticky Bottom Bar Khusus Tablet & Mobile -->
        <div class="mobile-checkout-bar" id="mobile-checkout-bar">
            <div class="mobile-total-info">
                <span class="mobile-total-label">TOTAL PEMBAYARAN</span>
                <strong class="mobile-summary-total">RP0</strong>
            </div>
            <button type="button" class="primary-button mobile-pay-button checkout-trigger">Lanjut ke Pembayaran</button>
        </div>
    </main>

    <template id="gift-card-row-template">
        <div class="gift-card-row gift-card-filled">
            <div class="gift-card-preview">
                <div class="gift-card-thumbnail"></div>
                <p class="gift-card-message"></p>
            </div>
            <div class="gift-card-actions">
                <button type="button" class="outline-button edit-card-button"><span class="material-symbols-outlined">edit</span></button>
                <button type="button" class="icon-button remove-card-button">
                    <span class="material-symbols-outlined">delete</span>
                </button>
            </div>
        </div>
    </template>

    <form id="checkout-form" action="{{ route('cart.checkout') }}" method="POST" style="display:none;">@csrf</form>
    @if (session('success'))
        <script>document.addEventListener('DOMContentLoaded', () => window.showToast && showToast({type:'success', title:'Berhasil', message: @json(session('success'))}));</script>
    @endif

    <script>
        document.querySelectorAll('.checkout-trigger').forEach(btn => {
            btn.addEventListener('click', () => {
                const form = document.getElementById('checkout-form');
                form.querySelectorAll('.dyn').forEach(e => e.remove());
                const items = document.querySelectorAll('.cart-item');
                if (!items.length) { alert('Keranjang masih kosong.'); return; }

                items.forEach(item => {
                    const cid = item.dataset.cartId;
                    const qty = item.querySelector('.quantity-number')?.textContent.trim() || '1';
                    form.insertAdjacentHTML('beforeend',
                        `<input type="hidden" class="dyn" name="cart_id[]" value="${cid}">` +
                        `<input type="hidden" class="dyn" name="qty[]"     value="${qty}">`);
                });

                let meta = {};
                try { meta = JSON.parse(localStorage.getItem('floreaCheckoutData')) || {}; } catch (e) {}
                const metaFields = {
                    gift_count:      meta.giftCardCount || 0,
                    gift_total:      meta.giftCardTotal || 0,
                    shipping_cost:   meta.shippingCost || 0,
                    delivery_method: document.querySelector('input[name="delivery-method"]:checked')?.value || meta.deliveryMethod || 'delivery',
                    address:         meta.address || '',
                    recipient_name:  document.getElementById('recipient-name')?.value.trim() || meta.recipientName || '',
                    recipient_phone: document.getElementById('recipient-phone')?.value.trim() || meta.recipientPhone || '',
                    delivery_date:   document.getElementById('delivery-date')?.value || meta.date || '',
                    delivery_time:   document.getElementById('delivery-time')?.value || meta.time || '',
                    courier_note:    document.getElementById('courier-note')?.value.trim() || meta.courierNote || '',
                };
                for (const [k, v] of Object.entries(metaFields)) {
                    const inp = document.createElement('input');
                    inp.type = 'hidden'; inp.className = 'dyn'; inp.name = k; inp.value = v;
                    form.appendChild(inp);
                }
                form.submit();
            });
        });

        document.addEventListener('click', (e) => {
            const delBtn = e.target.closest('.delete-item');
            if (!delBtn) return;

            const item = delBtn.closest('.cart-item');
            const cid = item?.dataset.cartId;
            if (!cid) return;

            fetch(`/keranjang/remove/${cid}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json',
                },
            })
            .then(r => r.json())
            .then(d => {
                const badge = document.querySelector('.cart-badge');
                if (badge && typeof d.count !== 'undefined') {
                    badge.textContent = d.count;
                    badge.style.display = d.count > 0 ? '' : 'none';
                }
            })
            .catch(() => {});
        }, true);
    </script>

    @include('footer')

</body>
</html>