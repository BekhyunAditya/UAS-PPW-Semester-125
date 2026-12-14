@extends('layouts.public')

@section('html-lang', 'id')

@section('head')
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konfirmasi Pesanan - BEMP Ilmu Komputer</title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="/frontend/style.css">
@endsection

@section('body-attributes')
class="danusan"
@endsection

@section('header')
<x-frontend.public-header active-page="danus" login-href="/login" />
@endsection

@section('content')
<div class="confirmation-page">

        <!-- HEADER -->


        <!-- MAIN CONTENT -->
        <main class="confirmation-main">

            <div class="confirmation-breadcrumb">
                <a href="/">Beranda</a>
                <span>›</span>
                <a href="/danus">Danus</a>
                <span>›</span>
                <span>Konfirmasi Pesanan</span>
            </div>

            <!-- SUCCESS -->
            <section class="confirmation-success">
                <div class="success-icon">✓</div>
                <h1>Pesanan Berhasil Dibuat</h1>
                <p>Simpan kode pesanan di bawah untuk pengambilan produk.</p>

                <div class="order-code-box">
                    <span>Kode Pesanan</span>
                    <h2 id="orderCode">-</h2>
                    <p id="orderStatus">Status: Menunggu Pembayaran</p>
                </div>
            </section>

            <div class="confirmation-notice">
                <span class="notice-icon">i</span>
                <p>Anda akan menerima pesan dari staff kami untuk konfirmasi pengambilan danus.</p>
            </div>

            <!-- ORDER CONTENT -->
            <section class="confirmation-content">

                <!-- LEFT -->
                <div class="confirmation-left">

                    <div class="confirmation-card">
                        <h2>Ringkasan Pesanan</h2>

                        <div id="confirmationItems" class="confirmation-items">
                            <p class="empty-order">Memuat detail pesanan...</p>
                        </div>

                        <div class="confirmation-total">
                            <span>Total</span>
                            <strong id="confirmationTotal">Rp0</strong>
                        </div>
                    </div>

                    <div class="confirmation-card">
                        <h2>Detail Penerimaan</h2>

                        <div class="receive-badge" id="receiveMethod">
                            Ambil di Tempat
                        </div>

                        <div class="confirmation-detail">
                            <span>Lokasi pengambilan</span>
                            <strong id="pickupLocation">
                                Lobi Gedung Dewi Sartika, UNJ (meja Danus BEMP)
                            </strong>
                        </div>

                        <div class="confirmation-detail">
                            <span>Hari & jam pengambilan</span>
                            <strong id="receiveSchedule">-</strong>
                        </div>

                        <div class="confirmation-detail">
                            <span>Atas nama</span>
                            <strong id="customerName">-</strong>
                        </div>

                        <div id="deliveryInformation" class="delivery-information" hidden>
                            <h3>Detail Pengantaran</h3>

                            <div class="confirmation-detail">
                                <span>Lokasi pengantaran</span>
                                <strong id="deliveryAddress">-</strong>
                            </div>

                            <div class="confirmation-detail">
                                <span>Jam antar</span>
                                <strong id="deliverySchedule">-</strong>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- RIGHT -->
                <aside class="confirmation-right">

                    <div class="confirmation-payment-card">
                        <h2>Pembayaran</h2>

                        <div id="qrisPanel">
                            <div class="qris-placeholder">
                                <div class="qris-symbol">▦</div>
                                <strong>QRIS BEMP</strong>
                                <span>Area kode QR pembayaran</span>
                            </div>

                            <p class="payment-amount-label">Bayar</p>
                            <h2 class="payment-amount" id="paymentAmount">Rp0</h2>

                            <div class="payment-timer">
                                <span>Sisa waktu pembayaran</span>
                                <strong id="paymentTimer">30:00</strong>
                            </div>

                            <label for="paymentProof" class="upload-proof-button">
                                Unggah Bukti Pembayaran
                            </label>
                            <input type="file" id="paymentProof" accept="image/*" hidden>

                            <p id="proofFileName" class="proof-file-name">
                                Belum ada bukti pembayaran dipilih
                            </p>

                            <p class="payment-warning">
                                Jika waktu habis, pesanan dapat dibatalkan sesuai ketentuan pembayaran.
                            </p>
                        </div>

                        <div id="cashPanel" class="cash-payment-panel" hidden>
                            <div class="cash-icon">✓</div>
                            <h3>Bayar Tunai</h3>
                            <p>Silakan lakukan pembayaran tunai saat pengambilan pesanan.</p>
                            <span>Status pesanan: Tercatat</span>
                        </div>

                        <button class="copy-order-button" id="copyOrderButton">
                            Salin Kode Pesanan
                        </button>
                    </div>

                </aside>

            </section>

            <!-- BUTTONS -->
            <div class="confirmation-actions">
                <a href="/danus" class="back-danus-button">← Kembali ke Danus</a>
                <a href="/" class="back-home-button">Ke Beranda</a>
            </div>

        </main>

        <!-- FOOTER -->
@endsection

@section('footer')
<x-frontend.public-footer />
@endsection

