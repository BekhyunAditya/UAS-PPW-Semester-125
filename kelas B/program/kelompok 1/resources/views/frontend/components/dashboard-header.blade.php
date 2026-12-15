<div class="dash-atas">
    <button class="dash-tombol-ikon dash-tombol-mobile" id="tombolSidebarMobile" type="button" aria-label="Buka sidebar">☰</button>
    <div class="dash-judul-atas">
        <p class="dash-jejak">{{ $context }}</p>
        <h2 class="dash-judul-halaman">{{ $title }}</h2>
    </div>
    <div class="dash-aksi-atas">
        <a class="dash-tombol-kalender" href="#kalender" aria-label="Buka Kalender Ruangan">
            <svg width="16" height="16" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" fill="none" aria-hidden="true">
                <rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 2v6m10-6v6M3 11h18"/>
            </svg>
            <span>Kalender</span>
        </a>
        <span class="dash-avatar">{{ $avatar }}</span>
    </div>
</div>
