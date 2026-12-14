<aside class="florist-sidebar">
    <div class="sidebar-store-header">
        <div class="store-avatar">
            <img src="{{ asset('images/Florea-logo.png') }}" alt="Profil Admin">
        </div>
        <div class="store-info">
            <h2 class="store-name">Florea</h2>
            <p class="store-perf">Performa: <strong>100/100</strong></p>
        </div>
    </div>

    <nav class="sidebar-nav">
        <a href="{{ route('admin-dashboard') }}" class="sidebar-link {{ request()->routeIs('admin-dashboard') ? 'active' : '' }}">
            <span class="material-symbols-outlined sidebar-icon">home</span>
            <span>Beranda</span>
        </a>

        <a href="{{ route('admin-catalog') }}" class="sidebar-link {{ request()->routeIs('admin-catalog') ? 'active' : '' }}">
            <span class="material-symbols-outlined sidebar-icon">shopping_basket</span>
            <span>Katalog</span>
        </a>

        <a href="{{ route('admin-inventory') }}" class="sidebar-link {{ request()->routeIs('admin-inventory') ? 'active' : '' }}">
            <span class="material-symbols-outlined sidebar-icon">inventory_2</span>
            <span>Stok</span>
        </a>

        <a href="{{ route('admin-pricing') }}" class="sidebar-link {{ request()->routeIs('admin-pricing') ? 'active' : '' }}">
            <span class="material-symbols-outlined sidebar-icon">sell</span>
            <span>Harga</span>
        </a>

        <a href="{{ route('admin-orders') }}" class="sidebar-link {{ request()->routeIs('admin-orders') ? 'active' : '' }}">
            <span class="material-symbols-outlined sidebar-icon">receipt_long</span>
            <span>Pesanan</span>
        </a>

        <a href="{{ route('admin-statistics') }}" class="sidebar-link {{ request()->routeIs('admin-statistics') ? 'active' : '' }}">
            <span class="material-symbols-outlined sidebar-icon">bar_chart</span>
            <span>Statistik</span>
        </a>
    </nav>
</aside>

<form id="logout-form" action="{{ route('logout') }}" method="POST" style="display:none;">
    @csrf
</form>