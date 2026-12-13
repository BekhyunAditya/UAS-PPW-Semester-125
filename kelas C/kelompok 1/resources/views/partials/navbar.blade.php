<header class="navbar">
    <a href="{{ route('home') }}" class="logo"><img src="{{ asset('images/logo.jpeg') }}" alt="MainYuk!"></a>
    <nav class="menu" aria-label="Menu utama">
        <a href="{{ route('home') }}" class="{{ ($activeMenu ?? '') === 'beranda' ? 'active' : '' }}" @if(($activeMenu
            ?? '' )==='beranda' ) aria-current="page" @endif>Beranda</a>
        <a href="{{ route('pilih-lapangan') }}" class="{{ ($activeMenu ?? '') === 'lapangan' ? 'active' : '' }}"
            @if(($activeMenu ?? '' )==='lapangan' ) aria-current="page" @endif>Lapangan</a>
        <a href="{{ route('pesanan') }}" class="{{ ($activeMenu ?? '') === 'pesanan' ? 'active' : '' }}"
            @if(($activeMenu ?? '' )==='pesanan' ) aria-current="page" @endif>Pesanan</a>
    </nav>
    <div class="auth">
        @if(session('user'))
        <span class="login-link">{{ session('user.nama_user') }}</span>
        <form action="{{ route('logout') }}" method="POST" style="display:inline">
            @csrf
            <button type="submit" class="register" style="border:0;cursor:pointer;">Keluar</button>
        </form>
        @else
        <a href="{{ route('login') }}" class="login-link">Masuk</a>
        <a href="{{ route('register') }}" class="register">Daftar</a>
        @endif
    </div>
</header>