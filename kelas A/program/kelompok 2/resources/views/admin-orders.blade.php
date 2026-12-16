<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Orders Florist - Florea</title>
    <link rel="icon" type="image/png" href="{{ asset('images/Florea-logo.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,200..800&family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />

    @vite([
        'resources/css/global.css',
        'resources/css/admin.css',
        'resources/css/admin-orders.css',
        'resources/js/global.js',
        'resources/js/admin-orders.js'
    ])
</head>

<body class="admin-body">
    @include('admin-sidebar')

    @php
        $firstOrder = $orders->first();
    @endphp

    <main class="admin-main">
        {{-- Topbar Judul & Profil --}}
        <div class="dashboard-topbar">
            <div class="greeting-box">
                <h1>Pesanan</h1>
                <p>Lacak pesanan dari diterima sampai selesai.</p>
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

        {{-- Toolbar Search & Filter Status --}}
        <div class="orders-toolbar">
            <div class="search-box">
                <span class="material-symbols-outlined search-icon">search</span>
                <input type="text" id="orderSearchInput" placeholder="Cari order ID / pelanggan">
            </div>

            <div class="filter-pills" id="orderStatusPills">
                @foreach ($statusTabs as $tab)
                    <button
                        type="button"
                        class="filter-pill {{ $tab['key'] === 'all' ? 'active' : '' }}"
                        data-status="{{ $tab['key'] }}"
                    >
                        {{ $tab['label'] }}
                    </button>
                @endforeach
            </div>
        </div>

        {{-- Layout 2 Kolom: Tabel Pesanan (Kiri) & Detail Pesanan (Kanan) --}}
        <div class="orders-layout">
            {{-- Kolom Kiri: Tabel Daftar Pesanan --}}
            <section class="orders-panel">
                <div class="orders-table-wrap">
                    <table class="orders-table">
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Customer</th>
                                <th>Items</th>
                                <th>Total</th>
                                <th>Tanggal</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                            <tbody id="ordersTableBody">
                                @foreach ($orders as $index => $order)
                                    <tr
                                        class="{{ $index === 0 ? 'selected' : '' }}"
                                        data-index="{{ $index }}"
                                        data-id="{{ $order['id'] }}"
                                        data-customer="{{ $order['customer'] }}"
                                        data-items="{{ $order['items'] }}"
                                        data-total="Rp{{ number_format($order['total'], 0, ',', '.') }}"
                                        data-schedule="{{ $order['schedule'] }}"
                                        data-status="{{ $order['status'] }}"
                                        data-card-msg="{{ $order['card_msg'] }}"
                                        data-img="{{ $order['img'] ? asset('images/' . $order['img']) : '' }}"
                                    >
                                        <td class="col-id">{{ $order['id'] }}</td>
                                        <td>{{ $order['customer'] }}</td>
                                        <td class="col-items">{{ $order['items'] }}</td>
                                        <td>Rp{{ number_format($order['total'], 0, ',', '.') }}</td>
                                        <td>{{ $order['date'] }}</td>
                                        <td class="col-status">
                                            <span class="order-status-pill {{ $order['status'] }}">
                                                {{ $order['status_label'] }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                    </table>
                </div>

                <div class="orders-empty-state" id="ordersEmptyState" style="display: none;">
                    <span class="material-symbols-outlined">receipt_long</span>
                    <p>Tidak ada pesanan yang cocok dengan pencarian atau filter ini.</p>
                </div>
            </section>

            {{-- Kolom Kanan: Detail Pesanan Aktif --}}
            <aside class="order-detail-card" id="orderDetailCard" data-active-index="0">
                @if ($firstOrder)
                    <h2 class="detail-order-id" id="detailOrderId">
                        Detail {{ $firstOrder['id'] }}
                    </h2>

                    <p class="detail-meta" id="detailOrderMeta">
                        {{ $firstOrder['customer'] }} · {{ $firstOrder['schedule'] }}
                    </p>

                    <div class="detail-image-box" id="detailImageBox">
                        @if ($firstOrder['img'])
                            <img
                                src="{{ asset('images/' . $firstOrder['img']) }}"
                                alt="{{ $firstOrder['items'] }}"
                                id="detailOrderImg"
                            >
                        @else
                            <div class="detail-img-placeholder" id="detailImgPlaceholder">
                                <span class="material-symbols-outlined">local_florist</span>
                            </div>
                        @endif
                    </div>

                    <div class="detail-item-info">
                        <p class="detail-items-text" id="detailItemsText">
                            {{ $firstOrder['items'] }}
                        </p>

                        <strong class="detail-total-text" id="detailTotalText">
                            Rp{{ number_format($firstOrder['total'], 0, ',', '.') }}
                        </strong>
                    </div>

                    <p class="detail-card-msg" id="detailCardMsg">
                        Pesan kartu: {{ $firstOrder['card_msg'] }}
                    </p>

                    <button type="button" class="btn-update-status" id="openStatusModalBtn">
                        Update status
                    </button>
                @else
                    <h2 class="detail-order-id" id="detailOrderId">Belum ada pesanan</h2>
                    <p class="detail-meta" id="detailOrderMeta">
                        Pesanan dari pelanggan akan muncul di sini.
                    </p>

                    <button type="button" class="btn-update-status" id="openStatusModalBtn" disabled>
                        Update status
                    </button>
                @endif
            </aside>
        </div>
    </main>

    {{-- Modal Update Status Pesanan --}}
    <div class="admin-modal-overlay" id="statusModalOverlay">
        <div class="admin-modal-box">
            <div class="admin-modal-header">
                <h2 id="statusModalTitle">Update Status Pesanan</h2>
                <button type="button" class="modal-close-btn" id="closeStatusModalBtn">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>

            <form id="updateStatusForm" class="admin-modal-form">
                <div class="form-group">
                    <label>Order ID</label>
                    <input type="text" id="modalOrderId" readonly>
                </div>

                <div class="form-group">
                    <label for="modalOrderStatus">Status Pesanan</label>
                        <select id="modalOrderStatus">
                            <option value="accepted">Pesanan dikonfirmasi</option>
                            <option value="arranging">Dirangkai</option>
                            <option value="ready">Siap diambil</option>
                            <option value="completed">Selesai</option>
                        </select>
                </div>

                <div class="admin-modal-actions">
                    <button type="button" class="btn-modal-cancel" id="cancelStatusModalBtn">Batal</button>
                    <button type="submit" class="btn-modal-save">Simpan Status</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>