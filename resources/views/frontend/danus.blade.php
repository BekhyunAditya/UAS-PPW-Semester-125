@extends('layouts.public')

@section('html-lang', 'id')

@section('head')
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Danus | BEMP Ilmu Komputer</title>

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


    <!-- BANNER -->
    <section class="page-banner">
        <h1>Danus</h1>
        <div class="breadcrumb">
            <a href="/">Beranda</a>
            &nbsp; › &nbsp;
            Danus — Belanja, dukung, dan nikmati produk BEMP
        </div>
    </section>

    <!-- KONTEN DANUS -->
    <main class="danus-page">

        <!-- INFORMASI PENGAMBILAN -->
        <section class="danus-information">

            <div class="danus-information-item">
                <span class="danus-information-icon">📅</span>
                <div>
                    <h4>Pengambilan</h4>
                    <p>Jumat, 28 Nov 2026</p>
                    <small>12.00 – 14.00 WIB</small>
                </div>
            </div>

            <div class="danus-information-item">
                <span class="danus-information-icon">📍</span>
                <div>
                    <h4>Lokasi</h4>
                    <p>Lobi Gedung Dewi Sartika, UNJ</p>
                </div>
            </div>

            <div class="danus-information-item">
                <span class="danus-information-icon">🚚</span>
                <div>
                    <h4>Pengantaran</h4>
                    <p>Tersedia, pilih saat checkout</p>
                </div>
            </div>

        </section>

        <!-- STATUS STOK -->
        <div class="danus-stock-legend">
            <strong>Status stok:</strong>
            <span class="stock-badge stock-available">Tersedia</span>
            <span class="stock-badge stock-low">Stok menipis</span>
            <span class="stock-badge stock-empty">Sold Out</span>
        </div>

        <!-- FILTER DAN PENCARIAN -->
        <section class="danus-toolbar-new">

            <div class="danus-filter">
                <button class="danus-filter-btn active" data-category="all">Semua</button>
                <button class="danus-filter-btn" data-category="makanan">Makanan</button>
                <button class="danus-filter-btn" data-category="minuman">Minuman</button>
                <button class="danus-filter-btn" data-category="merchandise">Merchandise</button>
            </div>

            <div class="danus-search">
                <span>⌕</span>
                <input type="text" id="searchProduct" placeholder="Cari produk...">
            </div>

        </section>

        <!-- DAFTAR PRODUK -->
        <section class="danus-container-new" id="productContainer">

            <!-- PRODUK 1 -->
            <article class="danus-card-new"
                data-category="minuman"
                data-name="es teh manis">

                <div class="danus-image-new">
                    <img src="/frontend/assets/tehmanis.jpg" alt="Es Teh Manis">
                </div>

                <div class="danus-info-new">
                    <h3>Es Teh Manis</h3>
                    <p class="danus-price-new">Rp5.000</p>

                    <span class="stock-badge stock-available">Tersedia</span>
                    <p class="stock-description">Stok: 24 porsi</p>

                    <button class="btn-add-new"
                        data-name="Es Teh Manis"
                        data-price="5000">
                        + Tambah
                    </button>

                    <a href="/danus/produk?product=es-teh-manis" class="btn-detail-new">
                        Lihat Detail →
                    </a>
                </div>
            </article>

            <!-- PRODUK 2 -->
            <article class="danus-card-new"
                data-category="makanan"
                data-name="dimsum ayam">

                <div class="danus-image-new">
                    <img src="/frontend/assets/DImsum.jpg" alt="Dimsum Ayam">
                </div>

                <div class="danus-info-new">
                    <h3>Dimsum Ayam</h3>
                    <p class="danus-price-new">Rp15.000</p>

                    <span class="stock-badge stock-low">Stok menipis</span>
                    <p class="stock-description">Sisa 3 porsi</p>

                    <button class="btn-add-new"
                        data-name="Dimsum Ayam"
                        data-price="15000"
                        data-stock="3">
                        + Tambah
                    </button>

                    <a href="/danus/produk?product=dimsum-ayam" class="btn-detail-new">
                        Lihat Detail →
                    </a>
                </div>
            </article>

            <!-- PRODUK 3 -->
            <article class="danus-card-new"
                data-category="merchandise"
                data-name="tote bag bemp">

                <div class="danus-image-new">
                    <img src="/frontend/assets/03_tote_bag_katalog_900x600.png" alt="Tote Bag BEMP">
                </div>

                <div class="danus-info-new">
                    <h3>Tote Bag BEMP</h3>
                    <p class="danus-price-new">Rp70.000</p>

                    <span class="stock-badge stock-available">Tersedia</span>
                    <p class="stock-description">Stok: 12 pcs</p>

                    <button class="btn-add-new"
                        data-name="Tote Bag BEMP"
                        data-price="70000">
                        + Tambah
                    </button>

                    <a href="/danus/produk?product=tote-bag" class="btn-detail-new">
                        Lihat Detail →
                    </a>
                </div>
            </article>

            <!-- PRODUK 4 -->
            <article class="danus-card-new"
                data-category="minuman"
                data-name="kopi susu">

                <div class="danus-image-new">
                    <img src="/frontend/assets/05_kopi_susu_katalog_900x600.png" alt="Kopi Susu">
                </div>

                <div class="danus-info-new">
                    <h3>Kopi Susu</h3>
                    <p class="danus-price-new">Rp12.000</p>

                    <span class="stock-badge stock-empty">Sold Out</span>
                    <p class="stock-description">Stok habis</p>

                    <button class="btn-add-new" disabled>
                        Stok Habis
                    </button>

                    <a href="/danus/produk?product=kopi-susu" class="btn-detail-new">
                        Lihat Detail →
                    </a>
                </div>
            </article>

            <!-- PRODUK 5 -->
            <article class="danus-card-new"
                data-category="makanan"
                data-name="brownies cup">

                <div class="danus-image-new">
                    <img src="/frontend/assets/brownies%20cup.jpg" alt="Brownies Cup">
                </div>

                <div class="danus-info-new">
                    <h3>Brownies Cup</h3>
                    <p class="danus-price-new">Rp10.000</p>

                    <span class="stock-badge stock-available">Tersedia</span>
                    <p class="stock-description">Stok: 18 porsi</p>

                    <button class="btn-add-new"
                        data-name="Brownies Cup"
                        data-price="10000">
                        + Tambah
                    </button>

                    <a href="/danus/produk?product=brownies-cup" class="btn-detail-new">
                        Lihat Detail →
                    </a>
                </div>
            </article>

            <!-- PRODUK 6 -->
            <article class="danus-card-new"
                data-category="merchandise"
                data-name="stiker pack">

                <div class="danus-image-new">
                    <img src="/frontend/assets/06_stiker_bemp_katalog_900x600.png" alt="Stiker Pack">
                </div>

                <div class="danus-info-new">
                    <h3>Stiker Pack</h3>
                    <p class="danus-price-new">Rp8.000</p>

                    <span class="stock-badge stock-empty">Sold Out</span>
                    <p class="stock-description">Stok habis</p>

                    <button class="btn-add-new" disabled>
                        Stok Habis
                    </button>

                    <a href="/danus/produk?product=stiker-pack" class="btn-detail-new">
                        Lihat Detail →
                    </a>
                </div>
            </article>

            <!-- PRODUK 7 -->
            <article class="danus-card-new"
                data-category="merchandise"
                data-name="kaos bemp">

                <div class="danus-image-new">
                    <img src="/frontend/assets/04_kaos_bemp_katalog_900x600.png" alt="Kaos BEMP">
                </div>

                <div class="danus-info-new">
                    <h3>Kaos BEMP</h3>
                    <p class="danus-price-new">Rp95.000</p>

                    <span class="stock-badge stock-low">Stok menipis</span>
                    <p class="stock-description">Sisa 2 pcs</p>

                    <button class="btn-add-new"
                        data-name="Kaos BEMP"
                        data-price="95000"
                        data-stock="2">
                        + Tambah
                    </button>

                    <a href="/danus/produk?product=kaos-bemp" class="btn-detail-new">
                        Lihat Detail →
                    </a>
                </div>
            </article>

            <!-- PRODUK 8 -->
            <article class="danus-card-new"
                data-category="minuman"
                data-name="air mineral">

                <div class="danus-image-new">
                    <img src="/frontend/assets/02_air_mineral_katalog_900x600.png" alt="Air Mineral">
                </div>

                <div class="danus-info-new">
                    <h3>Air Mineral</h3>
                    <p class="danus-price-new">Rp3.000</p>

                    <span class="stock-badge stock-available">Tersedia</span>
                    <p class="stock-description">Stok: 60 botol</p>

                    <button class="btn-add-new"
                        data-name="Air Mineral"
                        data-price="3000">
                        + Tambah
                    </button>

                    <a href="/danus/produk?product=air-mineral" class="btn-detail-new">
                        Lihat Detail →
                    </a>
                </div>
            </article>

        </section>

        <p class="danus-empty-message" id="emptyMessage" hidden>
            Produk tidak ditemukan.
        </p>

        <!-- KERANJANG -->
        <section class="danus-cart-new">

            <div class="cart-information-new">
                <span class="cart-icon">🛒</span>
                <span id="cartCount">0 produk di keranjang</span>
                <span>•</span>
                <strong id="cartTotal">Rp0</strong>
            </div>

            <button id="checkoutButton" class="btn-checkout-new">
                Lanjut ke Checkout →
            </button>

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
        const formatRupiah = angka =>
            "Rp" + angka.toLocaleString("id-ID");

        let cart = JSON.parse(localStorage.getItem("bempDanusCart")) || [];
        let selectedCategory = "all";

        const productCards = document.querySelectorAll(".danus-card-new");
        const filterButtons = document.querySelectorAll(".danus-filter-btn");
        const searchInput = document.getElementById("searchProduct");
        const cartCount = document.getElementById("cartCount");
        const cartTotal = document.getElementById("cartTotal");
        const checkoutButton = document.getElementById("checkoutButton");
        const emptyMessage = document.getElementById("emptyMessage");

        function filterProducts() {
            const keyword = searchInput.value.toLowerCase();
            let visibleCount = 0;

            productCards.forEach(card => {
                const matchCategory =
                    selectedCategory === "all" ||
                    card.dataset.category === selectedCategory;

                const matchSearch =
                    card.dataset.name.includes(keyword);

                const visible = matchCategory && matchSearch;

                card.hidden = !visible;

                if (visible) visibleCount++;
            });

            emptyMessage.hidden = visibleCount !== 0;
        }

        filterButtons.forEach(button => {
            button.addEventListener("click", () => {
                filterButtons.forEach(btn => btn.classList.remove("active"));
                button.classList.add("active");

                selectedCategory = button.dataset.category;
                filterProducts();
            });
        });

        searchInput.addEventListener("input", filterProducts);

        function saveCart() {
            localStorage.setItem("bempDanusCart", JSON.stringify(cart));
        }

        function updateCart() {
            const totalItems = cart.reduce(
                (total, item) => total + item.quantity, 0
            );

            const totalPrice = cart.reduce(
                (total, item) => total + item.price * item.quantity, 0
            );

            cartCount.textContent = totalItems + " produk di keranjang";
            cartTotal.textContent = formatRupiah(totalPrice);

            saveCart();
        }

        document.querySelectorAll(".btn-add-new:not(:disabled)")
            .forEach(button => {
                button.addEventListener("click", () => {
                    const name = button.dataset.name;
                    const price = Number(button.dataset.price);
                    const stock = button.dataset.stock
                        ? Number(button.dataset.stock)
                        : Infinity;

                    const existing = cart.find(item => item.name === name);

                    if (existing) {
                        if (existing.quantity >= stock) {
                            alert("Jumlah pesanan sudah mencapai batas stok.");
                            return;
                        }

                        existing.quantity++;
                    } else {
                        cart.push({
                            name,
                            price,
                            quantity: 1
                        });
                    }

                    updateCart();
                });
            });

        checkoutButton.addEventListener("click", () => {
            if (cart.length === 0) {
                alert("Keranjang masih kosong. Silakan pilih produk terlebih dahulu.");
                return;
            }

            window.location.href = "/danus/checkout";
        });

        updateCart();
    </script>
@endsection
