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
<!-- JAVASCRIPT -->
    <script>
        const products = {
            "es-teh-manis": {
                name: "Es Teh Manis",
                price: 5000,
                image: "/frontend/assets/tehmanis.jpg",
                category: "Minuman",
                stock: 24,
                description: "Minuman teh manis yang menyegarkan untuk menemani aktivitasmu."
            },

            "dimsum-ayam": {
                name: "Dimsum Ayam",
                price: 15000,
                image: "/frontend/assets/DImsum.jpg",
                category: "Makanan",
                stock: 3,
                description: "Dimsum ayam dengan cita rasa gurih dan tekstur lembut. Cocok untuk camilan."
            },

            "tote-bag": {
                name: "Tote Bag BEMP",
                price: 70000,
                image: "/frontend/assets/03_tote_bag_katalog_900x600.png",
                category: "Merchandise",
                stock: 12,
                description: "Tote bag merchandise BEMP yang praktis digunakan untuk membawa kebutuhan sehari-hari."
            },

            "kopi-susu": {
                name: "Kopi Susu",
                price: 12000,
                image: "/frontend/assets/05_kopi_susu_katalog_900x600.png",
                category: "Minuman",
                stock: 0,
                description: "Minuman kopi susu dengan rasa yang nikmat untuk menemani kegiatanmu."
            },

            "brownies-cup": {
                name: "Brownies Cup",
                price: 10000,
                image: "/frontend/assets/brownies%20cup.jpg",
                category: "Makanan",
                stock: 18,
                description: "Brownies dalam kemasan cup dengan rasa cokelat yang lezat."
            },

            "stiker-pack": {
                name: "Stiker Pack",
                price: 8000,
                image: "/frontend/assets/06_stiker_bemp_katalog_900x600.png",
                category: "Merchandise",
                stock: 0,
                description: "Paket stiker bertema merchandise BEMP untuk melengkapi koleksimu."
            },

            "kaos-bemp": {
                name: "Kaos BEMP",
                price: 95000,
                image: "/frontend/assets/04_kaos_bemp_katalog_900x600.png",
                category: "Merchandise",
                stock: 2,
                description: "Kaos merchandise BEMP Ilmu Komputer dengan desain identitas organisasi."
            },

            "air-mineral": {
                name: "Air Mineral",
                price: 3000,
                image: "/frontend/assets/02_air_mineral_katalog_900x600.png",
                category: "Minuman",
                stock: 60,
                description: "Air mineral untuk menemani aktivitas dan menjaga kebutuhan cairan tubuh."
            }
        };

        const params = new URLSearchParams(window.location.search);
        const productId = params.get("product");
        const product = products[productId];

        const formatRupiah = value =>
            "Rp" + value.toLocaleString("id-ID");

        const quantityInput = document.getElementById("productQuantity");
        const subtotalElement = document.getElementById("productSubtotal");
        const addButton = document.getElementById("addToCartButton");
        const message = document.getElementById("detailMessage");

        let quantity = 1;

        if (!product) {
            document.querySelector(".detail-product-layout").innerHTML = `
                <div class="detail-not-found">
                    <h2>Produk tidak ditemukan</h2>
                    <p>Silakan kembali ke katalog dan pilih produk yang tersedia.</p>
                    <a href="/danus">Kembali ke Katalog</a>
                </div>
            `;
        } else {
            document.title = product.name + " | Danus BEMP";

            document.getElementById("productImage").src = product.image;
            document.getElementById("productImage").alt = product.name;
            document.getElementById("productName").textContent = product.name;
            document.getElementById("productPrice").textContent =
                formatRupiah(product.price);
            document.getElementById("productCategory").textContent =
                product.category;
            document.getElementById("productDescription").textContent =
                product.description;
            document.getElementById("breadcrumbProduct").textContent =
                product.name;

            const stockBadge = document.getElementById("productStockBadge");
            const stockText = document.getElementById("productStockText");

            if (product.stock === 0) {
                stockBadge.textContent = "Sold Out";
                stockBadge.classList.add("stock-empty");
                stockText.textContent = "Stok sedang habis";
                addButton.disabled = true;
                addButton.textContent = "Stok Habis";
            } else if (product.stock <= 3) {
                stockBadge.textContent = "Stok Menipis";
                stockBadge.classList.add("stock-low");
                stockText.textContent = "Tersisa " + product.stock + " produk";
            } else {
                stockBadge.textContent = "Tersedia";
                stockBadge.classList.add("stock-available");
                stockText.textContent = "Stok: " + product.stock + " produk";
            }

            function updateSubtotal() {
                quantityInput.value = quantity;
                subtotalElement.textContent =
                    formatRupiah(product.price * quantity);
            }

            document.getElementById("decreaseQuantity")
                .addEventListener("click", () => {
                    if (quantity > 1) {
                        quantity--;
                        updateSubtotal();
                    }
                });

            document.getElementById("increaseQuantity")
                .addEventListener("click", () => {
                    if (quantity < product.stock) {
                        quantity++;
                        updateSubtotal();
                    } else {
                        message.textContent = "Jumlah sudah mencapai batas stok.";
                    }
                });

            addButton.addEventListener("click", () => {
                let cart = JSON.parse(
                    localStorage.getItem("bempDanusCart")
                ) || [];

                const existing = cart.find(
                    item => item.name === product.name
                );

                const currentQuantity = existing
                    ? existing.quantity
                    : 0;

                if (currentQuantity + quantity > product.stock) {
                    message.textContent =
                        "Jumlah melebihi stok yang tersedia.";
                    return;
                }

                if (existing) {
                    existing.quantity += quantity;
                } else {
                    cart.push({
                        name: product.name,
                        price: product.price,
                        quantity: quantity
                    });
                }

                localStorage.setItem(
                    "bempDanusCart",
                    JSON.stringify(cart)
                );

                message.textContent =
                    product.name + " berhasil ditambahkan ke keranjang!";

                message.classList.add("success");
            });

            updateSubtotal();
        }
    </script>
@endsection
