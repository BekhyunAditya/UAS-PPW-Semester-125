function updateQtyState(control) {
    const card = control.closest('.produk-card');
    const nilaiEl = control.querySelector('.qty-nilai');
    const btnMinus = control.querySelector('.minus');
    const btnPlus = control.querySelector('.plus');

    //Jika stok habis
    if (card && card.classList.contains('stok-habis')) {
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

//status tombol saat halaman pertama kali dimuat
document.querySelectorAll('.qty-control').forEach(updateQtyState);

//Buat klik + dan - nya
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

//untuk faq
document.addEventListener('click', (e) => {
    const questionBtn = e.target.closest('.faq-question');
    if (!questionBtn) return;

    const currentItem = questionBtn.closest('.faq-item');
    currentItem.classList.toggle('open');
});

// Cek login & munculkan toast saat tombol + di kartu produk Beranda diklik
document.addEventListener('click', (e) => {
    const addBtn = e.target.closest('.btn-tambah');
    if (!addBtn || addBtn.disabled) return;

    const card = addBtn.closest('.produk-card');
    if (!card) return;

    if (typeof window.checkLoginBeforeOrder === 'function' && !window.checkLoginBeforeOrder()) {
        return;
    }

    const titleEl = card.querySelector('.nama-produk');
    const namaBuket = titleEl ? titleEl.textContent.trim() : 'Buket';

    const qtyEl = card.querySelector('.qty-nilai');
    const qty = qtyEl ? (parseInt(qtyEl.textContent, 10) || 1) : 1;
    const cartBadge = document.querySelector('.cart-badge');
    if (cartBadge) {
        cartBadge.textContent = (parseInt(cartBadge.textContent, 10) || 0) + qty;
    }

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