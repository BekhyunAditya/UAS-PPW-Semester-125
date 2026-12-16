<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Florea - Rangkai Buket Impianmu</title>
    <link rel="icon" type="image/png" href="{{ asset('images/Florea-logo.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,200..800&family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
    @vite([
        'resources/css/global.css',
        'resources/css/beranda.css',
        'resources/js/global.js',
        'resources/js/beranda.js'
    ])
</head>

<body data-logged-in="{{ auth()->check() ? 'true' : 'false' }}">
    @auth 
        @include('navbarafter')
    @else
        @include('navbarbefore')
    @endauth

    <main>
    <section class='hero-section'>
        <div class='hero-container'>
            <div class='hero-content'>
                <h2>FLOWERSHOP</h2>
                <h1>Rangkai buket impianmu, <span class='highlight'>pantau sampai tiba</span></h1>

                <p>Pilih dari katalog atau rancang sendiri buketmu. Status pesanan bisa dicek kapan saja, tanpa menunggu balasan chat.</p>

                <div class='hero-btn'>
                    <a href='{{ url("/catalogue") }}' class='katalog-btn'>Lihat katalog</a>
                    <a href='{{ url("/custom-buket")}}' class='custom-btn'>Rancang Buket</a>
                </div>
            </div>

            <div class='hero-image'>
                <img src="{{asset ('images/Scarlet Romance.png')}}" alt='Scarlet Romance Bouquet'>
            </div>
        </div>
    </section>

    <section class='katalog-section'>
        <div class='subheader'>
            <div class='subheading'>
                <h2>KATALOG</h2>
                <h3>Paling Banyak Dipesan</h3>
            </div>
            <a href='{{ url("/catalogue") }}' class='lihat-semua'>Lihat Semua &rarr;</a>
        </div>


       
    <div class="produk-grid">
        @forelse ($featuredProducts as $item)

            @php
                $isOut = !$item->is_available || $item->status === 'out';

                $isBestSeller = $loop->first
                    && $item->order_details_count > 0;

                $badgeClass = match (true) {
                    $isOut => 'stok-habis',
                    $item->status === 'low' => 'stok-terbatas',
                    $item->status === 'best' || $isBestSeller => 'bestseller',
                    default => 'tersedia',
                };

                $badgeLabel = match (true) {
                    $isOut => 'Stok Habis',
                    $item->status === 'low' => 'Stok Terbatas',
                    $item->status === 'best' || $isBestSeller => 'Terlaris',
                    default => 'Stok Tersedia',
                };
            @endphp

            <div class="produk-card {{ $isOut ? 'stok-habis' : '' }}"
                data-id="{{ $item->id_product }}">

                <div class="produk-img">
                    <span class="badge {{ $badgeClass }}">
                        {{ $badgeLabel }}
                    </span>

                    @if ($item->img_product)
                        <img
                            src="{{ asset('images/' . $item->img_product) }}"
                            alt="{{ $item->name_product }}"
                        >
                    @else
                        <span class="material-symbols-outlined">
                            local_florist
                        </span>
                    @endif
                </div>

                <div class="produk-detail">
                    <h3 class="nama-produk">
                        {{ $item->name_product }}
                    </h3>

                    <p class="harga-produk">
                        Rp {{ number_format($item->product_price, 0, ',', '.') }}
                    </p>

                    <p class="deskripsi-produk">
                        {{ $item->description }}
                    </p>
                </div>

                <div class="produk-btn">
                    <div class="qty-control">
                        <button type="button" class="qty-btn minus" disabled>
                            <span class="material-symbols-outlined">remove</span>
                        </button>

                        <span class="qty-nilai">1</span>

                        <button type="button"
                            class="qty-btn plus"
                            {{ $isOut ? 'disabled' : '' }}>
                            <span class="material-symbols-outlined">add</span>
                        </button>
                    </div>

                    <button type="button"
                        class="btn-tambah"
                        {{ $isOut ? 'disabled' : '' }}>
                        <span class="material-symbols-outlined">
                            shopping_cart
                        </span>
                    </button>
                </div>
            </div>

        @empty
            <p>Belum ada produk yang tersedia.</p>
        @endforelse
    </div>
            
    </section>

    <section class='carapesan-section' id='cara-pesan'>
        <div class='subheader'>
            <div class='subheading'>
                <h2>CARA PESAN</h2>
                <h3>Empat langkah sampai buket tiba</h3>
            </div>
        </div>

        <div class="carapesan-grid">
            <div class="carapesan-card">
                <div class="nomor">1</div>
                <h3>Pilih buket</h3>
                <p>Pilih dari katalog atau rancang sendiri lewat halaman kustom</p>
            </div>

            <div class="carapesan-card">
                <div class="nomor">2</div>
                <h3>Tulis kartu</h3>
                <p>Tambahkan kartu ucapan dengan template pilihanmu.</p>
            </div>

            <div class="carapesan-card">
                <div class="nomor">3</div>
                <h3>Pilih opsi pengambilan dan bayar</h3>
                <p>Pilih antar atau ambil di toko, lalu lakukan pembayaran.</p>
            </div>

            <div class="carapesan-card">
                <div class="nomor">4</div>
                <h3>Pantau progresnya</h3>
                <p>Lihat status buket dari diterima, dibuat, sampai siap diantar atau diambil.</p>
            </div>
        </div>
    </section>

    <section class='faq-section' id='faq'>
        <div class='subheader'>
            <div class='subheading'>
                <h2>FAQ</h2>
                <h3>Pertanyaan yang sering ditanyakan</h3>
            </div>
        </div>

        <div class="faq-list">
            <div class="faq-item">
                <button type="button" class="faq-question">                        
                    <span>Bagaimana cara memesan buket?</span>
                    <span class="material-symbols-outlined open-faq">keyboard_arrow_down</span>
                </button>

                <div class="faq-answer">
                    <p>
                        Kamu bisa memilih buket siap kirim melalui menu Katalog atau merancang sendiri di menu Buket Kustom, lalu menambahkannya ke keranjang. Setelah masuk ke akunmu, lengkapi detail pemesanan, tulis isi kartu ucapan jika diperlukan, pilih metode pengambilan/pengiriman, dan selesaikan pembayaran.
                    </p>
                </div>
            </div>

            <div class="faq-item">
                <button type="button" class="faq-question">                        
                    <span>Apakah buket bisa diambil di toko?</span>
                    <span class="material-symbols-outlined open-faq">keyboard_arrow_down</span>
                </button>

                <div class="faq-answer">
                    <p>
                        Bisa. Saat proses pemesanan di halaman keranjang belanja, kamu dapat memilih opsi Ambil di Toko sesuai jadwal yang tersedia, atau memilih layanan Pengiriman ke alamat tujuan yang tersimpan pada menu Daftar Alamat di profilmu.
                    </p>
                </div>
            </div>

            <div class="faq-item">
                <button type="button" class="faq-question">                        
                    <span>Berapa lama buket dikerjakan?</span>
                    <span class="material-symbols-outlined open-faq">keyboard_arrow_down</span>
                </button>

                <div class="faq-answer">
                    <p>
                        Untuk buket pada Katalog yang berstatus Stok Tersedia, pesanan diproses pada hari yang sama setelah pembayaran terverifikasi. Sementara itu, untuk pesanan Buket Kustom atau pesanan dalam jumlah banyak membutuhkan waktu pengerjaan sekitar 2–4 hari tergantung tingkat kerumitan rangkaian.
                    </p>
                </div>
            </div>

            <div class="faq-item">
                <button type="button" class="faq-question">                        
                    <span>Bagaimana cara melihat status pesananku?</span>
                    <span class="material-symbols-outlined open-faq">keyboard_arrow_down</span>
                </button>

                <div class="faq-answer">
                    <p>
                        Setelah daftar dan masuk ke akun Florea, buka menu Pesananku pada navigasi atas. Di halaman tersebut kamu dapat memantau status pesananmu secara berkala, mulai dari Menunggu Pembayaran, Sedang Berlangsung (diproses/dikirim), hingga melihat rincian transaksi sebelumnya di tab Riwayat Pemesanan.
                    </p>
                </div>
            </div>
        </div>
    </section>
    </main>

    <script>
        document.addEventListener('click', (e) => {
            const addBtn = e.target.closest('.btn-tambah');
            if (!addBtn || addBtn.disabled) return;
            const card = addBtn.closest('.produk-card');
            if (!card || !card.dataset.id) return;
            if (typeof window.checkLoginBeforeOrder === 'function' && !window.checkLoginBeforeOrder()) return;

            const qtyEl = card.querySelector('.qty-nilai');
            const qty = qtyEl ? (parseInt(qtyEl.textContent, 10) || 1) : 1;

            fetch(`/keranjang/add/${card.dataset.id}`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ qty }),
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
        });
    </script>

    @include('footer')
</body>
</html>