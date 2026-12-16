@php
    $u = Auth::user();
    $cartCount = $u ? \App\Models\Cart::where('id_user', $u->id_user)->count() : 0;
@endphp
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

        <div class="nav-drawer" id="navDrawer">
            <div class="mobile-user-header">
                <span class="user-avatar"
                    @if ($u && $u->photo)
                        style="background-image:url('{{ asset('images/' . $u->photo) }}');background-size:cover;background-position:center;"
                    @endif>
                    @if (!$u || !$u->photo)
                        {{ strtoupper(substr($u->name ?? 'N', 0, 1)) }}
                    @endif
                </span>
                <div class="mobile-user-info">
                    <span class="mobile-user-name">{{ $u->name ?? 'Nama' }}</span>
                    <span class="mobile-user-email">{{ $u->email ?? 'email@email.com' }}</span>
                </div>
            </div>

            <ul class="menu-navbar">
                <li><a href="{{ url('/beranda') }}" class="nav-link {{ request()->is('beranda*') ? 'active' : '' }}">Beranda</a></li>
                <li><a href="{{ url('/catalogue') }}" class="nav-link {{ request()->is('catalogue*') ? 'active' : '' }}">Katalog</a></li>
                <li><a href="{{ url('/custom-buket') }}" class="nav-link {{ request()->is('custom-buket*') ? 'active' : '' }}">Kustom Buket</a></li>
                <li><a href="{{ url('/beranda#cara-pesan') }}" class="nav-link">Cara Pesan</a></li>
                <li class="mobile-only-item"><a href="{{ url('/profile') }}" class="nav-link {{ request()->is('profile') ? 'active' : '' }}">Profil</a></li>
                <li><a href="{{ url('/profile?tab=riwayat') }}" class="nav-link">Pesananku</a></li>
                <li class="mobile-only-item">
                    <a href="{{ route('logout') }}" class="nav-link mobile-logout-link"
                       onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                        Keluar
                    </a>
                </li>
            </ul>
        </div>

        <div class="tombol-navbar">
            <a href="{{ url('/keranjang') }}" class="cart-btn {{ request()->is('keranjang*') ? 'active' : '' }}">
                <span class="material-symbols-outlined cart-icon">shopping_cart</span>
                <span class="cart-badge" @if ($cartCount < 1) style="display:none;" @endif>{{ $cartCount }}</span>
            </a>

            <div class="user-dropdown" id="userDropdown">
                <button type="button" class="dropdown-btn" id="userDropdownBtn">
                    <span class="user-avatar"
                        @if ($u && $u->photo)
                            style="background-image:url('{{ asset('images/' . $u->photo) }}');background-size:cover;background-position:center;"
                        @endif>
                        @if (!$u || !$u->photo)
                            {{ strtoupper(substr($u->name ?? 'N', 0, 1)) }}
                        @endif
                    </span>
                    <span class="user-name">{{ $u->name ?? 'Nama' }}</span>
                    <span class="material-symbols-outlined arrow-down">keyboard_arrow_down</span>
                </button>

                <div class="dropdown-menu" id="userDropdownMenu">
                    <a href="{{ url('/profile') }}" class="dropdown-item">
                        <span class="material-symbols-outlined dropdown-icon">person</span>
                        <span>Profil</span>
                    </a>
                    <a href="{{ route('logout') }}" class="dropdown-item logout">
                        <span class="material-symbols-outlined dropdown-icon">logout</span>
                        <span>Keluar</span>
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display:none;">
        @csrf
    </form>
</header>