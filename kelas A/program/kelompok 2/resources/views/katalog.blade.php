<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Florea - Katalog</title>
    <link rel="icon" type="image/png" href="{{ asset('images/Florea-logo.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,200..800&family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
    @vite([
        'resources/css/global.css',
        'resources/css/katalog.css',
        'resources/js/global.js',
        'resources/js/katalog.js'
    ])
</head>
<body>
    @auth 
        @include('navbarafter')
    @else
        @include('navbarbefore')
    @endauth

    <main>
        <div class='katalog-header'>
            <h2>BUKET BUNGA</h2>
            <h1>KATALOG</h1>
        </div>

        <div class="toolbar">
            <div class="toolbar-left">
                <div class="search-box">
                    <span class="material-symbols-outlined">search</span>
                    <input type="text" id="search-bouquet" placeholder="Cari buket atau bunga...">
                    </div>

                <div class="sort-box" id="sort-dropdown">
                    <button type="button" class="sort-trigger" id="sort-trigger"
                        aria-haspopup="listbox" aria-expanded="false">
                        <span class="sort-label" id="sort-label">Terbaru</span>
                        <span class="material-symbols-outlined">expand_more</span>
                    </button>

                    <ul class="sort-menu" role="listbox" aria-label="Urutkan buket">
                        <li>
                            <button type="button" class="sort-option active" data-value="newest"
                                role="option" aria-selected="true">Terbaru</button>
                        </li>
                        <li>
                            <button type="button" class="sort-option" data-value="price-asc"
                                role="option" aria-selected="false">Harga Terendah</button>
                        </li>
                        <li>
                            <button type="button" class="sort-option" data-value="price-desc"
                                role="option" aria-selected="false">Harga Tertinggi</button>
                        </li>
                    </ul>
                </div>
            </div>

            <p class="katalog-count" id="katalog-count">Menampilkan 8 dari 16 buket</p>
        </div>

        <div class="category-bar">
            <button type="button" class="category-tab active" data-category="semua">Semua</button>
            <button type="button" class="category-tab" data-category="ulang-tahun">Ulang Tahun</button>
            <button type="button" class="category-tab" data-category="wisuda">Wisuda</button>
            <button type="button" class="category-tab" data-category="anniversary">Perayaan</button>
            <button type="button" class="category-tab" data-category="terimakasih">Terima kasih</button>
        </div>

        <div class="bouquet-grid" id="bouquet-list">
            @foreach ($products as $item)
                @php
                    $isOut = !$item->is_available || $item->status === 'out';
                    $badgeClass = $isOut ? 'badge-out' : 'badge-' . $item->status;
                    $badgeLabel = match (true) {
                            $isOut => 'Stok habis',
                            $item->status === 'low' => 'Stok terbatas',
                            $item->status === 'best' => 'Terlaris',
                            default => 'Stok Tersedia',
                        };
                @endphp
                <article
                    class="bouquet-card {{ $isOut ? 'is-out' : '' }}"
                    data-id="{{ $item->id_product }}"
                    data-name="{{ strtolower($item->name_product) }}"
                    data-desc="{{ strtolower($item->description) }}"
                    data-category="{{ $item->category }}"
                    data-price="{{ $item->product_price }}">

                    <div class="card-image-box">
                        <span class="stock-badge {{ $badgeClass }}">{{ $badgeLabel }}</span>
                        @if ($item->img_product)
                            <img src="{{ asset('images/' . $item->img_product) }}" alt="{{ $item->name_product }}">
                        @endif
                    </div>

                    <div class="card-body">
                        <h2 class="card-title">{{ $item->name_product }}</h2>
                        <p class="card-price">Rp {{ number_format($item->product_price, 0, ',', '.') }}</p>
                        <p class="card-desc">{{ $item->description }}</p>

                        <div class="card-actions">
                            <div class="qty-control">
                                <button type="button" class="qty-btn minus" {{ $isOut ? 'disabled' : '' }}>
                                    <span class="material-symbols-outlined">remove</span>
                                </button>
                                <span class='qty-nilai'>1</span>
                                <button type="button" class="qty-btn plus" {{ $isOut ? 'disabled' : '' }}>
                                    <span class="material-symbols-outlined">add</span>
                                </button>
                            </div>
                            <button type="button" class="btn-add-cart" {{ $isOut ? 'disabled' : '' }}>
                                <span class="material-symbols-outlined">shopping_cart</span>
                            </button>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="empty-search-state" id="empty-state" style="display: none;">
            <div class="empty-icon-circle">
                <span class="material-symbols-outlined">search</span>
            </div>

            <h2 class="empty-title">Buket tidak ditemukan</h2>
            <p class="empty-desc" id="empty-desc">
                Tidak ada hasil untuk "<span id="empty-keyword"></span>". Coba kata kunci lain atau hapus filter yang aktif.
            </p>

            <div class="empty-actions">
                <button type="button" class="btn-empty-outline" id="btn-clear-search">Hapus Pencarian</button>
                <button type="button" class="btn-empty-text" id="btn-reset-all">Lihat semua buket</button>
            </div>
        </div>

        <nav class="pagination-bar" id="pagination-bar"></nav>
    </main>

    <script>
        document.addEventListener('click', (e) => {
            const addBtn = e.target.closest('.btn-add-cart');
            if (!addBtn || addBtn.disabled) return;
            const card = addBtn.closest('.bouquet-card');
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