const cards = Array.from(document.querySelectorAll('.bouquet-card'));
const paginationBar = document.getElementById('pagination-bar');
const countText = document.getElementById('katalog-count');
const searchInput = document.getElementById('search-bouquet');
const sortDropdown = document.getElementById('sort-dropdown');
const sortTrigger = document.getElementById('sort-trigger');
const sortLabel = document.getElementById('sort-label');
const sortOptionBtns = document.querySelectorAll('.sort-option');
let sortValue = 'newest';
const categoryTabs = document.querySelectorAll('.category-tab');
const listContainer = document.getElementById('bouquet-list');

// Elemen Empty State
const emptyState = document.getElementById('empty-state');
const emptyDesc = document.getElementById('empty-desc');
const btnClearSearch = document.getElementById('btn-clear-search');
const btnResetAll = document.getElementById('btn-reset-all');

const itemsPerPage = 8;
let currentPage = 1;
let activeCategory = 'semua';

function renderKatalog() {
    const keyword = searchInput.value.trim().toLowerCase();

    // Filter berdasarkan kategori & pencarian
    let filtered = cards.filter((card) => {
        const matchCat = activeCategory === 'semua' || card.dataset.category === activeCategory;
        const matchText = card.dataset.name.includes(keyword) || card.dataset.desc.includes(keyword);
        return matchCat && matchText;
    });

    // Urutkan harga terendah/tertinggi
    if (sortValue === 'price-asc') {
        filtered.sort((a, b) => Number(a.dataset.price) - Number(b.dataset.price));
    } else if (sortValue === 'price-desc') {
        filtered.sort((a, b) => Number(b.dataset.price) - Number(a.dataset.price));
    }

    filtered.forEach((card) => listContainer.appendChild(card));

    const totalItems = filtered.length;

    // Jika hasil kosong, tampilkan Empty State dan sembunyikan grid + pagination
    if (totalItems === 0) {
        listContainer.style.display = 'none';
        paginationBar.style.display = 'none';
        if (emptyState) emptyState.style.display = 'flex';
        countText.textContent = 'Menampilkan 0 dari 0 buket';

        const rawKeyword = searchInput.value.trim();
        if (emptyDesc && btnClearSearch) {
            if (rawKeyword !== '') {
                emptyDesc.innerHTML = `Tidak ada hasil untuk "<strong>${rawKeyword}</strong>". Coba kata kunci lain atau hapus filter yang aktif.`;
                btnClearSearch.style.display = 'inline-flex';
            } else {
                emptyDesc.textContent = 'Belum ada buket yang sesuai dengan kategori ini. Coba pilih kategori lain.';
                btnClearSearch.style.display = 'none';
            }
        }
        return;
    }

    // Jika ada hasil, tampilkan kembali grid & pagination, sembunyikan Empty State
    listContainer.style.display = 'flex';
    paginationBar.style.display = 'flex';
    if (emptyState) emptyState.style.display = 'none';

    // Hitung halaman pagination
    const totalPages = Math.max(1, Math.ceil(totalItems / itemsPerPage));
    if (currentPage > totalPages) currentPage = 1;

    const start = (currentPage - 1) * itemsPerPage;
    const end = start + itemsPerPage;

    // Menampilkan kartu aktif
    cards.forEach((card) => (card.style.display = 'none'));
    const visibleCards = filtered.slice(start, end);
    visibleCards.forEach((card) => (card.style.display = 'flex'));

    // Buat teks munculkan x dari y bunga
    countText.textContent = `Menampilkan ${visibleCards.length} dari ${totalItems} buket`;

    paginationBar.innerHTML = '';

    const prevBtn = document.createElement('button');
    prevBtn.className = 'page-btn';
    prevBtn.innerHTML = '&lsaquo;';
    prevBtn.disabled = currentPage === 1;
    prevBtn.addEventListener('click', () => {
        currentPage--;
        renderKatalog();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });
    paginationBar.appendChild(prevBtn);

    for (let i = 1; i <= totalPages; i++) {
        const pageBtn = document.createElement('button');
        pageBtn.className = `page-btn ${i === currentPage ? 'active' : ''}`;
        pageBtn.textContent = i;
        pageBtn.addEventListener('click', () => {
            currentPage = i;
            renderKatalog();
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
        paginationBar.appendChild(pageBtn);
    }

    const nextBtn = document.createElement('button');
    nextBtn.className = 'page-btn';
    nextBtn.innerHTML = '&rsaquo;';
    nextBtn.disabled = currentPage === totalPages;
    nextBtn.addEventListener('click', () => {
        currentPage++;
        renderKatalog();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });
    paginationBar.appendChild(nextBtn);
}

// Buat tab kategori
categoryTabs.forEach((tab) => {
    tab.addEventListener('click', () => {
        categoryTabs.forEach((t) => t.classList.remove('active'));
        tab.classList.add('active');
        activeCategory = tab.dataset.category;
        currentPage = 1;
        renderKatalog();
    });
});

// Buat nyari & urutkan
searchInput.addEventListener('input', () => {
    currentPage = 1;
    renderKatalog();
});

// Dropdown urutkan custom (Select bawaan browser tidak bisa di-style)
function setSortValue(value) {
    sortValue = value;

    sortOptionBtns.forEach((btn) => {
        const isActive = btn.dataset.value === value;
        btn.classList.toggle('active', isActive);
        btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
        if (isActive) sortLabel.textContent = btn.textContent.trim();
    });
}

function closeSortMenu() {
    sortDropdown.classList.remove('open');
    sortTrigger.setAttribute('aria-expanded', 'false');
}

if (sortDropdown && sortTrigger) {
    sortTrigger.addEventListener('click', () => {
        const isOpen = sortDropdown.classList.toggle('open');
        sortTrigger.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });

    sortOptionBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            setSortValue(btn.dataset.value);
            closeSortMenu();
            currentPage = 1;
            renderKatalog();
            sortTrigger.focus();
        });
    });

    // Tutup dropdown saat klik di luar
    document.addEventListener('click', (e) => {
        if (!sortDropdown.contains(e.target)) closeSortMenu();
    });

    // Tutup dropdown dengan tombol Escape
    sortDropdown.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeSortMenu();
            sortTrigger.focus();
        }
    });
}

