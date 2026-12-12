document.addEventListener('DOMContentLoaded', () => {
    const state = {
        sizeName: 'Medium Bouquet',
        maxFlowers: 15,
        basePrice: 150000,
        totalFlowers: 0,
        wrapperName: 'Korean Style Wrapping',
        zoomScale: 1
    };

    const formatRupiah = (num) => 'Rp' + num.toLocaleString('id-ID');

    const btnStartCustom = document.getElementById('btnStartCustom');
    const cbHeroView = document.getElementById('cbHeroView');
    const cbWizardView = document.getElementById('cbWizardView');

    if (btnStartCustom) {
        btnStartCustom.addEventListener('click', () => {
            cbHeroView.style.display = 'none';
            cbWizardView.style.display = 'block';
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    window.goToStep = function (targetStep) {
        document.querySelectorAll('.cb-step-panel').forEach((panel) => {
            panel.classList.remove('active');
        });
        document.getElementById(`step-${targetStep}`).classList.add('active');

        document.querySelectorAll('[data-step-indicator]').forEach((item) => {
            const stepNum = parseInt(item.dataset.stepIndicator, 10);
            item.classList.remove('active', 'completed');
            if (stepNum < targetStep) {
                item.classList.add('completed');
            } else if (stepNum === targetStep) {
                item.classList.add('active');
            }
        });

        document.querySelectorAll('[data-line]').forEach((line) => {
            const lineNum = parseInt(line.dataset.line, 10);
            line.classList.toggle('completed', lineNum < targetStep);
        });

        if (targetStep === 4) {
            document.getElementById('summarySizeName').textContent = state.sizeName;
            document.getElementById('summaryFlowerCount').textContent = `${state.totalFlowers} bunga`;
            document.getElementById('summaryBasePrice').textContent = 'Rp.' + state.basePrice.toLocaleString('id-ID');
            updateOrderSummary();
        }

        window.scrollTo({ top: 0, behavior: 'smooth' });
    };

    document.querySelectorAll('.size-card').forEach((card) => {
        card.addEventListener('click', () => {
            document.querySelectorAll('.size-card').forEach((c) => c.classList.remove('selected'));
            card.classList.add('selected');

            state.sizeName = card.dataset.size;
            state.maxFlowers = parseInt(card.dataset.max, 10);
            state.basePrice = parseInt(card.dataset.price, 10);

            if (state.totalFlowers > state.maxFlowers) {
                resetAllFlowers();
            }
            document.getElementById('maxFlowerCount').textContent = state.maxFlowers;
            updateOrderSummary();
        });
    });

    const alertBox = document.getElementById('flowerAlert');

    function updateFlowerCounter() {
        let sum = 0;
        document.querySelectorAll('.flower-card .qty-val').forEach((el) => {
            sum += parseInt(el.textContent, 10);
        });
        state.totalFlowers = sum;
        document.getElementById('currentFlowerCount').textContent = sum;

        if (sum > 0 && alertBox) {
            alertBox.style.display = 'none';
        }
    }

    document.querySelectorAll('.flower-card:not(.out-of-stock)').forEach((card) => {
        const minusBtn = card.querySelector('.minus');
        const plusBtn = card.querySelector('.plus');
        const valEl = card.querySelector('.qty-val');

        plusBtn.addEventListener('click', () => {
            if (state.totalFlowers >= state.maxFlowers) {
                alert(`Maksimal ${state.maxFlowers} bunga untuk ukuran ${state.sizeName}.`);
                return;
            }
            valEl.textContent = parseInt(valEl.textContent, 10) + 1;
            updateFlowerCounter();
        });

        minusBtn.addEventListener('click', () => {
            const current = parseInt(valEl.textContent, 10);
            if (current > 0) {
                valEl.textContent = current - 1;
                updateFlowerCounter();
            }
        });
    });

    function updateFlowerCounter() {
        let sum = 0;
        document.querySelectorAll('.flower-card').forEach((card) => {
            const qty = parseInt(card.querySelector('.qty-val').textContent, 10) || 0;
            sum += qty;
            card.classList.toggle('has-qty', qty > 0);
        });
        state.totalFlowers = sum;
        document.getElementById('currentFlowerCount').textContent = sum;

        if (sum > 0 && alertBox) {
            alertBox.style.display = 'none';
        }
    }

    document.getElementById('btnToWrapper').addEventListener('click', () => {
        if (state.totalFlowers < 1) {
            alertBox.style.display = 'flex';
            return;
        }
        goToStep(3);
    });

    function resetAllFlowers() {
        document.querySelectorAll('.flower-card .qty-val').forEach((el) => {
            el.textContent = '0';
        });
        updateFlowerCounter();
    }
    document.getElementById('btnResetFlowers').addEventListener('click', resetAllFlowers);

    document.querySelectorAll('.wrapper-card').forEach((card) => {
        card.addEventListener('click', () => {
            document.querySelectorAll('.wrapper-card').forEach((c) => c.classList.remove('selected'));
            card.classList.add('selected');
            state.wrapperName = card.dataset.wrapper;
            updateOrderSummary();
        });
    });

    document.querySelectorAll('.color-chip').forEach((chip) => {
        chip.addEventListener('click', () => {
            document.querySelectorAll('.color-chip').forEach((c) => c.classList.remove('selected'));
            chip.classList.add('selected');
            updateOrderSummary();
        });
    });

    document.querySelectorAll('.addon-checkbox').forEach((checkbox) => {
        checkbox.addEventListener('change', () => {
            checkbox.closest('.addon-card').classList.toggle('selected', checkbox.checked);
            updateOrderSummary();
        });
    });

    const btnResetWrapper = document.getElementById('btnResetWrapper');
    if (btnResetWrapper) {
        btnResetWrapper.addEventListener('click', () => {
            const wrappers = document.querySelectorAll('.wrapper-card');
            wrappers.forEach((w, idx) => w.classList.toggle('selected', idx === 0));
            state.wrapperName = wrappers[0] ? wrappers[0].dataset.wrapper : 'Korean Style Wrapping';

            const colors = document.querySelectorAll('.color-chip');
            colors.forEach((c, idx) => c.classList.toggle('selected', idx === 0));

            document.querySelectorAll('.addon-checkbox').forEach((cb) => {
                cb.checked = false;
                cb.closest('.addon-card').classList.remove('selected');
            });

            updateOrderSummary();
        });
    }

    function updateOrderSummary() {
        const selectedSize = document.querySelector('.size-card.selected');
        const basePrice = selectedSize ? parseInt(selectedSize.dataset.price || 0, 10) : 150000;

        const selectedWrapper = document.querySelector('.wrapper-card.selected');
        const wrapperName = selectedWrapper ? selectedWrapper.dataset.wrapper : 'Korean Style Wrapping';
        const wrapperPrice = selectedWrapper ? parseInt(selectedWrapper.dataset.wrapperPrice || 0, 10) : 0;

        const selectedColorEl = document.querySelector('.color-chip.selected');
        const colorName = selectedColorEl ? selectedColorEl.dataset.color : 'White';

        const checkedAddons = Array.from(document.querySelectorAll('.addon-checkbox:checked'));
        const addonNames = checkedAddons.map((cb) => cb.value);
        const addonsPrice = checkedAddons.reduce((total, cb) => total + parseInt(cb.dataset.addonPrice || 0, 10), 0);

        const summaryWrapperName = document.getElementById('summaryWrapperName');
        const summaryWrapperPrice = document.getElementById('summaryWrapperPrice');
        const summaryAddonsName = document.getElementById('summaryAddonsName');
        const summaryAddonsPrice = document.getElementById('summaryAddonsPrice');
        const summarySubtotal = document.getElementById('summarySubtotal');

        if (summaryWrapperName) summaryWrapperName.textContent = `${wrapperName} (${colorName})`;
        if (summaryWrapperPrice) summaryWrapperPrice.textContent = formatRupiah(wrapperPrice);
        if (summaryAddonsName) summaryAddonsName.textContent = addonNames.length > 0 ? addonNames.join(', ') : 'Tidak ada';
        if (summaryAddonsPrice) summaryAddonsPrice.textContent = formatRupiah(addonsPrice);
        if (summarySubtotal) summarySubtotal.textContent = formatRupiah(basePrice + wrapperPrice + addonsPrice);
    }

    const applyZoom = (stageId, delta) => {
        state.zoomScale = Math.min(1.4, Math.max(0.7, state.zoomScale + delta));
        const stage = document.getElementById(stageId);
        if (stage) stage.style.transform = `scale(${state.zoomScale})`;
    };

    document.getElementById('zoomInBtn').addEventListener('click', () => applyZoom('bouquetPreviewStage', 0.1));
    document.getElementById('zoomOutBtn').addEventListener('click', () => applyZoom('bouquetPreviewStage', -0.1));
    document.getElementById('zoomInWrapBtn').addEventListener('click', () => applyZoom('wrapperPreviewStage', 0.1));
    document.getElementById('zoomOutWrapBtn').addEventListener('click', () => applyZoom('wrapperPreviewStage', -0.1));

    const btnAddToCart = document.getElementById('btnAddToCart');
    if (btnAddToCart) {
        btnAddToCart.addEventListener('click', () => {
            // 1. Cek login dulu di step terakhir; kalau belum login munculkan modal & tahan state wizard
            if (typeof window.checkLoginBeforeOrder === 'function' && !window.checkLoginBeforeOrder()) {
                return;
            }

            const orderedSizeName = state.sizeName;

            // 2. Reset wizard ke kondisi awal
            resetAllFlowers();
            if (btnResetWrapper) btnResetWrapper.click();

            const noteInput = document.getElementById('floristNote');
            if (noteInput) noteInput.value = '';

            const sizeCards = document.querySelectorAll('.size-card');
            sizeCards.forEach((c, idx) => c.classList.toggle('selected', idx === 1));
            state.sizeName = 'Medium Bouquet';
            state.maxFlowers = 15;
            state.basePrice = 150000;
            document.getElementById('maxFlowerCount').textContent = 15;

            goToStep(1);

            cbWizardView.style.display = 'none';
            cbHeroView.style.display = '';

            // 3. Update angka badge keranjang di navbar
            const cartBadge = document.querySelector('.cart-badge');
            if (cartBadge) {
                cartBadge.textContent = (parseInt(cartBadge.textContent, 10) || 0) + 1;
            }

            window.scrollTo({ top: 0, behavior: 'smooth' });

            // 4. Munculkan toast global "Masuk ke Keranjang"
            if (typeof window.showToast === 'function') {
                window.showToast({
                    type: 'success',
                    title: 'Masuk ke Keranjang',
                    message: `Custom ${orderedSizeName} berhasil ditambahkan.`,
                    actionText: 'Lihat keranjang',
                    actionHref: '/keranjang'
                });
            }
        });
    }
});