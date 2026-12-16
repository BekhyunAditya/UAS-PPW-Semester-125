
document.addEventListener('DOMContentLoaded', () => {
    const tableBody = document.getElementById('inventoryTableBody');
    const restockOverlay = document.getElementById('restockModalOverlay');
    const addStockOverlay = document.getElementById('addStockModalOverlay');

    const restockForm = document.getElementById('restockForm');
    const addStockForm = document.getElementById('addStockForm');

    const productOptions = document.getElementById('productOptions');
    const newStockNameInput = document.getElementById('newStockName');
    const newStockProductIdInput = document.getElementById('newStockProductId');
    const newStockCategorySelect = document.getElementById('newStockCategory');

    const summaryTotalEl = document.getElementById('summaryTotal');
    const summaryLowEl = document.getElementById('summaryLow');
    const summaryEmptyEl = document.getElementById('summaryEmpty');
    const summaryRestockEl = document.getElementById('summaryRestock');

    // Menyimpan semua pilihan produk dari Blade
    const optionItems = productOptions
        ? Array.from(productOptions.querySelectorAll('option'))
        : [];

    // Menampilkan status stok
    function getStatusInfo(stock, minStock) {
        if (stock === 0) return { cls: 'out', text: 'Habis' };
        if (stock <= minStock) return { cls: 'low', text: 'Stok tipis' };

        return { cls: 'available', text: 'Tersedia' };
    }

    // Menghitung ringkasan stok
    function recalculateSummary() {
        const rows = Array.from(tableBody.querySelectorAll('tr'));

        let lowCount = 0;
        let emptyCount = 0;

        rows.forEach((row) => {
            const stock = Number(row.dataset.stock);
            const min = Number(row.dataset.min);

            if (stock === 0) {
                emptyCount++;
            } else if (stock <= min) {
                lowCount++;
            }
        });

        summaryTotalEl.textContent = rows.length;
        summaryLowEl.textContent = lowCount;
        summaryEmptyEl.textContent = emptyCount;
        summaryRestockEl.textContent = lowCount + emptyCount;
    }

    // Menampilkan pilihan produk sesuai kategori
    function updateProductOptions() {
        const category = newStockCategorySelect.value;

        if (!productOptions) return;

        productOptions.replaceChildren();

        const filteredOptions = optionItems.filter((option) => {
            return option.dataset.category === category;
        });

        filteredOptions.forEach((option) => {
            productOptions.appendChild(option);
        });

        newStockNameInput.value = '';
        newStockProductIdInput.value = '';
        newStockNameInput.setCustomValidity('');
    }

    // Mencocokkan nama produk dan ID berdasarkan kategori
    function matchExactOption() {
        const typed = newStockNameInput.value.trim().toLowerCase();
        const category = newStockCategorySelect.value;

        const matched = optionItems.find((option) => {
            return option.dataset.category === category &&
                option.value.trim().toLowerCase() === typed;
        });

        newStockProductIdInput.value = matched
            ? matched.dataset.id
            : '';

        newStockNameInput.setCustomValidity('');

        return matched || null;
    }

    // Ketika kategori berubah
    newStockCategorySelect.addEventListener('change', updateProductOptions);

    // Ketika nama produk diketik atau dipilih
    newStockNameInput.addEventListener('input', matchExactOption);
    newStockNameInput.addEventListener('change', matchExactOption);

    // Tutup modal lewat tombol batal atau X
    document.querySelectorAll('[data-close-modal]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.getAttribute('data-close-modal');

            document.getElementById(targetId)?.classList.remove('open');
        });
    });

    // Tutup modal ketika area gelap diklik
    [restockOverlay, addStockOverlay].forEach((overlay) => {
        overlay?.addEventListener('click', (e) => {
            if (e.target === overlay) {
                overlay.classList.remove('open');
            }
        });
    });

    // Klik tombol Restock di tabel
    tableBody.addEventListener('click', (e) => {
        const restockBtn = e.target.closest('.btn-restock');

        if (!restockBtn) return;

        const row = restockBtn.closest('tr');

        document.getElementById('restockItemId').value = row.dataset.id;
        document.getElementById('restockItemType').value = row.dataset.type;
        document.getElementById('restockProductName').value = row.dataset.name;
        document.getElementById('restockCurrentQty').value = row.dataset.stock;
        document.getElementById('restockAddQty').value = 10;

        restockOverlay.classList.add('open');
    });

    // Validasi Restock
    restockForm.addEventListener('submit', (e) => {
        const addQty = Number(
            document.getElementById('restockAddQty').value
        );

        if (addQty < 1 || !Number.isInteger(addQty)) {
            e.preventDefault();
            alert('Jumlah restock minimal 1.');
        }
    });

    // Klik tombol Tambah Stok
    document.getElementById('openAddStockModalBtn').addEventListener('click', () => {
        addStockForm.reset();

        newStockProductIdInput.value = '';
        newStockCategorySelect.value = 'Bouquet';
        newStockNameInput.setCustomValidity('');

        updateProductOptions();

        addStockOverlay.classList.add('open');
    });

    // Validasi sebelum mengirim Add Stock ke Laravel
    addStockForm.addEventListener('submit', (e) => {
        const matched = matchExactOption();

        if (!matched) {
            e.preventDefault();

            newStockNameInput.setCustomValidity(
                'Pilih produk yang tersedia sesuai kategori.'
            );

            newStockNameInput.reportValidity();
            return;
        }

        // Mengirim ID item yang dipilih ke backend
        newStockProductIdInput.value = matched.dataset.id;
    });

    // Atur dropdown awal
    updateProductOptions();
});
