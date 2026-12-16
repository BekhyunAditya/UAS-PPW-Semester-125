<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catalog Florist - Florea</title>
    <link rel="icon" type="image/png" href="{{ asset('images/Florea-logo.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,200..800&family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />

    @vite([
        'resources/css/global.css',
        'resources/css/admin.css',
        'resources/css/admin-catalog.css',
        'resources/js/global.js'
    ])
</head>

<body class="admin-body">
    @include('admin-sidebar')

    @php
        $categories = [
            ['key' => 'all', 'label' => 'Semua'],
            ['key' => 'buket', 'label' => 'Buket'],
            ['key' => 'bunga-satuan', 'label' => 'Bunga Satuan'],
            ['key' => 'wrapper', 'label' => 'pembungkus'],
            ['key' => 'accessory', 'label' => 'Aksesoris'],
        ];
    @endphp

    <main class="admin-main">
        <div class="dashboard-topbar">
            <div class="greeting-box">
                <h1>Katalog</h1>
                <p>Kelola semua produk, bunga, pembungkus, dan aksesoris di tokomu.</p>
            </div>

            <div class="user-dropdown">
                <button type="button" class="dropdown-btn" onclick="this.parentElement.classList.toggle('open')">
                    <span class="user-avatar">{{ strtoupper(substr(Auth::user()->name, 0, 1)) }}</span>
                    <span>{{ Auth::user()->name }}</span>
                    <span class="material-symbols-outlined arrow-down">keyboard_arrow_down</span>
                </button>
                <div class="dropdown-menu">
                    <a href="{{ route('logout') }}" class="dropdown-item logout">
                        <span class="material-symbols-outlined dropdown-icon">logout</span>
                        <span>Keluar</span>
                    </a>
                </div>
            </div>
        </div>

        <div class="catalog-toolbar">
            <div class="toolbar-left">
                <div class="search-box">
                    <span class="material-symbols-outlined search-icon">search</span>
                    <input type="text" id="catalogSearchInput" placeholder="Cari produk..." aria-label="Cari produk">
                </div>

                <div class="filter-pills" id="categoryFilterPills">
                    @foreach ($categories as $cat)
                        <button type="button"
                            class="filter-pill {{ $cat['key'] === 'all' ? 'active' : '' }}"
                            data-category="{{ $cat['key'] }}">
                            {{ $cat['label'] }}
                        </button>
                    @endforeach
                </div>
            </div>

            <button type="button" class="btn-add-product" id="openAddModalBtn">
                <span class="material-symbols-outlined">add</span>
                <span>Tambah produk</span>
            </button>
        </div>

        <section class="admin-catalog-grid" id="adminCatalogGrid">
            @foreach ($products as $item)
                @php
                    $statusLabel = match ($item->status) {
                        'out' => 'Habis',
                        'low' => 'Stok tipis',
                        'best' => 'Best seller',
                        default => 'Tersedia',
                    };
                @endphp

                <article class="admin-product-card"
                    data-id="{{ $item->id_product }}"
                    data-name="{{ strtolower($item->name_product) }}"
                    data-category="{{ $item->category }}"
                    data-raw-name="{{ $item->name_product }}"
                    data-raw-price="{{ $item->product_price }}"
                    data-raw-desc="{{ $item->description }}"
                    data-raw-category="{{ $item->category }}"
                    data-raw-status="{{ $item->status }}"
                    data-raw-img="{{ $item->img_product }}">

                    <div class="admin-product-img">
                        @if ($item->img_product)
                            <img src="{{ asset('images/' . $item->img_product) }}" alt="{{ $item->name_product }}">
                        @else
                            <div class="img-placeholder-icon">
                                <span class="material-symbols-outlined">local_florist</span>
                            </div>
                        @endif
                    </div>

                    <div class="admin-product-body">
                        <h3 class="admin-product-title">{{ $item->name_product }}</h3>
                        <p class="admin-product-price">Rp{{ number_format($item->product_price, 0, ',', '.') }}</p>
                        <p class="admin-product-desc">{{ $item->description }}</p>
                    </div>

                    <div class="admin-product-footer">
                        <span class="stock-pill {{ $item->status }}">{{ $statusLabel }}</span>
                        <div class="product-actions">
                            <button type="button" class="btn-edit-product">Edit</button>

                            <form action="{{ route('products.destroy', $item->id_product) }}" method="POST"
                                  class="delete-form" onsubmit="return confirm('Yakin hapus produk ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-delete-product" title="Hapus produk" aria-label="Hapus produk">
                                    <span class="material-symbols-outlined">delete</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </article>
            @endforeach
        </section>

        <div class="catalog-empty-state" id="catalogEmptyState" style="display: none;">
            <span class="material-symbols-outlined">search_off</span>
            <p>Produk tidak ditemukan untuk kata kunci atau kategori ini.</p>
        </div>
    </main>

    {{-- Modal Tambah / Edit Produk --}}
    <div class="admin-modal-overlay" id="productModalOverlay">
        <div class="admin-modal-box">
            <div class="admin-modal-header">
                <h2 id="productModalTitle">Tambah Produk</h2>
                <button type="button" class="modal-close-btn" id="closeProductModalBtn">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>

            <form id="productModalForm" class="admin-modal-form" method="POST"
                  action="{{ route('products.store') }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="_method" id="formMethod" value="POST">

                <div class="form-group">
                    <label for="prodName">Nama Produk</label>
                    <input type="text" name="name_product" id="prodName" placeholder="Contoh: Scarlet Romance Bouquet / Korean Matte Wrap" required>
                </div>

                <div class="form-row-2">
                    <div class="form-group">
                        <label for="prodPrice">Harga (Rp)</label>
                        <input type="number" name="product_price" id="prodPrice" placeholder="150000" min="0" step="1000" required>
                    </div>

                    <div class="form-group">
                        <label for="prodCategory">Kategori</label>
                        <select name="category" id="prodCategory">
                            <option value="buket">Buket</option>
                            <option value="bunga-satuan">Bunga Satuan</option>
                            <option value="wrapper">Pembungkus</option>
                            <option value="accessory">Aksesoris</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="prodStatus">Status Stok</label>
                    <select name="status" id="prodStatus">
                        <option value="available">Tersedia</option>
                        <option value="best">Best seller</option>
                        <option value="low">Stok tipis</option>
                        <option value="out">Habis</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="prodDesc">Deskripsi Produk</label>
                    <textarea name="description" id="prodDesc" rows="3" placeholder="Tuliskan detail bunga, ukuran, bahan Pembungkus, atau aksesoris..."></textarea>
                </div>

                <div class="form-group">
                    <label for="prodImg">Foto Produk</label>
                    <input type="file" name="img_product" id="prodImg" accept="image/*">
                    <img id="prodImgPreview" class="img-preview" alt="Preview foto produk">
                </div>

                <div class="admin-modal-actions">
                    <button type="button" class="btn-modal-cancel" id="cancelProductModalBtn">Batal</button>
                    <button type="submit" class="btn-modal-save">Simpan Produk</button>
                </div>
            </form>
        </div>
    </div>

    @if (session('success'))
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                if (window.showToast) showToast({ type: 'success', title: 'Berhasil', message: @json(session('success')) });
            });
        </script>
    @endif
    @if ($errors->any())
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                if (window.showToast) showToast({ type: 'error', title: 'Gagal', message: @json($errors->first()) });
            });
        </script>
    @endif

    <script>
        const searchInput = document.getElementById('catalogSearchInput');
        const filterButtons = document.querySelectorAll('.filter-pill');
        const emptyState = document.getElementById('catalogEmptyState');
        let activeCategory = 'all';

        function filterCatalog() {
            const keyword = searchInput.value.toLowerCase().trim();
            const cards = document.querySelectorAll('.admin-product-card');
            let visibleCount = 0;
            cards.forEach(card => {
                const matchesSearch = card.dataset.name.includes(keyword);
                const matchesCategory = activeCategory === 'all' || card.dataset.category === activeCategory;
                if (matchesSearch && matchesCategory) { card.style.display = 'flex'; visibleCount++; }
                else { card.style.display = 'none'; }
            });
            emptyState.style.display = visibleCount === 0 ? 'flex' : 'none';
        }
        searchInput.addEventListener('input', filterCatalog);
        filterButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                filterButtons.forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                activeCategory = btn.dataset.category;
                filterCatalog();
            });
        });

        const modalOverlay = document.getElementById('productModalOverlay');
        const modalTitle = document.getElementById('productModalTitle');
        const productForm = document.getElementById('productModalForm');
        const formMethod = document.getElementById('formMethod');
        const prodNameInput = document.getElementById('prodName');
        const prodPriceInput = document.getElementById('prodPrice');
        const prodCategoryInput = document.getElementById('prodCategory');
        const prodStatusInput = document.getElementById('prodStatus');
        const prodDescInput = document.getElementById('prodDesc');
        const prodImgInput = document.getElementById('prodImg');
        const prodImgPreview = document.getElementById('prodImgPreview');

        const storeUrl = "{{ route('products.store') }}";
        const imgBase = "{{ asset('images') }}/";

        function showPreview(src) {
            if (src) {
                prodImgPreview.src = src;
                prodImgPreview.style.display = 'block';
            } else {
                prodImgPreview.removeAttribute('src');
                prodImgPreview.style.display = 'none';
            }
        }

        function openModal(mode, card = null) {
            if (mode === 'edit' && card) {
                modalTitle.textContent = 'Edit Produk';
                prodNameInput.value = card.dataset.rawName;
                prodPriceInput.value = card.dataset.rawPrice;
                prodCategoryInput.value = card.dataset.rawCategory;
                prodStatusInput.value = card.dataset.rawStatus;
                prodDescInput.value = card.dataset.rawDesc;
                prodImgInput.value = '';
                showPreview(card.dataset.rawImg ? imgBase + card.dataset.rawImg : null);
                productForm.action = "{{ url('/admin-catalog') }}/" + card.dataset.id;
                formMethod.value = 'PUT';
            } else {
                modalTitle.textContent = 'Tambah Produk Baru';
                productForm.reset();
                showPreview(null);
                productForm.action = storeUrl;
                formMethod.value = 'POST';
            }
            modalOverlay.classList.add('open');
        }

        function closeModal() { modalOverlay.classList.remove('open'); }

        prodImgInput.addEventListener('change', (e) => {
            const file = e.target.files[0];
            if (file) showPreview(URL.createObjectURL(file));
        });

        document.getElementById('openAddModalBtn').addEventListener('click', () => openModal('add'));
        document.getElementById('closeProductModalBtn').addEventListener('click', closeModal);
        document.getElementById('cancelProductModalBtn').addEventListener('click', closeModal);
        modalOverlay.addEventListener('click', (e) => { if (e.target === modalOverlay) closeModal(); });

        document.getElementById('adminCatalogGrid').addEventListener('click', (e) => {
            if (e.target.classList.contains('btn-edit-product')) {
                openModal('edit', e.target.closest('.admin-product-card'));
            }
        });
    </script>
</body>
</html>