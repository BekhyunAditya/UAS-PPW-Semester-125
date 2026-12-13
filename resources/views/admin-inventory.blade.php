<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Florist - Florea</title>
    <link rel="icon" type="image/png" href="{{ asset('images/Florea-logo.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,200..800&family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />

    @vite([
        'resources/css/global.css',
        'resources/css/admin.css',
        'resources/css/admin-inventory.css',
        'resources/js/global.js',
        'resources/js/admin-inventory.js',
        'resources/js/admin-select.js'
    ])
</head>

<body class="admin-body">
    @include('admin-sidebar')

    <main class="admin-main">
        <div class="dashboard-topbar">
            <div class="greeting-box">
                <h1>Inventory</h1>
                <p>Pantau stok bunga di tokomu.</p>
            </div>

            <div class="user-dropdown">
                <button type="button" class="dropdown-btn" onclick="this.parentElement.classList.toggle('open')">
                    <span class="user-avatar">N</span>
                    <span>Nazwa Ismi Z.</span>
                    <span class="material-symbols-outlined arrow-down">keyboard_arrow_down</span>
                </button>
                <div class="dropdown-menu">
                    <a href="{{ url('/') }}" class="dropdown-item logout">
                        <span class="material-symbols-outlined dropdown-icon">logout</span>
                        <span>Keluar</span>
                    </a>
                </div>
            </div>
        </div>

        <section class="inventory-summary-grid">
            @foreach ($stockSummary as $card)
                @php
                    // Label kartu ringkasan dalam bahasa Indonesia
                    $summaryLabels = [
                        'summaryTotal'   => 'Total produk',
                        'summaryLow'     => 'Stok rendah',
                        'summaryEmpty'   => 'Stok habis',
                        'summaryRestock' => 'Perlu isi ulang',
                    ];
                @endphp
                <div class="inventory-summary-card">
                    <span class="summary-card-label">{{ $summaryLabels[$card['id']] ?? $card['label'] }}</span>
                    <strong class="summary-card-value" id="{{ $card['id'] }}">{{ $card['value'] }}</strong>
                </div>
            @endforeach
        </section>

        <section class="inventory-panel">
            <div class="inventory-panel-header">
                <h2>Daftar Stok</h2>
                <button type="button" class="btn-add-stock" id="openAddStockModalBtn">
                    <span class="material-symbols-outlined">add</span>
                    <span>Tambah stok</span>
                </button>
            </div>

            <div class="inventory-table-wrap">
                <table class="inventory-table">
                    <thead>
                        <tr>
                            <th>Produk</th>
                            <th>Kategori</th>
                            <th>Stok</th>
                            <th>Min. stok</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="inventoryTableBody">
                        @foreach ($stockItems as $index => $item)
                            @php
                                // Nama kategori ditampilkan dalam bahasa Indonesia
                                $categoryLabels = [
                                    'Bouquet'  => 'Buket',
                                    'Flower'   => 'Bunga',
                                    'Wrapper'  => 'Pembungkus',
                                    'Accessory'=> 'Aksesori',
                                ];
                                $categoryText = $categoryLabels[$item['category']] ?? $item['category'];

                                if ($item['stock'] == 0) {
                                    $statusClass = 'out';
                                    $statusText = 'Habis';
                                } elseif ($item['stock'] <= $item['min_stock']) {
                                    $statusClass = 'low';
                                    $statusText = 'Stok tipis';
                                } else {
                                    $statusClass = 'available';
                                    $statusText = 'Tersedia';
                                }
                            @endphp
                            <tr
                                data-index="{{ $index }}"
                                data-id="{{ $item['id'] }}"
                                data-type="{{ $item['type'] }}"
                                data-name="{{ $item['name'] }}"
                                data-category="{{ $item['category'] }}"
                                data-stock="{{ $item['stock'] }}"
                                data-min="{{ $item['min_stock'] }}"
                            >
                                <td class="col-product">{{ $item['name'] }}</td>
                                <td>{{ $categoryText }}</td>
                                <td class="col-stock">{{ $item['stock'] }}</td>
                                <td class="col-min">{{ $item['min_stock'] }}</td>
                                <td class="col-status">
                                    <span class="stock-pill {{ $statusClass }}">{{ $statusText }}</span>
                                </td>
                                <td class="col-action">
                                    <button type="button" class="btn-restock">Isi ulang stok</button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <div class="admin-modal-overlay" id="restockModalOverlay">
        <div class="admin-modal-box">
            <div class="admin-modal-header">
                <h2>Isi Ulang Stok</h2>
                <button type="button" class="modal-close-btn" data-close-modal="restockModalOverlay">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>

            <form id="restockForm" class="admin-modal-form"
                method="POST"
                action="{{ route('admin-inventory.restock') }}">
                @csrf

                <input type="hidden" id="restockItemId" name="id">
                <input type="hidden" id="restockItemType" name="type">

                <div class="form-group">
                    <label>Nama Produk</label>
                    <input type="text" id="restockProductName" readonly>
                </div>

                <div class="form-row-2">
                    <div class="form-group">
                        <label>Stok Saat Ini</label>
                        <input type="number" id="restockCurrentQty" readonly>
                    </div>
                    <div class="form-group">
                        <label for="restockAddQty">Jumlah Tambah</label>
                        <input type="number" id="restockAddQty" name="quantity" min="1" value="10" required>
                    </div>
                </div>

                <div class="admin-modal-actions">
                    <button type="button" class="btn-modal-cancel" data-close-modal="restockModalOverlay">Batal</button>
                    <button type="submit" class="btn-modal-save">Simpan Stok</button>
                </div>
            </form>
        </div>
    </div>

    <div class="admin-modal-overlay" id="addStockModalOverlay">
        <div class="admin-modal-box">
            <div class="admin-modal-header">
                <h2>Tambah Item Stok</h2>
                <button type="button" class="modal-close-btn" data-close-modal="addStockModalOverlay">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>
          
          
            <form id="addStockForm" class="admin-modal-form"
                method="POST"
                action="{{ route('admin-inventory.add-stock') }}">

                @csrf

                <input type="hidden" id="newStockProductId" name="product_id">

                <!-- Nama Produk Bouquet: searchable dropdown -->
               <!-- Searchable Dropdown Semua Kategori -->
            <div class="form-group">
                <label for="newStockName">Nama Produk</label>

                <input
                    type="text"
                    id="newStockName"
                    name="product_name"
                    list="productOptions"
                    placeholder="Ketik atau pilih produk..."
                    autocomplete="off"
                    required
                >

                <input
                    type="hidden"
                    id="newStockProductId"
                    name="item_id"
                >

                <datalist id="productOptions">

                    <!-- Produk Bouquet dari tabel products -->
                    @foreach (($products ?? []) as $product)
                        <option
                            value="{{ data_get($product, 'name_product') }}"
                            data-id="{{ data_get($product, 'id_product') }}"
                            data-category="Bouquet">
                        </option>
                    @endforeach

                    <!-- Flower dan Wrapper dari inventory_items -->
                    @foreach (($inventoryItems ?? $stockItems ?? []) as $item)
                        <option
                            value="{{ data_get($item, 'name') }}"
                            data-id="{{ data_get($item, 'id') }}"
                            data-category="{{ data_get($item, 'category') }}">
                        </option>
                    @endforeach

                </datalist>
            </div>

                <!-- Kategori -->
                <div class="form-group">
                    <label for="newStockCategory">Kategori</label>
                    <select id="newStockCategory" name="category" required data-custom-select="default">
                        <option value="Bouquet">Buket</option>
                        <option value="Flower">Bunga</option>
                        <option value="Wrapper">Pembungkus</option>
                    </select>
                </div>

                <!-- Stok -->
                <div class="form-row-2">
                    <div class="form-group">
                        <label for="newStockQty">Stok Awal</label>
                        <input
                            type="number"
                            id="newStockQty"
                            name="stock"
                            min="0"
                            value="15"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="newStockMin">Min. Stok</label>
                        <input
                            type="number"
                            id="newStockMin"
                            name="min_stock"
                            min="0"
                            value="10"
                            required
                        >
                    </div>
                </div>

                <div class="admin-modal-actions">
                    <button type="button"
                        class="btn-modal-cancel"
                        data-close-modal="addStockModalOverlay">
                        Batal
                    </button>

                    <button type="submit" class="btn-modal-save">
                        Tambah ke Daftar
                    </button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>