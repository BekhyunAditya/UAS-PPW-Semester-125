<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Statistics Florist - Florea</title>
    <link rel="icon" type="image/png" href="{{ asset('images/Florea-logo.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,200..800&family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />

    @vite([
        'resources/css/global.css',
        'resources/css/admin.css',
        'resources/css/admin-statistics.css',
        'resources/js/global.js',
        'resources/js/admin-statistics.js'
    ])
</head>

<body class="admin-body">
    @include('admin-sidebar')

    @php
        $kpiCards = [
            ['id' => 'statRevenue', 'label' => 'Total pendapatan', 'value' => 'Rp50.000.000'],
            ['id' => 'statOrders', 'label' => 'Total pesanan', 'value' => '320'],
            ['id' => 'statAvgOrder', 'label' => 'Rata-rata order', 'value' => 'Rp156.000'],
            ['id' => 'statNewCustomers', 'label' => 'Pelanggan baru', 'value' => '48'],
        ];

        $categorySales = [
            ['name' => 'Buket', 'percent' => 80],
            ['name' => 'Karangan Bunga', 'percent' => 55],
            ['name' => 'Hampers', 'percent' => 40],
            ['name' => 'Bunga kering', 'percent' => 25],
        ];

        $bestSellers = [
            ['name' => 'Buket Mawar Pink', 'sold' => 42, 'revenue' => 14700000],
            ['name' => 'Buket 12 Mawar Merah', 'sold' => 31, 'revenue' => 13950000],
            ['name' => 'Kotak Bunga Peony', 'sold' => 20, 'revenue' => 10400000],
        ];
    @endphp

    <main class="admin-main">
        {{-- Topbar Judul & Profil --}}
        <div class="dashboard-topbar">
            <div class="greeting-box">
                <h1>Statistik</h1>
                <p>Ringkasan performa penjualan tokomu.</p>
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

        {{-- 4 Kartu Ringkasan KPI --}}
        <section class="stats-summary-grid">
            @foreach ($kpiCards as $kpi)
                <div class="stats-summary-card">
                    <span class="stats-card-label">{{ $kpi['label'] }}</span>
                    <strong class="stats-card-value" id="{{ $kpi['id'] }}">{{ $kpi['value'] }}</strong>
                </div>
            @endforeach
        </section>

        {{-- Baris Grafik: Revenue Mingguan (Kiri) & Penjualan per Kategori (Kanan) --}}
        <div class="stats-charts-grid">
            {{-- Kartu Kiri: Grafik Garis Revenue --}}
            <section class="stats-panel">
                <div class="stats-panel-header">
                    <h2 id="chartTitle">Pendapatan Mingguan</h2>
                    <button type="button" class="btn-period-toggle" id="periodToggleBtn" data-period="7d">7 hari</button>
                </div>

                <div class="revenue-chart-wrap">
                    <div class="chart-tooltip" id="chartTooltip"></div>
                    <svg class="revenue-svg" id="revenueSvg" viewBox="0 0 460 190"></svg>
                    <div class="chart-x-labels" id="chartXLabels"></div>
                </div>
            </section>

            {{-- Kartu Kanan: Progress Bar Kategori --}}
            <section class="stats-panel">
                <div class="stats-panel-header">
                    <h2>Penjualan per Kategori</h2>
                </div>

                <div class="category-bars-list">
                    @foreach ($categorySales as $cat)
                        <div class="category-bar-item">
                            <div class="category-bar-top">
                                <span class="category-bar-name">{{ $cat['name'] }}</span>
                                <span class="category-bar-percent">{{ $cat['percent'] }}%</span>
                            </div>
                            <div class="category-bar-track">
                                <div class="category-bar-fill" style="width: {{ $cat['percent'] }}%;"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        </div>

        {{-- Tabel Bawah: Produk Terlaris --}}
        <section class="stats-panel">
            <div class="stats-panel-header">
                <h2>Produk Terlaris</h2>
            </div>

            <div class="stats-table-wrap">
                <table class="stats-table">
                    <thead>
                        <tr>
                            <th>Produk</th>
                            <th>Terjual</th>
                            <th>Pendapatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($bestSellers as $item)
                            <tr>
                                <td class="col-product">{{ $item['name'] }}</td>
                                <td>{{ $item['sold'] }}</td>
                                <td class="col-revenue">Rp{{ number_format($item['revenue'], 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</body>
</html>