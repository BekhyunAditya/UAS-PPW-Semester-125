<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Rangkai Buket - Florea</title>
    <link rel="icon" type="image/png" href="{{ asset('images/Florea-logo.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,200..800&family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
    @vite([
        'resources/css/global.css',
        'resources/css/custom-buket.css',
        'resources/js/global.js',
        'resources/js/custom-buket.js'
    ])
</head>

<body data-logged-in="{{ auth()->check() ? 'true' : 'false' }}">
    @auth
        @include('navbarafter')
    @else
        @include('navbarbefore')
    @endauth

    <!-- Data Dummy -->
    @php
        $sizes = [
            ['name' => 'Kecil', 'data_size' => 'Buket Kecil', 'max' => 10, 'price' => 100000, 'img' => 'size-small.jpeg', 'best' => false, 'selected' => false],
            ['name' => 'Sedang', 'data_size' => 'Buket Sedang', 'max' => 15, 'price' => 150000, 'img' => 'size-medium.jpeg', 'best' => true, 'selected' => true],
            ['name' => 'Besar', 'data_size' => 'Buket Besar', 'max' => 20, 'price' => 200000, 'img' => 'size-large.jpg', 'best' => false, 'selected' => false],
        ];

        $wrapperColors = [
            ['name' => 'Putih', 'hex' => '#FFFFFF', 'border' => '#D1D5DB', 'selected' => true],
            ['name' => 'Biru', 'hex' => '#93C5FD', 'border' => null, 'selected' => false],
            ['name' => 'Cokelat', 'hex' => '#A47551', 'border' => null, 'selected' => false],
            ['name' => 'Hijau', 'hex' => '#86EFAC', 'border' => null, 'selected' => false],
            ['name' => 'Merah Muda', 'hex' => '#F9A8D4', 'border' => null, 'selected' => false],
            ['name' => 'Krem', 'hex' => '#FDF3DC', 'border' => '#E5D5B5', 'selected' => false],
            ['name' => 'Ungu Muda', 'hex' => '#D8B4FE', 'border' => null, 'selected' => false],
        ];

        $wrapperColors = [
            ['name' => 'Putih', 'hex' => '#FFFFFF', 'border' => '#D1D5DB', 'selected' => true],
            ['name' => 'Biru', 'hex' => '#93C5FD', 'border' => null, 'selected' => false],
            ['name' => 'Cokelat', 'hex' => '#A47551', 'border' => null, 'selected' => false],
            ['name' => 'Hijau', 'hex' => '#86EFAC', 'border' => null, 'selected' => false],
            ['name' => 'Merah Muda', 'hex' => '#F9A8D4', 'border' => null, 'selected' => false],
            ['name' => 'Krem', 'hex' => '#FDF3DC', 'border' => '#E5D5B5', 'selected' => false],
            ['name' => 'Ungu Muda', 'hex' => '#D8B4FE', 'border' => null, 'selected' => false],
        ];
    @endphp

    <!-- Landing Custom Buket -->
    <section class="cb-hero-section" id="cbHeroView">
        <div class="cb-hero-container">
            <div class="cb-hero-image-slot">
                <img src="{{ asset('images/custom-hero-bouquet.png') }}"
                     alt="Buket Bunga Custom Florea"
                     onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                <div class="photo-placeholder-box hero-placeholder" style="display:none;">
                    <img src="/Images/Garden Grace.png" style="width: 150%; height: 150%; object-fit: cover;">
                </div>
            </div>

            <div class="cb-hero-content">
                <p class="cb-hero-tagline">Pilih bunga favoritmu &bull; Sesuaikan desainnya &bull; Buat momen lebih spesial</p>
                <h1 class="cb-hero-title">
                    Lebih dari sekedar bunga,<br>
                    <span>ini adalah ungkapan rasa!</span>
                </h1>
                <p class="cb-hero-desc">
                    Rayakan setiap momen spesial dengan buket bunga terbaik dari Florea. Pilih bunga, pembungkus, hingga pita sesuai selera dan momen spesialmu!
                </p>
                <button type="button" class="cb-btn-solid" id="btnStartCustom">
                    Mulai Rangkai Sekarang &rsaquo;
                </button>
            </div>
        </div>
    </section>

    <!-- Menu Utama Custom Buket -->
    <main class="cb-wizard-wrapper" id="cbWizardView" style="display: none;">
        <div class="cb-container">

            <!-- Header Judul & Stepper -->
            <div class="cb-header">
                <h1 class="cb-main-title">Rangkai Buket Bunga</h1>
                <p class="cb-main-subtitle">Rangkai buket impianmu dengan mudah dan buat setiap momen lebih spesial</p>

                <div class="cb-stepper">
                    <div class="step-item active" data-step-indicator="1">
                        <div class="step-circle">1</div>
                        <span class="step-label">Ukuran</span>
                    </div>
                    <div class="step-line" data-line="1"></div>
                    <div class="step-item" data-step-indicator="2">
                        <div class="step-circle">2</div>
                        <span class="step-label">Pilih Bunga</span>
                    </div>
                    <div class="step-line" data-line="2"></div>
                    <div class="step-item" data-step-indicator="3">
                        <div class="step-circle">3</div>
                        <span class="step-label">Pembungkus</span>
                    </div>
                    <div class="step-line" data-line="3"></div>
                    <div class="step-item" data-step-indicator="4">
                        <div class="step-circle">4</div>
                        <span class="step-label">Pesan</span>
                    </div>
                </div>
            </div>

            <!-- Menu 1: Ukuran -->
            <div class="cb-step-panel active" id="step-1">
                <div class="step-center-heading">
                    <h2>Pilih ukuran buket</h2>
                    <p>Pilih ukuran buket untuk menentukan jumlah bunga yang bisa kamu pilih.</p>
                </div>

                <div class="size-grid">
                    @foreach ($sizes as $size)
                        <div class="size-card {{ $size['selected'] ? 'selected' : '' }}"
                             data-size="{{ $size['data_size'] }}"
                             data-max="{{ $size['max'] }}"
                             data-price="{{ $size['price'] }}">
                            @if ($size['best'])
                                <span class="badge-bestseller">Terlaris</span>
                            @endif
                            <div class="size-photo-slot">
                                <img src="{{ asset('images/img_custom/' . $size['img']) }}" alt="{{ $size['data_size'] }}" onerror="this.style.display='none';">
                            </div>
                            <div class="size-card-info">
                                <h3>{{ $size['name'] }}</h3>
                                <span class="size-count">({{ $size['max'] }} bunga)</span>
                                <p class="size-price">Mulai dari Rp{{ number_format($size['price'], 0, ',', '.') }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="step-actions-center">
                    <button type="button" class="cb-btn-solid" onclick="goToStep(2)">Next: Pilih Bunga favoritmu</button>
                </div>
            </div>

            <!-- Menu 2: Bunga -->
            <div class="cb-step-panel" id="step-2">
                <div class="two-col-workspace two-col-workspace--single">
                    <!-- Pilihan Jenis Bunga -->
                    <div class="white-panel">
                        <h2 class="panel-title">Pilih Bungamu</h2>
                        <p class="panel-subtitle">Pilih jenis bunga favoritmu untuk dirangkai (maksimal sesuai ukuran buket).</p>

                        <div class="flower-counter-pill flower-counter-pill--inline">
                            <span id="currentFlowerCount">0</span> / <span id="maxFlowerCount">15</span><br>bunga
                        </div>

                        <hr class="panel-divider">

                        <!-- Alert Validasi -->
                        <div class="cb-alert-box" id="flowerAlert" style="display: none;">
                            <div class="alert-left">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#D81B60" stroke-width="2">
                                    <circle cx="12" cy="12" r="10"></circle>
                                    <line x1="12" y1="8" x2="12" y2="12"></line>
                                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                                </svg>
                                <span><strong>Ups!</strong> Pilih minimal 1 bunga dulu sebelum lanjut ke pembungkus</span>
                            </div>
                            <button type="button" class="alert-close" onclick="this.parentElement.style.display='none'">&times;</button>
                        </div>

                        <!-- Grid Jenis Bunga -->
                        <div class="flower-type-grid">
                            @forelse ($flowers as $flower)
                                <div class="flower-card flower-type-card"
                                     data-flower-id="{{ $flower->id_custom }}"
                                     data-flower-name="{{ $flower->custom_name }}"
                                     data-flower-img="{{ $flower->img_option ? asset('images/' . $flower->img_option) : '' }}"
                                     data-price="{{ $flower->custom_price }}">
                                    <div class="flower-type-img">
                                        @if ($flower->img_option)
                                            <img src="{{ asset('images/' . $flower->img_option) }}" alt="{{ $flower->custom_name }}" loading="lazy" onerror="this.style.display='none';">
                                        @endif
                                    </div>
                                    <h4 class="flower-type-name">{{ $flower->custom_name }}</h4>
                                    <div class="qty-control">
                                        <button type="button" class="qty-btn minus">&minus;</button>
                                        <span class="qty-val">0</span>
                                        <button type="button" class="qty-btn plus">+</button>
                                    </div>
                                </div>
                            @empty
                                <p style="color:#6E5D65; padding:20px 0;">Belum ada bunga tersedia. Admin bisa menambahkannya di katalog admin (kategori "Bunga Satuan").</p>
                            @endforelse
                        </div>
                    </div>

                </div>

                <div class="step-actions-between">
                    <button type="button" class="cb-btn-outline" onclick="goToStep(1)">&lsaquo; Kembali</button>
                    <button type="button" class="cb-btn-solid" id="btnToWrapper">Lanjut: Pembungkus</button>
                </div>
            </div>

            <!-- Menu 3: Wrapper -->
            <div class="cb-step-panel" id="step-3">
                <div class="two-col-workspace two-col-workspace--single">
                    <!-- Pilihan Wrapper, Warna & Add-ons -->
                    <div class="white-panel">
                        <h2 class="panel-title">Pilih jenis pembungkus</h2>
                        <p class="panel-subtitle">Pilih jenis pembungkus, warna kertas, serta aksesoris tambahan untuk mempercantik buketmu!</p>
                        <hr class="panel-divider">

                        <!-- 1. Jenis Wrapping -->
                        <h3 class="sub-section-title">1. Jenis Pembungkus</h3>
                            <div class="wrapper-grid">
                            @forelse ($wrappers as $index => $wrap)
                                <div class="wrapper-card {{ $index === 0 ? 'selected' : '' }}"
                                     data-wrapper="{{ $wrap->custom_name }}"
                                     data-wrapper-price="{{ $wrap->custom_price }}">
                                    <div class="check-badge">&#10003;</div>
                                    <div class="wrapper-photo-slot">
                                        @if ($wrap->img_option)
                                            <img src="{{ asset('images/' . $wrap->img_option) }}" alt="{{ $wrap->custom_name }}" onerror="this.style.display='none';">
                                        @endif
                                    </div>
                                    <h4>{{ $wrap->custom_name }}</h4>
                                </div>
                            @empty
                                <p style="color:#6E5D65;">Belum ada pembungkus tersedia.</p>
                            @endforelse
                        </div>

                        <hr class="panel-divider">

                        <!-- 2. Pilih Warna -->
                        <h3 class="sub-section-title">2. Pilih Warna</h3>
                        <div class="color-swatch-grid">
                            @foreach ($wrapperColors as $color)
                                <button type="button"
                                        class="color-chip {{ $color['selected'] ? 'selected' : '' }}"
                                        data-color="{{ $color['name'] }}">
                                    <span class="swatch-dot"
                                          style="background-color: {{ $color['hex'] }}; {{ $color['border'] ? 'border: 1px solid ' . $color['border'] . ';' : '' }}">
                                    </span>
                                    <span>{{ $color['name'] }}</span>
                                </button>
                            @endforeach
                        </div>

                        <hr class="panel-divider">

                        <!-- 3. Add-ons (Bisa pilih lebih dari 1) -->
                        <h3 class="sub-section-title">3. Aksesoris Tambahan <span class="optional-tag">(Opsional, bisa pilih lebih dari satu)</span></h3>
                            <div class="addons-grid">
                            @forelse ($addons as $addon)
                                <label class="addon-card">
                                    <input type="checkbox"
                                           class="addon-checkbox"
                                           value="{{ $addon->custom_name }}"
                                           data-addon-price="{{ $addon->custom_price }}">
                                    <div class="addon-photo-slot">
                                        @if ($addon->img_option)
                                            <img src="{{ asset('images/' . $addon->img_option) }}" alt="{{ $addon->custom_name }}" onerror="this.style.display='none';">
                                        @endif
                                    </div>
                                    <div class="addon-info">
                                        <h4>{{ $addon->custom_name }}</h4>
                                        <span class="addon-price">+Rp{{ number_format($addon->custom_price, 0, ',', '.') }}</span>
                                    </div>
                                    <div class="addon-check">&#10003;</div>
                                </label>
                            @empty
                                <p style="color:#6E5D65;">Belum ada aksesoris tersedia.</p>
                            @endforelse
                        </div>
                    </div>

                </div>

                <div class="step-actions-between">
                    <button type="button" class="cb-btn-outline" onclick="goToStep(2)">&lsaquo; Kembali</button>
                    <button type="button" class="cb-btn-solid" onclick="goToStep(4)">Lanjut: Selesaikan Pesanan</button>
                </div>
            </div>

            <!-- Menu 4: Ringkasan Order -->
            <div class="cb-step-panel" id="step-4">
                <div class="order-workspace">
                    <div class="white-panel">
                        <h2 class="panel-title">Hampir selesai!</h2>
                        <p class="panel-subtitle">Tulis catatan untuk florist jika kamu ada permintaan khusus.</p>
                        <hr class="panel-divider">

                        <label for="floristNote" class="note-label">Catatan</label>
                        <textarea id="floristNote" class="note-textarea" rows="4" placeholder="Tolong gunakan bunga segar, warna lebih soft, atau tanpa duri <3"></textarea>

                        <div class="note-info-banner">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#D81B60" stroke-width="2">
                                <circle cx="12" cy="12" r="10"></circle>
                                <polyline points="12 6 12 12 16 14"></polyline>
                            </svg>
                            <span>Kami akan berusaha memenuhi permintaanmu sebaik mungkin!</span>
                        </div>
                    </div>

                    <div class="summary-card">
                        <h3 class="summary-heading">RINGKASAN PESANAN</h3>

                        <div class="summary-product">
                            <div class="summary-thumb">
                                <img src="{{ asset('images/summary-thumb.png') }}" alt="Ringkasan Buket" onerror="this.style.display='none';">
                            </div>
                            <div class="summary-product-detail">
                                <h4 id="summarySizeName">Sedang Bouquet</h4>
                                <span id="summaryFlowerCount">15 bunga</span>
                            </div>
                            <span class="summary-product-price" id="summaryBasePrice">Rp.150.000</span>
                        </div>

                        <hr class="panel-divider">

                        <div class="summary-breakdown">
                            <div class="breakdown-row">
                                <div>
                                    <strong>Pembungkus</strong>
                                    <span class="sub-text" id="summaryWrapperName">Pembungkus Korean Style (Putih)</span>
                                </div>
                                <span id="summaryWrapperPrice">Rp0</span>
                            </div>
                            <div class="breakdown-row">
                                <div>
                                    <strong>Aksesoris tambahan</strong>
                                    <span class="sub-text" id="summaryAddonsName">Tidak ada</span>
                                </div>
                                <span id="summaryAddonsPrice">Rp0</span>
                            </div>
                            <div class="breakdown-row">
                                <span>Kartu Ucapan &times; 1</span>
                                <span>Rp0</span>
                            </div>
                        </div>

                        <hr class="panel-divider">

                        <div class="summary-subtotal">
                            <strong>Subtotal</strong>
                            <span class="subtotal-amount" id="summarySubtotal">Rp150.000</span>
                        </div>

                        <button type="button" class="cb-btn-solid btn-full" id="btnAddToCart">
                            Masukkan ke Keranjang
                        </button>

                        <p class="summary-footnote">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                            </svg>
                            Pesanan baru dibuat setelah pembayaran
                        </p>
                    </div>
                </div>

                <div class="step-actions-between">
                    <button type="button" class="cb-btn-outline" onclick="goToStep(3)">&lsaquo; Kembali</button>
                </div>
            </div>

        </div>
    </main>

    <script>
        (function () {
            const btn = document.getElementById('btnAddToCart');
            if (!btn) return;

            btn.addEventListener('click', () => {
                if (typeof window.checkLoginBeforeOrder === 'function' && !window.checkLoginBeforeOrder()) return;

                const sizeName = document.getElementById('summarySizeName')?.textContent.trim() || 'Custom Bouquet';
                const price    = parseInt((document.getElementById('summarySubtotal')?.textContent || '0').replace(/[^\d]/g, ''), 10) || 0;
                const wrapper  = document.getElementById('summaryWrapperName')?.textContent.trim() || '';
                const addons   = document.getElementById('summaryAddonsName')?.textContent.trim() || '';
                const note     = document.getElementById('floristNote')?.value.trim() || '';

                // detail bunga: kumpulkan jenis + jumlah tangkai yang dipilih
                const flowerParts = [];
                document.querySelectorAll('#step-2 .flower-type-card').forEach(card => {
                    const qty = parseInt(card.querySelector('.qty-val')?.textContent || '0', 10) || 0;
                    if (qty > 0) {
                        const name = card.dataset.flowerName || 'Bunga';
                        flowerParts.push(`${qty} ${name}`);
                    }
                });
                const bungaDetail = flowerParts.length
                    ? flowerParts.join(', ')
                    : (document.getElementById('summaryFlowerCount')?.textContent.trim() || '');

                // Ukuran dihapus; pakai detail bunga
                const notes = `Bunga: ${bungaDetail}; Pembungkus: ${wrapper}; Aksesoris: ${addons}`
                            + (note ? `; Catatan: ${note}` : '');

                fetch('/keranjang/add-custom', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ name: 'Custom Buket - ' + sizeName, price: price, notes: notes }),
                })
                .then(r => r.json())
                .then(d => {
                    const badge = document.querySelector('.cart-badge');
                    if (badge && typeof d.count !== 'undefined') {
                        badge.textContent = d.count;
                        badge.style.display = d.count > 0 ? '' : 'none';
                    }
                })
                .catch(() => {
                    if (window.showToast) showToast({ type: 'error', title: 'Gagal', message: 'Gagal menambahkan ke keranjang.' });
                });
            }, true);
        })();
    </script>
    @include('footer')
</body>
</html>
