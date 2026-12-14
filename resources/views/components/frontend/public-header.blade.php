@props([
    'activePage' => null,
    'loginHref' => '/login',
])

<header class="header">
    <div class="header-brand">
        <img src="https://drive.google.com/thumbnail?id=1KoHipPfAswuqT0o_IFSUOmv4BID8knlg&sz=w1000" alt="Logo BEMP Ilmu Komputer">
        <div class="brand-text">
            <span>Badan Eksekutif Mahasiswa Program Studi</span>
            <h2>Ilmu Komputer</h2>
        </div>
    </div>
    <nav class="navbar">
        <ul>
            <li><a href="{{ route('frontend.home') }}" @class(['active' => $activePage === 'home'])>Beranda</a></li>
            <li><a href="{{ route('frontend.about') }}" @class(['active' => $activePage === 'about'])>Tentang BEMP</a></li>
            <li><a href="{{ route('frontend.programs') }}" @class(['active' => $activePage === 'programs'])>Program Kerja</a></li>
            <li><a href="{{ route('frontend.announcements') }}" @class(['active' => $activePage === 'announcements'])>Pengumuman</a></li>
            <li><a href="{{ route('frontend.feedback') }}" @class(['active' => $activePage === 'feedback'])>Kritik &amp; Saran</a></li>
            <li><a href="{{ route('frontend.fundraising') }}" @class(['active' => $activePage === 'danus'])>Danus</a></li>
            <li><a href="{{ route('frontend.calendar') }}" @class(['active' => $activePage === 'calendar'])>Kalender</a></li>
        </ul>
    </nav>
    <div class="header-buttons">
        <a href="{{ $loginHref }}" class="btn-login">Login</a>
        <a href="{{ route('frontend.recruitment') }}" @class(['btn-recruitment' => true, 'active' => $activePage === 'recruitment'])>Open Recruitment</a>
    </div>
</header>
