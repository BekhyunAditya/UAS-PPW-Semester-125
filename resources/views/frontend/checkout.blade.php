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
<script src="/frontend/assets/js/danus-public.js" defer></script>
@endsection