@section('scripts')
</div>

    <script>
        const ORDER_KEY = "bempDanusLastOrder";

        const orderCode = document.getElementById("orderCode");
        const orderStatus = document.getElementById("orderStatus");
        const confirmationItems = document.getElementById("confirmationItems");
        const confirmationTotal = document.getElementById("confirmationTotal");
        const paymentAmount = document.getElementById("paymentAmount");

        function formatRupiah(number) {
            return new Intl.NumberFormat("id-ID", {
                style: "currency",
                currency: "IDR",
                maximumFractionDigits: 0
            }).format(Number(number) || 0);
        }

        function getOrder() {
            try {
                return JSON.parse(localStorage.getItem(ORDER_KEY));
            } catch (error) {
                return null;
            }
        }

        function getValue(object, keys, fallback = "") {
            for (const key of keys) {
                if (object && object[key] !== undefined && object[key] !== null && object[key] !== "") {
                    return object[key];
                }
            }
            return fallback;
        }

        function displayOrder() {
            const order = getOrder();

            if (!order) {
                confirmationItems.innerHTML = `
                    <div class="empty-order">
                        Data pesanan belum ditemukan.
                        <br>
                        Silakan lakukan pemesanan melalui halaman Danus.
                    </div>
                `;
                return;
            }

            const code = getValue(order, ["code", "orderCode", "kodePesanan"], "DN-" + Date.now());
            const customer = getValue(order, ["customerName", "name", "nama"], "-");
            const phone = getValue(order, ["phone", "whatsapp", "noWhatsapp"], "");
            const method = String(getValue(order, ["receiveMethod", "deliveryMethod", "method"], "pickup")).toLowerCase();
            const payment = String(getValue(order, ["paymentMethod", "payment", "metodePembayaran"], "qris")).toLowerCase();

            const items = getValue(order, ["items", "cart", "products"], []);
            const totalFromOrder = Number(getValue(order, ["total", "grandTotal"], 0));

            let calculatedTotal = 0;

            confirmationItems.innerHTML = "";

            if (Array.isArray(items) && items.length > 0) {
                items.forEach(item => {
                    const name = getValue(item, ["name", "title", "productName"], "Produk Danus");
                    const quantity = Number(getValue(item, ["quantity", "qty", "jumlah"], 1));
                    const price = Number(getValue(item, ["price", "harga"], 0));
                    const subtotal = price * quantity;

                    calculatedTotal += subtotal;

                    const row = document.createElement("div");
                    row.className = "confirmation-item";
                    row.innerHTML = `
                        <div>
                            <strong>${escapeHTML(name)}</strong>
                            <span>× ${quantity}</span>
                        </div>
                        <strong>${formatRupiah(subtotal)}</strong>
                    `;

                    confirmationItems.appendChild(row);
                });
            } else {
                confirmationItems.innerHTML = `
                    <p class="empty-order">Detail produk tidak tersedia.</p>
                `;
            }

            const total = totalFromOrder || calculatedTotal;

            orderCode.textContent = code;
            confirmationTotal.textContent = formatRupiah(total);
            paymentAmount.textContent = formatRupiah(total);

            document.getElementById("customerName").textContent =
                customer + (phone ? " • " + phone : "");

            const schedule = getValue(order, ["schedule", "receiveSchedule", "pickupSchedule"], "-");
            document.getElementById("receiveSchedule").textContent = schedule;

            const isDelivery = method.includes("delivery") || method.includes("antar");

            if (isDelivery) {
                document.getElementById("receiveMethod").textContent = "Diantar";
                document.getElementById("pickupLocation").textContent = "Pengantaran ke lokasi pemesan";
                document.getElementById("deliveryInformation").hidden = false;

                document.getElementById("deliveryAddress").textContent =
                    getValue(order, ["address", "deliveryAddress", "lokasi"], "-");

                document.getElementById("deliverySchedule").textContent = schedule;
            } else {
                document.getElementById("receiveMethod").textContent = "Ambil di Tempat";
            }

            const isCash = payment.includes("cash") || payment.includes("tunai");

            if (isCash) {
                document.getElementById("qrisPanel").hidden = true;
                document.getElementById("cashPanel").hidden = false;
                orderStatus.textContent = "Status: Tercatat";
            } else {
                orderStatus.textContent = "Status: Menunggu Pembayaran";
                startPaymentTimer();
            }

            document.getElementById("copyOrderButton").addEventListener("click", () => {
                navigator.clipboard.writeText(code)
                    .then(() => alert("Kode pesanan berhasil disalin: " + code))
                    .catch(() => alert("Kode pesanan: " + code));
            });
        }

        function escapeHTML(value) {
            return String(value).replace(/[&<>"']/g, character => ({
                "&": "&amp;",
                "<": "&lt;",
                ">": "&gt;",
                '"': "&quot;",
                "'": "&#039;"
            })[character]);
        }

        function startPaymentTimer() {
            let remaining = 30 * 60;
            const timerElement = document.getElementById("paymentTimer");

            const interval = setInterval(() => {
                const minutes = Math.floor(remaining / 60);
                const seconds = remaining % 60;

                timerElement.textContent =
                    String(minutes).padStart(2, "0") + ":" +
                    String(seconds).padStart(2, "0");

                if (remaining <= 0) {
                    clearInterval(interval);
                    timerElement.textContent = "00:00";
                    timerElement.classList.add("timer-expired");
                }

                remaining--;
            }, 1000);
        }

        document.getElementById("paymentProof").addEventListener("change", function () {
            const fileName = document.getElementById("proofFileName");

            if (this.files.length > 0) {
                fileName.textContent = "File dipilih: " + this.files[0].name;
            } else {
                fileName.textContent = "Belum ada bukti pembayaran dipilih";
            }
        });

        displayOrder();
    </script>
@endsection
