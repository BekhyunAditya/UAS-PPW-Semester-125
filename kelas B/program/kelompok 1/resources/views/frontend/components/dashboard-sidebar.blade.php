<div class="dash-tirai" id="tirai"></div>
<aside class="dash-sidebar">
    <div class="dash-sidebar-atas">
        <a href="#beranda" class="dash-merek"><span class="dash-logo-huruf" aria-hidden="true">M</span> MATRA</a>
        <button class="dash-tombol-ikon" id="tombolSidebar" type="button" aria-label="Ciutkan sidebar" aria-expanded="true">{{ $toggleIcon }}</button>
    </div>
    <div class="dash-sidebar-tengah">
        <div class="dash-portal">
            <p class="dash-portal-label">{{ $portalLabel }}</p>
            <p class="dash-portal-nama">Memeriksa sesi...</p>
            <p class="dash-portal-ket">Akses sesuai kewenangan</p>
        </div>
        @foreach ($menuGroups as $index => $menu)
            <button class="dash-menu-induk" type="button" aria-controls="submenu{{ $index }}" aria-expanded="false" aria-label="{{ $menu['label'] }}" title="{{ $menu['label'] }}">
                <span class="dash-menu-ikon" aria-hidden="true">{{ $menu['icon'] }}</span>
                <span class="dash-menu-teks">{{ $menu['label'] }}</span>
                <span class="dash-chevron" aria-hidden="true">{{ $menu['chevron'] }}</span>
            </button>
            <div class="dash-submenu" id="submenu{{ $index }}" hidden>
                @foreach ($menu['links'] as $link)
                    <a href="{{ $link['href'] }}">{{ $link['label'] }}</a>
                @endforeach
            </div>
        @endforeach
    </div>
    <div class="dash-sidebar-bawah">
        <button class="dash-menu-item" type="button" onclick="keluarDashboard()" aria-label="Keluar / Login ulang" title="Keluar / Login ulang"><span class="dash-menu-ikon" aria-hidden="true">{{ $logoutIcon }}</span><span class="dash-menu-teks">Keluar / Login ulang</span></button>
    </div>
</aside>
