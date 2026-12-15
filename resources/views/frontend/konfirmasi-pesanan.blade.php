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

    <script src="/frontend/assets/js/danus-public.js" defer></script>
@endsection