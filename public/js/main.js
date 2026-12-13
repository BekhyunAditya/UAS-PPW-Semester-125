/**
 * Kleanly - Interactive Script
 * Clean, readable vanilla JavaScript with minimal animations
 */

document.addEventListener('DOMContentLoaded', () => {
  // 1. Mobile Menu Toggle
  const menuToggle = document.getElementById('menuToggle');
  const navLinks = document.querySelector('.nav-links');

  if (menuToggle && navLinks) {
    menuToggle.addEventListener('click', () => {
      navLinks.classList.toggle('active');
    });

    navLinks.querySelectorAll('a').forEach(link => {
      link.addEventListener('click', () => {
        navLinks.classList.remove('active');
      });
    });
  }

  // 2. Active Nav Highlighting on Scroll
  const sections = document.querySelectorAll('section[id]');
  const navItems = document.querySelectorAll('.nav-links .nav-item');

  window.addEventListener('scroll', () => {
    let current = '';
    const scrollY = window.pageYOffset;

    sections.forEach(section => {
      const sectionHeight = section.offsetHeight;
      const sectionTop = section.offsetTop - 120;
      if (scrollY >= sectionTop && scrollY < sectionTop + sectionHeight) {
        current = section.getAttribute('id');
      }
    });

    navItems.forEach(item => {
      item.classList.remove('active');
      if (item.getAttribute('href') === `#${current}`) {
        item.classList.add('active');
      }
    });
  });

  // 3. Modal Dialog functionality
  const modal = document.getElementById('infoModal');
  const modalTitle = document.getElementById('modalTitle');
  const modalBody = document.getElementById('modalBody');
  const modalClose = document.getElementById('modalClose');
  const modalBackdrop = document.getElementById('modalBackdrop');
  const modalActionBtn = document.getElementById('modalActionBtn');

  function openModal(title, message) {
    if (!modal) return;
    modalTitle.textContent = title;
    modalBody.innerHTML = `<p>${message}</p>`;
    modal.classList.add('active');
    document.body.style.overflow = 'hidden';
  }

  function closeModal() {
    if (!modal) return;
    modal.classList.remove('active');
    document.body.style.overflow = '';
  }

  if (modalClose) modalClose.addEventListener('click', closeModal);
  if (modalBackdrop) modalBackdrop.addEventListener('click', closeModal);
  if (modalActionBtn) modalActionBtn.addEventListener('click', closeModal);

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && modal && modal.classList.contains('active')) {
      closeModal();
    }
  });

  // 4. (dihapus) Tombol Booking kini langsung menuju /booking/rumah lewat link biasa.

  // 5. Voucher Action Trigger
  const voucherBtn = document.querySelector('.voucher-action-card');
  if (voucherBtn) {
    voucherBtn.addEventListener('click', (e) => {
      e.preventDefault();
      openModal(
        'Voucher Kleanly Anda',
        '🎉 Anda memiliki voucher potongan <strong>20% untuk Deep Cleaning</strong> dan voucher <strong>Gratis Fogging Disinfektan</strong> yang aktif!'
      );
    });
  }

  // 6. Location Buttons Trigger
  const locationButtons = document.querySelectorAll('.btn-location');
  locationButtons.forEach(btn => {
    btn.addEventListener('click', () => {
      // Tombol dengan data-href berpindah halaman (Booking, Services); sisanya membuka modal info
      if (btn.dataset.href) {
        const meta = document.querySelector('meta[name="base-url"]');
        const base = (meta ? meta.getAttribute('content') : '').replace(/\/$/, '');
        window.location.href = base + btn.dataset.href;
        return;
      }
      const location = btn.dataset.location || 'Wilayah Kami';
      openModal(
        'Lokasi & Area Operasional',
        `Kleanly melayani seluruh area <strong>${location}</strong> dengan armada terdekat kami. Tim pembersih profesional kami dapat tiba dalam waktu 30-45 menit.`
      );
    });
  });

  // 7. Muat hingga 3 testimoni terbaru dari database ke bagian #testimoni di Home
  const homeTestimoniGrid = document.getElementById('homeTestimoniGrid');
  if (homeTestimoniGrid) {
    const metaBase = document.querySelector('meta[name="base-url"]');
    const baseUrl = (metaBase ? metaBase.getAttribute('content') : '').replace(/\/$/, '');

    const escHtml = (t) => {
      const d = document.createElement('div');
      d.textContent = t ?? '';
      return d.innerHTML;
    };

    const parseUlasan = (komentar) => {
      const lines = String(komentar || '').trim().split('\n');
      const header = lines[0] || 'Ulasan Pelanggan';
      const pesan = lines.slice(1).join(' ').trim() || header;
      const m = header.match(/^(.*?)\s*\(([^)]+)\)\s*$/);
      return {
        judul: m ? m[1] : header,
        kota: m ? m[2] : '',
        pesan
      };
    };

    fetch(`${baseUrl}/api/testimoni`, { credentials: 'same-origin' })
      .then(r => r.json().catch(() => ({})))
      .then(json => {
        const items = (json && json.success && json.data && Array.isArray(json.data.items))
          ? json.data.items.slice(0, 3)
          : [];

        if (!items.length) {
          homeTestimoniGrid.innerHTML = `
            <div class="col-lg-6 text-center">
              <div class="review-card h-100 d-flex flex-column align-items-center justify-content-center py-4">
                <p class="review-body mb-3">Belum ada ulasan pelanggan. Jadilah yang pertama membagikan pengalaman Anda!</p>
                <a href="${baseUrl}/testimoni" class="btn-nav-booking text-decoration-none">Tulis Testimoni</a>
              </div>
            </div>
          `;
          return;
        }

        homeTestimoniGrid.innerHTML = items.map(item => {
          const parsed = parseUlasan(item.komentar);
          const r = Math.max(1, Math.min(5, Number(item.rating) || 5));
          const stars = '★'.repeat(r) + '☆'.repeat(5 - r);
          const lokasi = parsed.kota || item.layanan_nama || 'Pelanggan Kleanly';
          return `
            <div class="col-lg-4 col-md-6">
              <div class="review-card h-100 d-flex flex-column">
                <div class="quote-icon mb-3 d-flex justify-content-between align-items-center">
                  <img src="${baseUrl}/assets/imgBxsQuoteAltLeft.svg" alt="Quote">
                  <span style="color:#f59e0b;font-size:15px;letter-spacing:1px;">${stars}</span>
                </div>
                <h4 class="review-headline mb-2">${escHtml(parsed.judul)}</h4>
                <p class="review-body flex-grow-1 mb-4">${escHtml(parsed.pesan)}</p>
                <div class="reviewer-meta d-flex align-items-center gap-3">
                  <img src="${baseUrl}/assets/imgUnsplashWNoLnJo7TS8.png" alt="${escHtml(item.nama_pelanggan || 'Pelanggan')}" class="reviewer-avatar rounded-circle">
                  <div class="reviewer-info">
                    <h5 class="reviewer-name mb-0">${escHtml(item.nama_pelanggan || 'Pelanggan')}</h5>
                    <span class="reviewer-location">${escHtml(lokasi)}</span>
                  </div>
                </div>
              </div>
            </div>
          `;
        }).join('');
      })
      .catch(() => {
        homeTestimoniGrid.innerHTML = `
          <div class="col-12 text-center text-muted py-3">Gagal memuat testimoni pelanggan.</div>
        `;
      });
  }

});
