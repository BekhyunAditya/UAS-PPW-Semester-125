@extends('layouts.public')

@section('html-lang', 'id')

@section('head')
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Produk | Danus BEMP</title>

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
<!-- HEADER -->


    <!-- JUDUL HALAMAN -->
<section class="danus-page-banner">
    <div class="danus-banner-content">
        <h1>Detail Produk</h1>

        <div class="danus-banner-breadcrumb">
            <a href="/">Beranda</a>
            <span></span>
            <a href="/danus">Danus</a>
            <span></span>
            <span id="breadcrumbProduct">Detail Produk</span>
        </div>
    </div>
</section>

    <!-- DETAIL PRODUK -->
    <main class="detail-page">

        <a href="/danus" class="detail-back">
            ← Kembali ke Katalog
        </a>

        <section class="detail-product-layout">

            <!-- GAMBAR PRODUK -->
            <div class="detail-image-box">
                <img id="productImage" src="/frontend/" alt="Foto Produk">
                <span id="productCategory" class="detail-category"></span>
            </div>

            <!-- INFORMASI PRODUK -->
            <div class="detail-product-info">

                <span class="detail-label">PRODUK DANUS BEMP</span>

                <h1 id="productName">Nama Produk</h1>

                <p id="productPrice" class="detail-price"></p>

                <div class="detail-stock">
                    <span id="productStockBadge" class="stock-badge"></span>
                    <span id="productStockText"></span>
                </div>

                <div class="detail-divider"></div>

                <h3>Deskripsi Produk</h3>
                <p id="productDescription" class="detail-description"></p>

                <div class="detail-divider"></div>

                <!-- JUMLAH -->
                <div class="detail-quantity">
                    <label for="productQuantity">Jumlah Pembelian</label>

                    <div class="quantity-control">
                        <button type="button" id="decreaseQuantity">−</button>
                        <input type="number" id="productQuantity"
                            value="1" min="1" readonly>
                        <button type="button" id="increaseQuantity">+</button>
                    </div>
                </div>

                <!-- SUBTOTAL -->
                <div class="detail-subtotal">
                    <span>Subtotal</span>
                    <strong id="productSubtotal">Rp0</strong>
                </div>

                <button type="button" id="addToCartButton"
                    class="detail-add-button">
                    + Tambahkan ke Keranjang
                </button>

                <a href="/danus/checkout" class="detail-checkout-link">
                    Lihat Keranjang
                </a>

                <p id="detailMessage" class="detail-message"></p>

            </div>
        </section>

        <!-- INFORMASI TAMBAHAN -->
        <section class="detail-extra">
            <div>
                <span>📦</span>
                <h4>Produk Danus</h4>
                <p>Produk yang dijual untuk mendukung kegiatan BEMP Ilmu Komputer.</p>
            </div>

            <div>
                <span>🛍️</span>
                <h4>Pemesanan Mudah</h4>
                <p>Pilih produk dan jumlah pembelian, lalu lanjutkan ke checkout.</p>
            </div>

            <div>
                <span>📍</span>
                <h4>Pengambilan</h4>
                <p>Informasi pengambilan dan pengantaran tersedia saat checkout.</p>
            </div>
        </section>

    </main>

    <!-- FOOTER -->
@endsection

@section('footer')
<x-frontend.public-footer />
@endsection

@section('scripts')
<script src="/frontend/assets/js/danus-public.js" defer></script>
@endsection
