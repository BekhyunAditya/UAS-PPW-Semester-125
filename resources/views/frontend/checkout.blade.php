@extends('layouts.public')

@section('html-lang', 'id')

@section('head')
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang & Checkout - BEMP Ilmu Komputer</title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="/frontend/style.css">
@endsection

@section('body-attributes')
class="checkout-page danusan"
@endsection

@section('header')
<x-frontend.public-header active-page="danus" login-href="/login" />
@endsection

@section('content')
<!-- HEADER -->



    <!-- HERO -->
    <section class="checkout-hero">
        <div>
            <h1>Keranjang & Checkout</h1>
            <p>Beranda › Danus › Keranjang & Checkout</p>
        </div>
    </section>

    <!-- MAIN CONTENT -->
    <main class="checkout-container">

        <!-- KOLOM KIRI -->
        <section class="checkout-left">

            <!-- KERANJANG -->
            <div class="checkout-card">
                <h2>Keranjang Anda</h2>
                <div id="checkout-cart-list"></div>
            </div>

            <!-- DATA PEMESAN -->
            <div class="checkout-card">
                <h2>Data Pemesan</h2>

                <div class="checkout-form-grid">
                    <div class="checkout-form-group">
                        <label for="customer-name">Nama Lengkap <span>*</span></label>
                        <input
                            type="text"
                            id="customer-name"
                            placeholder="Masukkan nama Anda"
                            required
                        >
                    </div>

                    <div class="checkout-form-group">
                        <label for="customer-phone">No. WhatsApp <span>*</span></label>
                        <input
                            type="tel"
                            id="customer-phone"
                            placeholder="08xxxxxxxxxx"
                            required
                        >
                        <small id="phone-error">
                            No. WhatsApp wajib diisi dengan format yang benar
                        </small>
                    </div>
                </div>
            </div>

            <!-- METODE PENERIMAAN -->
            <div class="checkout-card">
                <h2>Metode Penerimaan</h2>

                <div class="receive-options">
                    <label class="receive-option selected" id="pickup-option">
                        <input
                            type="radio"
                            name="receive-method"
                            value="pickup"
                            checked
                        >
                        <div>
                            <strong>Ambil di Tempat</strong>
                            <p>Ambil sendiri pesanan di lokasi dan jam pengambilan.</p>
                        </div>
                    </label>

                    <label class="receive-option" id="delivery-option">
                        <input
                            type="radio"
                            name="receive-method"
                            value="delivery"
                        >
                        <div>
                            <strong>Diantar</strong>
                            <p>Pesanan diantar ke lokasi Anda sesuai jam antar.</p>
                        </div>
                    </label>
                </div>

                <!-- DETAIL PENGAMBILAN -->
                <div class="receive-detail" id="pickup-detail">
                    <h3>Detail Pengambilan</h3>

                    <div class="checkout-form-grid">
                        <div class="checkout-form-group">
                            <label>Lokasi pengambilan</label>
                            <div class="readonly-field">
                                Lobi Gedung Dewi Sartika, UNJ (meja Danus BEMP)
                            </div>
                        </div>

                        <div class="checkout-form-group">
                            <label>Jam pengambilan <span>*</span></label>
                            <select id="pickup-time">
                                <option value="">Pilih jam (12.00 – 14.00)</option>
                                <option value="12.00">12.00 WIB</option>
                                <option value="12.30">12.30 WIB</option>
                                <option value="13.00">13.00 WIB</option>
                                <option value="13.30">13.30 WIB</option>
                                <option value="14.00">14.00 WIB</option>
                            </select>
                        </div>
                    </div>

                    <div class="checkout-form-group">
                        <label>Hari & tanggal</label>
                        <div class="readonly-field">
                            Jumat, 28 Nov 2026
                        </div>
                    </div>
                </div>

                <!-- DETAIL PENGANTARAN -->
                <div class="receive-detail delivery-detail" id="delivery-detail">
                    <div class="delivery-title">
                        <h3>Detail Pengantaran</h3>
                        <span>Tampil jika memilih "Diantar"</span>
                    </div>

                    <p class="delivery-schedule">
                        Jam antar tersedia: Senin – Jumat, 10.00 – 15.00 WIB
                    </p>

                    <div class="checkout-form-grid">
                        <div class="checkout-form-group">
                            <label for="delivery-address">
                                Lokasi Pengantaran <span>*</span>
                            </label>
                            <input
                                type="text"
                                id="delivery-address"
                                placeholder="Contoh: Gedung Dewi Sartika Lt. 3, Ruang 301"
                            >
                        </div>

                        <div class="checkout-form-group">
                            <label for="delivery-time">Jam Antar <span>*</span></label>
                            <select id="delivery-time">
                                <option value="">Mau diantar jam berapa?</option>
                                <option value="10.00">10.00 WIB</option>
                                <option value="11.00">11.00 WIB</option>
                                <option value="12.00">12.00 WIB</option>
                                <option value="13.00">13.00 WIB</option>
                                <option value="14.00">14.00 WIB</option>
                                <option value="15.00">15.00 WIB</option>
                            </select>
                        </div>
                    </div>

                    <div class="checkout-form-group">
                        <label for="order-note">Catatan untuk staff (opsional)</label>
                        <textarea
                            id="order-note"
                            rows="3"
                            placeholder="Contoh: titip di resepsionis"
                        ></textarea>
                    </div>
                </div>
            </div>

            <!-- METODE PEMBAYARAN -->
            <div class="checkout-card">
                <h2>Metode Pembayaran</h2>

                <div class="payment-options">
                    <label class="payment-option selected">
                        <input
                            type="radio"
                            name="payment-method"
                            value="Tunai"
                            checked
                        >
                        <div>
                            <strong>Tunai</strong>
                            <p>Bayar saat pesanan diterima. Status pesanan: Tercatat.</p>
                        </div>
                    </label>

                    <label class="payment-option">
                        <input
                            type="radio"
                            name="payment-method"
                            value="QRIS"
                        >
                        <div>
                            <strong>QRIS</strong>
                            <p>Bayar via QRIS dalam 30 menit, lalu unggah bukti.</p>
                        </div>
                    </label>
                </div>
            </div>

        </section>

        <!-- KOLOM KANAN -->
        <aside class="checkout-right">
            <div class="checkout-card order-summary">
                <h2>Ringkasan Pesanan</h2>

                <div id="checkout-summary-list"></div>

                <div class="summary-divider"></div>

                <div class="summary-total">
                    <strong>Total</strong>
                    <strong id="checkout-total">Rp0</strong>
                </div>

                <div class="summary-receive">
                    <strong>Penerimaan</strong>
                    <p id="summary-receive-method">Ambil di Tempat • Jumat, 28 Nov 2026</p>
                    <small id="summary-receive-detail">
                        Jam 12.00 – 14.00 • Lobi Gedung Dewi Sartika, UNJ
                    </small>
                </div>

                <div class="summary-info">
                    <span>ⓘ</span>
                    <p>
                        Anda akan menerima pesan dari staff kami untuk
                        konfirmasi pengambilan danus.
                    </p>
                </div>

                <div class="summary-warning">
                    Stok produk berkurang setelah pesanan dibuat.
                    Pembayaran QRIS dibatasi 30 menit, lewat batas
                    pesanan dibatalkan otomatis.
                </div>

                <button type="button" class="checkout-submit" id="create-order">
                    Buat Pesanan →
                </button>

                <a href="/danus" class="back-to-danus">
                    ← Kembali ke Danus
                </a>
            </div>
        </aside>

    </main>

    <!-- FOOTER -->
