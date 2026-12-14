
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

    <main class="admin-main">

        {{-- Topbar --}}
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

        {{-- KPI --}}
        <section class="stats-summary-grid">
            <div class="stats-summary-card">
                <span class="stats-card-label">Total pendapatan</span>
                <strong class="stats-card-value" id="statRevenue">
                    Rp{{ number_format($kpi7['revenue'], 0, ',', '.') }}
                </strong>
            </div>

            <div class="stats-summary-card">
                <span class="stats-card-label">Total pesanan</span>
                <strong class="stats-card-value" id="statOrders">
                    {{ number_format($kpi7['orders'], 0, ',', '.') }}
                </strong>
            </div>

            <div class="stats-summary-card">
                <span class="stats-card-label">Rata-rata order</span>
                <strong class="stats-card-value" id="statAvgOrder">
                    Rp{{ number_format($kpi7['avg'], 0, ',', '.') }}
                </strong>
            </div>

            <div class="stats-summary-card">
                <span class="stats-card-label">Pelanggan baru</span>
                <strong class="stats-card-value" id="statNewCustomers">
                    {{ number_format($customers7, 0, ',', '.') }}
                </strong>
            </div>
        </section>

        {{-- Grafik dan Kategori --}}
        <div class="stats-charts-grid">

            {{-- Grafik Revenue --}}
            <section class="stats-panel">
                <div class="stats-panel-header">
                    <h2 id="chartTitle">Pendapatan Mingguan</h2>

                    <button type="button"
                        class="btn-period-toggle"
                        id="periodToggleBtn"
                        data-period="7d">
                        7 hari
                    </button>
                </div>

                <div class="revenue-chart-wrap">
                    <div class="chart-tooltip" id="chartTooltip"></div>
                    <svg class="revenue-svg" id="revenueSvg" viewBox="0 0 460 190"></svg>
                    <div class="chart-x-labels" id="chartXLabels"></div>
                </div>
            </section>

            {{-- Penjualan per Kategori --}}
            <section class="stats-panel">
                <div class="stats-panel-header">
                    <h2>Penjualan per Kategori</h2>
                </div>

                <div class="category-bars-list">
                    @forelse ($categorySales as $cat)
                        <div class="category-bar-item">
                            <div class="category-bar-top">
                                <span class="category-bar-name">{{ $cat['name'] }}</span>
                                <span class="category-bar-percent">{{ $cat['percent'] }}%</span>
                            </div>

                            <div class="category-bar-track">
                                <div class="category-bar-fill"
                                    style="width: {{ $cat['percent'] }}%;">
                                </div>
                            </div>
                        </div>
                    @empty
                        <p>Belum ada data penjualan kategori.</p>
                    @endforelse
                </div>
            </section>

        </div>

        {{-- Produk Terlaris --}}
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
                        @forelse ($bestSellers as $item)
                            <tr>
                                <td class="col-product">{{ $item->name }}</td>
                                <td>{{ $item->sold }}</td>
                                <td class="col-revenue">
                                    Rp{{ number_format($item->revenue, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" style="text-align: center;">
                                    Belum ada data produk terjual.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

    </main>

    {{-- Data dari Controller untuk JavaScript --}}
    <script>
        window.statisticsData = {
            '7d': {
                title: 'Pendapatan Mingguan',
                btnText: '7 hari',
                kpi: {
                    revenue: {{ $kpi7['revenue'] }},
                    orders: {{ $kpi7['orders'] }},
                    avg: {{ $kpi7['avg'] }},
                    customers: {{ $customers7 }}
                },
                labels: @json($labels7),
                values: @json($values7)
            },

            '30d': {
                title: 'Pendapatan 30 Hari Terakhir',
                btnText: '30 hari',
                kpi: {
                    revenue: {{ $kpi30['revenue'] }},
                    orders: {{ $kpi30['orders'] }},
                    avg: {{ $kpi30['avg'] }},
                    customers: {{ $customers30 }}
                },
                labels: @json($labels30),
                values: @json($values30)
            }
        };
    </script>

</body>
</html>
