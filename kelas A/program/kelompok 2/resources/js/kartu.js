// Halaman Tulis Kartu Ucapan
// Pratinjau berubah langsung saat template dipilih dan saat mengetik.
// Kartu yang disimpan masuk ke localStorage (kunci yang sama dengan keranjang.js),
// lalu pengguna dikembalikan ke halaman keranjang.
// Nanti bagian simpan ini tinggal diganti pengiriman ke backend.

const STORAGE_KEY = 'floreaKeranjang';

function loadState() {
    try {
        return JSON.parse(localStorage.getItem(STORAGE_KEY)) || {};
    } catch (error) {
        return {};
    }
}

function saveState(state) {
    try {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(state));
    } catch (error) {
        // localStorage tidak tersedia, abaikan saja
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const previewCard = document.querySelector('.card-preview');
    if (!previewCard) return;

    const templateButtons = document.querySelectorAll('.template-option');
    const toInput = document.getElementById('card-to');
    const messageInput = document.getElementById('card-message');
    const fromInput = document.getElementById('card-from');
    const charCount = document.querySelector('.char-count');
    const messageError = document.querySelector('.message-error');
    const saveError = document.querySelector('.save-error');
    const saveButton = document.querySelector('.save-card-button');
    const cancelLink = document.querySelector('.cancel-card-link');

    const previewTo = document.querySelector('.card-preview-to');
    const previewMessage = document.querySelector('.card-preview-message');
    const previewFrom = document.querySelector('.card-preview-from');

    // Dari tombol Tambah/Ubah di keranjang: ?produk=meadow-fresh&kartu=abc123
    const params = new URLSearchParams(window.location.search);
    const productId = params.get('produk');
    const cardId = params.get('kartu');

    const state = loadState();
    const entry = productId ? state[productId] : null;
    const editingCard = entry && cardId ? entry.cards.find((card) => card.id === cardId) : null;

    // ---------- Template ----------
    function getSelectedTemplate() {
        return document.querySelector('.template-option.selected');
    }

    function selectTemplate(button) {
        templateButtons.forEach((option) => option.classList.toggle('selected', option === button));
        previewCard.style.backgroundColor = button.dataset.bg;
        previewCard.style.color = button.dataset.text;
    }

    templateButtons.forEach((button) => {
        button.addEventListener('click', () => selectTemplate(button));
    });

    // ---------- Pratinjau ----------
    // Kalau kolom masih kosong, pratinjau menampilkan contoh dari placeholder (lebih pudar)
    function showInPreview(element, value, placeholder) {
        const isEmpty = value.trim() === '';
        element.textContent = isEmpty ? placeholder : value;
        element.classList.toggle('is-placeholder', isEmpty);
    }

    function updatePreview() {
        showInPreview(previewTo, toInput.value, toInput.placeholder);
        showInPreview(previewMessage, messageInput.value, messageInput.placeholder);
        showInPreview(previewFrom, fromInput.value, fromInput.placeholder);
        charCount.textContent = messageInput.value.length + '/' + messageInput.maxLength;
    }

    [toInput, messageInput, fromInput].forEach((input) => {
        input.addEventListener('input', () => {
            updatePreview();
            messageError.classList.add('is-hidden');
            saveError.classList.add('is-hidden');
        });
    });

    // ---------- Isi awal ----------
    if (editingCard) {
        toInput.value = editingCard.to;
        messageInput.value = editingCard.message;
        fromInput.value = editingCard.from;

        templateButtons.forEach((button) => {
            if (button.dataset.name === editingCard.template) selectTemplate(button);
        });
    }

    selectTemplate(getSelectedTemplate() || templateButtons[0]);
    updatePreview();

    // ---------- Simpan kartu ----------
    function showSaveError(text) {
        saveError.textContent = text;
        saveError.classList.remove('is-hidden');
    }

    saveButton.addEventListener('click', () => {
        const message = messageInput.value.trim();

        if (message === '') {
            messageError.classList.remove('is-hidden');
            messageInput.focus();
            return;
        }

        // Dibuka langsung tanpa lewat keranjang: tidak ada buket yang dituju, kembali saja
        if (!entry) {
            window.location.href = cancelLink.href;
            return;
        }

        const templateButton = getSelectedTemplate();
        const cardData = {
            template: templateButton.dataset.name,
            bg: templateButton.dataset.bg,
            text: templateButton.dataset.text,
            to: toInput.value.trim(),
            message: message,
            from: fromInput.value.trim(),
        };

        if (editingCard) {
            Object.assign(editingCard, cardData);
        } else {
            // Kartu baru tidak boleh melebihi jumlah buket, dan hanya satu kalau "kartu sama" dicentang
            const limit = entry.sameCard ? 1 : entry.qty;
            if (entry.cards.length >= limit) {
                showSaveError(
                    entry.sameCard
                        ? 'Kamu memakai satu kartu untuk semua buket, jadi tidak bisa menambah kartu lagi.'
                        : 'Jumlah kartu sudah sama dengan jumlah buket.'
                );
                return;
            }

            cardData.id = Date.now().toString(36);
            entry.cards.push(cardData);
        }

        saveState(state);
        window.location.href = cancelLink.href;
    });
});