@endsection

@section('footer')
<x-frontend.public-footer />
@endsection

@section('scripts')
<!-- JAVASCRIPT -->
    <script>
        const CART_KEY = "bempDanusCart";

        const fallbackCart = [
            {
                name: "Es Teh Manis",
                price: 5000,
                quantity: 2,
                image: ""
            },
            {
                name: "Dimsum Ayam",
                price: 15000,
                quantity: 1,
                image: ""
            }
        ];

        let cart = [];

        function rupiah(number) {
            return "Rp" + Number(number).toLocaleString("id-ID");
        }

        function loadCart() {
            try {
                const savedCart = JSON.parse(localStorage.getItem(CART_KEY));

                if (Array.isArray(savedCart) && savedCart.length > 0) {
                    cart = savedCart.map(item => ({
                        name: item.name || item.nama || item.title || "Produk Danus",
                        price: Number(item.price || item.harga || 0),
                        quantity: Number(item.quantity || item.qty || item.jumlah || 1),
                        image: item.image || item.gambar || ""
                    }));
                } else {
                    cart = [...fallbackCart];
                }
            } catch (error) {
                cart = [...fallbackCart];
            }

            renderCart();
        }

        function getTotal() {
            return cart.reduce((total, item) => {
                return total + (item.price * item.quantity);
            }, 0);
        }

        function renderCart() {
            const cartList = document.getElementById("checkout-cart-list");
            const summaryList = document.getElementById("checkout-summary-list");

            cartList.innerHTML = "";
            summaryList.innerHTML = "";

            if (cart.length === 0) {
                cartList.innerHTML = `
                    <div class="empty-cart">
                        Keranjang Anda masih kosong.
                        <a href="/danus">Lihat produk Danus</a>
                    </div>
                `;
            }

            cart.forEach((item, index) => {
                const subtotal = item.price * item.quantity;

                const cartItem = document.createElement("div");
                cartItem.className = "checkout-cart-item";

                cartItem.innerHTML = `
                    <div class="cart-product-image">
                        ${item.image
                            ? `<img src="/frontend/${item.image}" alt="${item.name}">`
                            : `<span>Foto</span>`
                        }
                    </div>

                    <div class="cart-product-info">
                        <strong>${item.name}</strong>
                        <p>${rupiah(item.price)}</p>
                    </div>

                    <div class="cart-quantity">
                        <button type="button" onclick="changeQuantity(${index}, -1)">−</button>
                        <span>${item.quantity}</span>
                        <button type="button" onclick="changeQuantity(${index}, 1)">+</button>
                    </div>

                    <strong class="cart-subtotal">${rupiah(subtotal)}</strong>

                    <button
                        type="button"
                        class="cart-remove"
                        onclick="removeItem(${index})"
                    >
                        Hapus
                    </button>
                `;

                cartList.appendChild(cartItem);

                const summaryItem = document.createElement("div");
                summaryItem.className = "summary-item";

                summaryItem.innerHTML = `
                    <span>${item.name} × ${item.quantity}</span>
                    <strong>${rupiah(subtotal)}</strong>
                `;

                summaryList.appendChild(summaryItem);
            });

            document.getElementById("checkout-total").textContent =
                rupiah(getTotal());

            localStorage.setItem(CART_KEY, JSON.stringify(cart));
        }

        function changeQuantity(index, amount) {
            if (!cart[index]) return;

            cart[index].quantity += amount;

            if (cart[index].quantity <= 0) {
                cart.splice(index, 1);
            }

            renderCart();
        }

        function removeItem(index) {
            cart.splice(index, 1);
            renderCart();
        }

        // METODE PENERIMAAN
        const receiveRadios = document.querySelectorAll(
            'input[name="receive-method"]'
        );

        const pickupDetail = document.getElementById("pickup-detail");
        const deliveryDetail = document.getElementById("delivery-detail");

        function updateReceiveMethod() {
            const selected = document.querySelector(
                'input[name="receive-method"]:checked'
            ).value;

            const pickupOption = document.getElementById("pickup-option");
            const deliveryOption = document.getElementById("delivery-option");

            pickupOption.classList.toggle("selected", selected === "pickup");
            deliveryOption.classList.toggle("selected", selected === "delivery");

            pickupDetail.style.display =
                selected === "pickup" ? "block" : "none";

            deliveryDetail.style.display =
                selected === "delivery" ? "block" : "none";

            updateReceiveSummary();
        }

        receiveRadios.forEach(radio => {
            radio.addEventListener("change", updateReceiveMethod);
        });

        // METODE PEMBAYARAN
        document.querySelectorAll('input[name="payment-method"]').forEach(radio => {
            radio.addEventListener("change", function () {
                document.querySelectorAll(".payment-option").forEach(option => {
                    option.classList.remove("selected");
                });

                this.closest(".payment-option").classList.add("selected");
            });
        });

        function updateReceiveSummary() {
            const method = document.querySelector(
                'input[name="receive-method"]:checked'
            ).value;

            const summaryMethod = document.getElementById(
                "summary-receive-method"
            );

            const summaryDetail = document.getElementById(
                "summary-receive-detail"
            );

            if (method === "pickup") {
                const time = document.getElementById("pickup-time").value;

                summaryMethod.textContent =
                    "Ambil di Tempat • Jumat, 28 Nov 2026";

                summaryDetail.textContent =
                    (time ? "Jam " + time : "Jam 12.00 – 14.00") +
                    " • Lobi Gedung Dewi Sartika, UNJ";
            } else {
                const address = document.getElementById("delivery-address").value;
                const time = document.getElementById("delivery-time").value;

                summaryMethod.textContent = "Diantar ke lokasi Anda";

                summaryDetail.textContent =
                    (address || "Lokasi pengantaran belum diisi") +
                    (time ? " • Jam " + time : "");
            }
        }

        document.getElementById("pickup-time").addEventListener(
            "change", updateReceiveSummary
        );

        document.getElementById("delivery-time").addEventListener(
            "change", updateReceiveSummary
        );

        document.getElementById("delivery-address").addEventListener(
            "input", updateReceiveSummary
        );

        // BUAT PESANAN
        document.getElementById("create-order").addEventListener("click", function () {
            if (cart.length === 0) {
                alert("Keranjang masih kosong. Silakan pilih produk terlebih dahulu.");
                return;
            }

            const name = document.getElementById("customer-name").value.trim();
            const phone = document.getElementById("customer-phone").value.trim();

            const phonePattern = /^08[0-9]{8,13}$/;

            if (!name) {
                alert("Nama lengkap wajib diisi.");
                document.getElementById("customer-name").focus();
                return;
            }

            if (!phonePattern.test(phone)) {
                alert("Masukkan nomor WhatsApp yang benar, dimulai dengan 08.");
                document.getElementById("customer-phone").focus();
                return;
            }

            const receiveMethod = document.querySelector(
                'input[name="receive-method"]:checked'
            ).value;

            let receiveData = {};

            if (receiveMethod === "pickup") {
                const pickupTime = document.getElementById("pickup-time").value;

                if (!pickupTime) {
                    alert("Silakan pilih jam pengambilan.");
                    document.getElementById("pickup-time").focus();
                    return;
                }

                receiveData = {
                    method: "Ambil di Tempat",
                    location: "Lobi Gedung Dewi Sartika, UNJ (meja Danus BEMP)",
                    date: "Jumat, 28 Nov 2026",
                    time: pickupTime
                };
            } else {
                const address = document.getElementById("delivery-address").value.trim();
                const deliveryTime = document.getElementById("delivery-time").value;

                if (!address) {
                    alert("Lokasi pengantaran wajib diisi.");
                    document.getElementById("delivery-address").focus();
                    return;
                }

                if (!deliveryTime) {
                    alert("Silakan pilih jam pengantaran.");
                    document.getElementById("delivery-time").focus();
                    return;
                }

                receiveData = {
                    method: "Diantar",
                    location: address,
                    time: deliveryTime
                };
            }

            const paymentMethod = document.querySelector(
                'input[name="payment-method"]:checked'
            ).value;

            const order = {
                code: "DN-" + Date.now(),
                name: name,
                phone: phone,
                items: cart,
                total: getTotal(),
                receive: receiveData,
                payment: paymentMethod,
                note: document.getElementById("order-note").value.trim(),
                status: paymentMethod === "QRIS"
                    ? "Menunggu Pembayaran"
                    : "Tercatat",
                createdAt: new Date().toISOString()
            };

            localStorage.setItem(
                "bempDanusLastOrder",
                JSON.stringify(order)
            );

            localStorage.removeItem(CART_KEY);

            window.location.href = "/danus/konfirmasi";
        });

        loadCart();
        updateReceiveMethod();
    </script>
@endsection
