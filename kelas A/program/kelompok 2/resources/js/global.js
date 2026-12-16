document.addEventListener('DOMContentLoaded', () => {
  const userDropdown = document.getElementById('userDropdown');
  const userDropdownBtn = document.getElementById('userDropdownBtn');

  if (userDropdown && userDropdownBtn) {
    userDropdownBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      const isOpen = userDropdown.classList.toggle('open');
    });

    document.addEventListener('click', (e) => {
      if (!userDropdown.contains(e.target)) {
        userDropdown.classList.remove('open');
      }
    });
  }
});

function updateActiveNavHash() {
    const berandaLink = document.querySelector('.nav-link[href$="/beranda"]');
    const caraPesanLink = document.querySelector('.nav-link[href*="#cara-pesan"]');

    if (!berandaLink || !caraPesanLink) return;

    if (window.location.hash === '#cara-pesan') {
        berandaLink.classList.remove('active');
        caraPesanLink.classList.add('active');
    } else if (window.location.pathname.endsWith('/beranda')) {
        caraPesanLink.classList.remove('active');
        berandaLink.classList.add('active');
    }
}

window.addEventListener('DOMContentLoaded', updateActiveNavHash);

window.addEventListener('hashchange', updateActiveNavHash);

document.addEventListener('click', (e) => {
    const link = e.target.closest('.nav-link');
    if (!link) return;

    if (link.getAttribute('href').endsWith('/beranda') && window.location.hash === '#cara-pesan') {
        history.replaceState(null, '', window.location.pathname);
        updateActiveNavHash();
    }
});

const berandaLink = document.querySelector('.nav-link[href$="/beranda"]');
const caraPesanLink = document.querySelector('.nav-link[href*="#cara-pesan"]');
const caraPesanSection = document.getElementById('cara-pesan');

function syncNavByScroll() {
    if (!berandaLink || !caraPesanLink || !caraPesanSection) return;

    const rect = caraPesanSection.getBoundingClientRect();
    const inCaraPesan = rect.top <= window.innerHeight * 0.45 && rect.bottom >= 120;

    if (inCaraPesan) {
        berandaLink.classList.remove('active');
        caraPesanLink.classList.add('active');
    } else {
        caraPesanLink.classList.remove('active');
        berandaLink.classList.add('active');
    }
}

window.addEventListener('scroll', syncNavByScroll, { passive: true });
window.addEventListener('DOMContentLoaded', syncNavByScroll);
window.addEventListener('hashchange', syncNavByScroll);
window.addEventListener('hashchange', syncNavByScroll);

// ===== FLOREA GLOBAL TOAST SYSTEM =====
document.addEventListener('DOMContentLoaded', () => {
    let container = document.querySelector('.florea-toast-container');
    if (!container) {
        container = document.createElement('div');
        container.className = 'florea-toast-container';
        document.body.appendChild(container);
    }

    window.showToast = function ({
        type = 'success',      // 'success' atau 'error'
        title = '',
        message = '',
        actionText = '',       // contoh: 'Lihat keranjang' atau 'Coba lagi'
        actionHref = '',       // isi URL jika berupa link (misal '/keranjang')
        onAction = null,       // isi fungsi jika berupa tombol aksi (misal coba lagi)
        duration = 4500        // otomatis hilang dalam 4.5 detik (0 = tidak hilang otomatis)
    }) {
        const toast = document.createElement('div');
        toast.className = 'florea-toast';

        const iconSvg = type === 'success'
            ? `<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>`
            : `<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="7" x2="12" y2="13"></line><circle cx="12" cy="17" r="1" fill="#FFFFFF"></circle></svg>`;

        let actionHtml = '';
        if (actionText) {
            if (actionHref) {
                actionHtml = `<a href="${actionHref}" class="toast-action">${actionText}</a>`;
            } else {
                actionHtml = `<button type="button" class="toast-action">${actionText}</button>`;
            }
        }

        toast.innerHTML = `
            <div class="toast-icon ${type}">${iconSvg}</div>
            <div class="toast-body">
                <h4 class="toast-title">${title}</h4>
                <p class="toast-message">${message}</p>
                ${actionHtml}
            </div>
            <button type="button" class="toast-close">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        `;

        const closeToast = () => {
            if (toast.classList.contains('hiding')) return;
            toast.classList.add('hiding');
            setTimeout(() => toast.remove(), 250);
        };

        toast.querySelector('.toast-close').addEventListener('click', closeToast);

        if (actionText && !actionHref && typeof onAction === 'function') {
            toast.querySelector('.toast-action').addEventListener('click', () => {
                closeToast();
                onAction();
            });
        }

        container.appendChild(toast);

        if (duration > 0) {
            setTimeout(closeToast, duration);
        }
    };

    // Otomatis muncul saat koneksi internet terputus
    window.addEventListener('offline', () => {
        showToast({
            type: 'error',
            title: 'Tidak ada koneksi',
            message: 'Periksa internetmu lalu coba lagi.',
            duration: 0
        });
    });
});

