document.addEventListener('DOMContentLoaded', () => {
    const tableBody = document.getElementById('pricingTableBody');
    const editOverlay = document.getElementById('editPriceModalOverlay');

    const editCostInput = document.getElementById('editCostInput');
    const editSellInput = document.getElementById('editSellInput');
    const editMarginPreview = document.getElementById('editMarginPreview');
    const editDiscountInput = document.getElementById('editDiscountInput');

    function calcMargin(cost, sell) {
        if (sell <= 0) return 0;
        return Math.round(((sell - cost) / sell) * 100);
    }

    // Tutup modal
    document.querySelectorAll('[data-close-modal]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.getAttribute('data-close-modal');
            document.getElementById(targetId)?.classList.remove('open');
        });
    });

    // Tutup modal ketika area luar diklik
    editOverlay?.addEventListener('click', (e) => {
        if (e.target === editOverlay) {
            editOverlay.classList.remove('open');
        }
    });

    // ================= UBAH HARGA SATUAN =================

    function syncMarginPreview() {
        const cost = Number(editCostInput.value) || 0;
        const sell = Number(editSellInput.value) || 0;

        editMarginPreview.value = `${calcMargin(cost, sell)}%`;
    }

    editCostInput.addEventListener('input', syncMarginPreview);
    editSellInput.addEventListener('input', syncMarginPreview);

    tableBody.addEventListener('click', (e) => {
        const btn = e.target.closest('.btn-edit-price');
        if (!btn) return;

        const row = btn.closest('tr');

        document.getElementById('editPriceRowIndex').value = row.dataset.index;
        document.getElementById('editPriceProductName').value = row.dataset.name;
        document.getElementById('editPriceItemId').value = row.dataset.id;
        document.getElementById('editPriceItemType').value = row.dataset.type;

        editCostInput.value = row.dataset.cost;
        editSellInput.value = row.dataset.price;
        editDiscountInput.value = row.dataset.discount;

        syncMarginPreview();

        editOverlay.classList.add('open');
    });
});