// Tombol "Hapus Pencarian" di Empty State
if (btnClearSearch) {
    btnClearSearch.addEventListener('click', () => {
        searchInput.value = '';
        currentPage = 1;
        renderKatalog();
        searchInput.focus();
    });
}

// Tombol "Lihat semua buket" di Empty State
if (btnResetAll) {
    btnResetAll.addEventListener('click', () => {
        searchInput.value = '';
        activeCategory = 'semua';
        setSortValue('newest');
        categoryTabs.forEach((t) => {
            t.classList.toggle('active', t.dataset.category === 'semua');
        });
        currentPage = 1;
        renderKatalog();
    });
}

// Buat tombol + -
function updateQtyState(control) {
    const card = control.closest('.bouquet-card, .produk-card');
    const nilaiEl = control.querySelector('.qty-nilai');
    const btnMinus = control.querySelector('.minus');
    const btnPlus = control.querySelector('.plus');

    // Jika stok habis
    if (card && (card.classList.contains('is-out') || card.classList.contains('stok-habis'))) {
        nilaiEl.textContent = 0;
        btnMinus.disabled = true;
        btnPlus.disabled = true;
        return;
    }

    const min = parseInt(control.dataset.min) || 1;
    const max = parseInt(control.dataset.max) || 10;
    const jumlah = parseInt(nilaiEl.textContent) || min;

    btnMinus.disabled = jumlah <= min;
    btnPlus.disabled = jumlah >= max;
}

// Status tombol saat halaman pertama kali dimuat
document.querySelectorAll('.qty-control').forEach(updateQtyState);

// Buat klik + dan - nya
document.addEventListener('click', (e) => {
    const btnPlus = e.target.closest('.plus');
    const btnMinus = e.target.closest('.minus');

    if (!btnPlus && !btnMinus) return;

    const control = e.target.closest('.qty-control');
    const min = parseInt(control.dataset.min) || 1;
    const max = parseInt(control.dataset.max) || 10;
    const nilaiEl = control.querySelector('.qty-nilai');
    let jumlah = parseInt(nilaiEl.textContent) || min;

    if (btnPlus && jumlah < max) {
        nilaiEl.textContent = jumlah + 1;
    } else if (btnMinus && jumlah > min) {
        nilaiEl.textContent = jumlah - 1;
    }

    updateQtyState(control);
});

renderKatalog();

// Cek login & munculkan toast saat tombol tambah ke keranjang (.btn-add-cart) diklik
document.addEventListener('click', (e) => {
    const addBtn = e.target.closest('.btn-add-cart');
    if (!addBtn || addBtn.disabled) return;

    const card = addBtn.closest('.bouquet-card');
    if (!card) return;

    // Jika belum login (@else -> navbarbefore), munculkan modal "Masuk untuk melanjutkan"
    if (typeof window.checkLoginBeforeOrder === 'function' && !window.checkLoginBeforeOrder()) {
        return;
    }

    // Ambil nama buket dari .card-title
    const titleEl = card.querySelector('.card-title');
    const namaBuket = titleEl ? titleEl.textContent.trim() : 'Buket';

    // Ambil jumlah dari .qty-nilai & update badge keranjang di navbar
    const qtyEl = card.querySelector('.qty-nilai');
    const qty = qtyEl ? (parseInt(qtyEl.textContent, 10) || 1) : 1;
    const cartBadge = document.querySelector('.cart-badge');
    if (cartBadge) {
        cartBadge.textContent = (parseInt(cartBadge.textContent, 10) || 0) + qty;
    }

    // Munculkan toast "Masuk ke Keranjang"
    if (typeof window.showToast === 'function') {
        window.showToast({
            type: 'success',
            title: 'Masuk ke Keranjang',
            message: `${namaBuket} berhasil ditambahkan.`,
            actionText: 'Lihat keranjang',
            actionHref: '/keranjang'
        });
    }
});