// ===== FLOREA GLOBAL CONFIRMATION MODAL =====
window.showConfirmModal = function ({
    iconType = 'danger',
    iconName = 'logout',
    title = '',
    message = '',
    primaryText = 'Ya',
    primaryVariant = 'danger',
    primaryHref = '',
    onPrimary = null,
    secondaryText = 'Batal',
    secondaryHref = '',
    onSecondary = null,
    tertiaryText = ''
}) {
    const existing = document.querySelector('.florea-confirm-overlay');
    if (existing) existing.remove();

    const overlay = document.createElement('div');
    overlay.className = 'florea-confirm-overlay';

    const primaryBtnClass = primaryVariant === 'primary'
        ? 'confirm-btn confirm-btn-primary'
        : 'confirm-btn confirm-btn-danger';

    const primaryHtml = primaryHref
        ? `<a href="${primaryHref}" class="${primaryBtnClass}" id="confirmPrimaryBtn">${primaryText}</a>`
        : `<button type="button" class="${primaryBtnClass}" id="confirmPrimaryBtn">${primaryText}</button>`;

    const secondaryHtml = secondaryText
        ? (secondaryHref
            ? `<a href="${secondaryHref}" class="confirm-btn confirm-btn-outline" id="confirmSecondaryBtn">${secondaryText}</a>`
            : `<button type="button" class="confirm-btn confirm-btn-outline" id="confirmSecondaryBtn">${secondaryText}</button>`)
        : '';

    const tertiaryHtml = tertiaryText
        ? `<button type="button" class="confirm-btn-text" id="confirmTertiaryBtn">${tertiaryText}</button>`
        : '';

    overlay.innerHTML = `
        <div class="florea-confirm-box">
            <button type="button" class="confirm-close-btn" id="confirmCloseBtn">
                <span class="material-symbols-outlined">close</span>
            </button>

            <div class="confirm-icon-circle ${iconType}">
                <span class="material-symbols-outlined">${iconName}</span>
            </div>

            <h3 class="confirm-title">${title}</h3>
            <p class="confirm-desc">${message}</p>

            <hr class="confirm-divider">

            <div class="confirm-actions">
                ${primaryHtml}
                ${secondaryHtml}
                ${tertiaryHtml}
            </div>
        </div>
    `;

    const closeModal = () => overlay.remove();

    overlay.querySelector('#confirmCloseBtn').addEventListener('click', closeModal);
    overlay.addEventListener('click', (e) => {
        if (e.target === overlay) closeModal();
    });

    const primaryBtn = overlay.querySelector('#confirmPrimaryBtn');
    if (primaryBtn && !primaryHref) {
        primaryBtn.addEventListener('click', () => {
            closeModal();
            if (typeof onPrimary === 'function') onPrimary();
        });
    }

    const secondaryBtn = overlay.querySelector('#confirmSecondaryBtn');
    if (secondaryBtn && !secondaryHref) {
        secondaryBtn.addEventListener('click', () => {
            closeModal();
            if (typeof onSecondary === 'function') onSecondary();
        });
    }

    const tertiaryBtn = overlay.querySelector('#confirmTertiaryBtn');
    if (tertiaryBtn) {
        tertiaryBtn.addEventListener('click', closeModal);
    }

    document.body.appendChild(overlay);
};

// 1. Pengecekan Login Sebelum Membeli (untuk Katalog & Custom Buket)
window.checkLoginBeforeOrder = function () {
    const isLoggedIn = Boolean(document.getElementById('userDropdown'));
    if (isLoggedIn) return true;

    window.showConfirmModal({
        iconType: 'lavender',
        iconName: 'lock',
        title: 'Masuk untuk melanjutkan',
        message: 'Kamu perlu masuk atau daftar sebelum membeli buket.',
        primaryText: 'Masuk',
        primaryVariant: 'primary',
        primaryHref: '/login',
        secondaryText: 'Daftar',
        secondaryHref: '/signup',
        tertiaryText: 'Nanti Saja'
    });

    return false;
};

// 2. Konfirmasi Logout dari Dropdown Navbar
document.addEventListener('click', (e) => {
    const logoutBtn = e.target.closest('.dropdown-item.logout');
    if (!logoutBtn) return;

    e.preventDefault();

    // Tutup dropdown profil di navbar jika sedang terbuka
    const dropdownMenu = document.getElementById('userDropdownMenu');
    if (dropdownMenu) dropdownMenu.classList.remove('show', 'active');

    window.showConfirmModal({
        iconType: 'danger',
        iconName: 'logout',
        title: 'Keluar dari Akun?',
        message: 'Kamu perlu masuk lagi untuk memesan dan melihat progres pesanan.',
        primaryText: 'Keluar',
        primaryVariant: 'danger',
        secondaryText: 'Batal',
        onPrimary: () => {
            const logoutForm = document.getElementById('logout-form');
            if (logoutForm) {
                logoutForm.submit();
            } else {
                window.location.href = '/beranda';
            }
        }
    });
});

// ===== MOBILE NAVBAR HAMBURGER TOGGLE =====
document.addEventListener('DOMContentLoaded', () => {
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const navDrawer = document.getElementById('navDrawer');

    if (!mobileMenuBtn || !navDrawer) return;

    const btnIcon = mobileMenuBtn.querySelector('.material-symbols-outlined');

    function closeMobileMenu() {
        navDrawer.classList.remove('open');
        if (btnIcon) btnIcon.textContent = 'menu';
    }

    mobileMenuBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        const isOpen = navDrawer.classList.toggle('open');
        if (btnIcon) {
            btnIcon.textContent = isOpen ? 'close' : 'menu';
        }
    });

    // Tutup drawer saat klik link navigasi di dalam menu mobile
    navDrawer.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', closeMobileMenu);
    });

    // Tutup drawer saat klik di luar navbar
    document.addEventListener('click', (e) => {
        if (navDrawer.classList.contains('open') && !e.target.closest('.navbar')) {
            closeMobileMenu();
        }
    });

    // Pastikan drawer tertutup kembali jika layar diperbesar ke desktop
    window.addEventListener('resize', () => {
        if (window.innerWidth > 900) {
            closeMobileMenu();
        }
    });
});
