<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pricing Florist - Florea</title>
    <link rel="icon" type="image/png" href="{{ asset('images/Florea-logo.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,200..800&family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />

    @vite([
        'resources/css/global.css',
        'resources/css/admin.css',
        'resources/css/admin-pricing.css',
        'resources/js/global.js',
        'resources/js/admin-pricing.js'
    ])
</head>

<body class="admin-body">
    @include('admin-sidebar')


    <main class="admin-main">
        {{-- Topbar Judul & Profil --}}
        <div class="dashboard-topbar">
            <div class="greeting-box">
                <h1>Harga</h1>
                <p>Atur harga jual, margin, dan diskon produk</p>
            </div>

            <div class="user-dropdown">
                <button type="button" class="dropdown-btn" onclick="this.parentElement.classList.toggle('open')">
                    <span class="user-avatar">N</span>
                    <span>Admin Florist</span>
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

        {{-- Layout 2 Kolom --}}
        <div class="pricing-layout">
            {{-- Kolom Kiri: Tabel Harga Produk --}}
            <section class="pricing-panel">
                <div class="pricing-panel-header">
                    <h2>Harga Produk</h2>
                </div>

                <div class="pricing-table-wrap">
                    <table class="pricing-table">
                        <thead>
                            <tr>
                                <th>Produk</th>
                                <th>Harga modal</th>
                                <th>Harga jual</th>
                                <th>Margin</th>
                                <th>Diskon</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="pricingTableBody">
                            @foreach ($pricingItems as $index => $item)
                                @php
                                    $displayPrice = $item['final_price'] ?? $item['price'];
                                    $displayMargin = $item['final_margin'] ?? 0;
                                    $displayDiscount = $item['discount'] ?? 0;
                                @endphp
                                <tr
                                    data-index="{{ $index }}"
                                    data-id="{{ $item['id'] }}"
                                    data-type="{{ $item['type'] }}"
                                    data-name="{{ $item['name'] }}"
                                    data-category="{{ $item['category'] }}"
                                    data-cost="{{ $item['cost'] }}"
                                    data-price="{{ $item['price'] }}"
                                    data-discount="{{ $item['discount'] }}"
                                >
                                    <td class="col-product">{{ $item['name'] }}</td>
                                    <td class="col-cost">Rp{{ number_format($item['cost'], 0, ',', '.') }}</td>
                                    <td class="col-price">Rp{{ number_format($displayPrice, 0, ',', '.') }}</td>
                                    <td class="col-margin">{{ $displayMargin }}%</td>
                                    <td class="col-discount">
                                        {{ $displayDiscount > 0 ? $displayDiscount . '%' : '-' }}
                                    </td>
                                    <td class="col-action">
                                        <button type="button" class="btn-edit-price" title="Ubah harga">
                                            <span class="material-symbols-outlined">edit</span>
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- Kolom Kanan: Atur Harga Massal & Promo Aktif --}}
            <aside class="pricing-side">
                <section class="pricing-side-card">
                    <h2>Atur harga massal</h2>
                    <p class="side-card-desc">Naikkan atau turunkan harga untuk satu kategori sekaligus.</p>

                    <form id="bulkPriceForm" class="bulk-price-form"
                        method="POST"
                        action="{{ route('admin-pricing.bulk-update') }}">

                        @csrf
                        <div class="bulk-field">
                            <select id="bulkCategory" name="category" required data-custom-select="pill">
                                <option value="" selected disabled>Kategori</option>
                                <option value="all">Semua Kategori</option>
                                <option value="Bouquet">Buket</option>
                                <option value="Flower">Bunga</option>
                                <option value="Wrapper">Wrapper</option>
                                <option value="Accessory">Accessory</option>
                            </select>
                            <span class="material-symbols-outlined select-arrow">keyboard_arrow_down</span>
                        </div>

                        <div class="bulk-field">
                            <input
                                type="number"
                                id="bulkPercent"
                                name="percent"
                                placeholder="Perubahan (%)"
                                step="1"
                                min="-90"
                                max="300"
                                required
                            >
                        </div>

                        <button type="submit" class="btn-apply-bulk">Terapkan</button>
                        <p class="bulk-feedback" id="bulkFeedback"></p>
                    </form>
                </section>
            </aside>
        </div>
    </main>

    {{-- Modal Ubah Harga Satuan --}}
    <div class="admin-modal-overlay" id="editPriceModalOverlay">
        <div class="admin-modal-box">
            <div class="admin-modal-header">
                <h2>Ubah Harga Produk</h2>
                <button type="button" class="modal-close-btn" data-close-modal="editPriceModalOverlay">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>

            
        <form id="editPriceForm" class="admin-modal-form"
            method="POST"
            action="{{ route('admin-pricing.update-price') }}">

            @csrf

            <input type="hidden" id="editPriceRowIndex">

            <input type="hidden" id="editPriceItemId" name="item_id">
            <input type="hidden" id="editPriceItemType" name="item_type">

            <div class="form-group">
                <label>Nama Produk</label>
                <input type="text" id="editPriceProductName" readonly>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label for="editCostInput">Harga Modal (Rp)</label>
                    <input
                        type="number"
                        id="editCostInput"
                        name="cost_price"
                        min="0"
                        step="1000"
                        required>
                </div>

                <div class="form-group">
                    <label for="editSellInput">Harga Jual (Rp)</label>
                    <input
                        type="number"
                        id="editSellInput"
                        name="selling_price"
                        min="0"
                        step="1000"
                        required>
                </div>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label>Estimasi Margin</label>
                    <input type="text" id="editMarginPreview" readonly>
                </div>

                <div class="form-group">
                    <label for="editDiscountInput">Diskon (%)</label>
                    <input
                        type="number"
                        id="editDiscountInput"
                        name="discount_percent"
                        min="0"
                        max="90"
                        value="0"
                        required>
                </div>
            </div>

            <div class="admin-modal-actions">
                <button type="button"
                    class="btn-modal-cancel"
                    data-close-modal="editPriceModalOverlay">
                    Batal
                </button>

                <button type="submit" class="btn-modal-save">
                    Simpan Perubahan
                </button>
            </div>
        </form>

        </div>
    </div>
</body>
</html>