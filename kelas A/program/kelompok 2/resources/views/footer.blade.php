<footer class="footer">
    <div class="footer-container">
        <div class="footer-col brand-col">
            <a href="{{ url('/beranda') }}" class="footer-brand">
                <svg class="brand-icon" width="28" height="28" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="16" cy="7.5" r="5" fill="#F472B6"/>
                    <circle cx="24" cy="13.5" r="5" fill="#F472B6"/>
                    <circle cx="21" cy="23" r="5" fill="#F472B6"/>
                    <circle cx="11" cy="23" r="5" fill="#F472B6"/>
                    <circle cx="8" cy="13.5" r="5" fill="#F472B6"/>
                    <circle cx="16" cy="16" r="4" fill="#C7D2FE"/>
                </svg>
                <span>Florea</span>
            </a>

            <p class="footer-tagline">
                Pesan buket siap kirim atau rancang sendiri buketmu.
            </p>

            <div class="social-links">
                <a href="https://www.instagram.com/" class="social-pill" aria-label="Instagram">
                    <!-- Icon Instagram -->
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="20" x="2" y="2" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" x2="17.51" y1="6.5" y2="6.5"/></svg>
                    <span>Instagram</span>
                </a>
                <a href="https://web.whatsapp.com/" class="social-pill" aria-label="WhatsApp">
                    <!-- Icon WhatsApp -->
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                    <span>WhatsApp</span>
                </a>
                <a href="https://www.tiktok.com/explore?lang=id-ID" class="social-pill" aria-label="Tiktok">
                    <!-- Icon TikTok -->
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 12a4 4 0 1 0 4 4V4a5 5 0 0 0 5 5"/></svg>
                    <span>Tiktok</span>
                </a>
            </div>
        </div>

        <!-- Kolom 2: Menu -->
        <div class="footer-col">
            <h3 class="footer-heading">Menu</h3>
            <ul class="footer-links">
                <li><a href="{{ url('/beranda') }}">Beranda</a></li>
                <li><a href="{{ url('/catalogue') }}">Katalog</a></li>
                <li><a href="{{ url('/custom-buket') }}">Custom buket</a></li>
                <li><a href="{{ url('/beranda#cara-pesan') }}">Cara pesan</a></li>
            </ul>
        </div>

        <!-- Kolom 3: Bantuan -->
        <div class="footer-col">
            <h3 class="footer-heading">Bantuan</h3>
            <ul class="footer-links">
                <li><a href="{{ url('/beranda#faq') }}">FAQ</a></li>
                <li><a href="{{ url('/cara-pembayaran')}}">Cara pembayaran</a></li>
                <li><a href="{{ url('/bantuan-pengiriman')}}">Pengiriman dan ambil di toko</a></li>
                <li><a href="{{ url('/syarat-dan-ketentuan')}}">Syarat dan ketentuan</a></li>
            </ul>
        </div>

        <!-- Kolom 4: Kontak -->
        <div class="footer-col">
            <h3 class="footer-heading">Kontak</h3>
            <ul class="footer-contact">
                <li>
                    <span class="material-symbols-outlined contact-icon">location_on</span>
                    <span>Jl. Melati No.1, Jakarta</span>
                </li>
                <li>
                    <span class="material-symbols-outlined contact-icon">call</span>
                    <span>081200000001</span>
                </li>
                <li>
                    <span class="material-symbols-outlined contact-icon">schedule</span>
                    <span>08:00 - 17:00</span>
                </li>
                <li>
                    <span class="material-symbols-outlined contact-icon">mail</span>
                    <span>florea@tokobunga.com</span>
                </li>
            </ul>
        </div>
    </div>

    <!-- Bagian Copyright -->
    <div class="footer-bottom">
        <p>&copy; 2026 Florea. Seluruh hak cipta dilindungi.</p>
    </div>
</footer>