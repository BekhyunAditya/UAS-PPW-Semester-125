<header>
    <nav class="navbar">
        <div class="navbar-left">
            <button type="button" class="hamburger-btn" id="mobileMenuBtn">
                <span class="material-symbols-outlined">menu</span>
            </button>

            <a href="{{ url('/beranda') }}" class="navbar-brand">
                <img src="{{ asset('images/Florea-logo.png') }}" alt="Florea">
                <span>Florea</span>
            </a>
        </div>

        <!-- Drawer Menu (Desktop: sejajar di tengah & kanan | Mobile: dropdown ke bawah) -->
        <div class="nav-drawer" id="navDrawer">
            <ul class="menu-navbar">
                <li>
                    <a href="{{ url('/beranda') }}" class="nav-link {{ request()->is('beranda*') ? 'active' : '' }}">Beranda</a>
                </li>
                <li>
                    <a href="{{ url('/catalogue') }}" class="nav-link {{ request()->is('catalogue*') ? 'active' : '' }}">Katalog</a>
                </li>
                <li>
                    <a href="{{ url('/custom-buket') }}" class="nav-link {{ request()->is('custom-buket*') ? 'active' : '' }}">Kustom Buket</a>
                </li>
                <li>
                    <a href="{{ url('/beranda#cara-pesan') }}" class="nav-link">Cara Pesan</a>
                </li>
            </ul>

            <div class="auth-nav-actions">
                <a href="{{ url('/login') }}" class="login-btn">Masuk</a>
                <a href="{{ url('/signup') }}" class="daftar-btn">Daftar</a>
            </div>
        </div>

        <!-- Tombol Keranjang (Selalu tampil di kanan atas pada Desktop & Mobile) -->
        <div class="tombol-navbar">
            <a href="{{ url('/keranjang') }}" class="cart-btn {{ request()->is('keranjang*') ? 'active' : '' }}">
                <span class="material-symbols-outlined cart-icon">shopping_cart</span>
            </a>
        </div>
    </nav>
</header>