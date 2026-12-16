const GIFT_CARD_PRICE = 5000;
const STORAGE_KEY = 'floreaKeranjang';
const FORM_KEY = 'floreaCheckoutForm';

function formatRupiah(angka) {
    return 'Rp' + angka.toLocaleString('id-ID');
}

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
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const cartPage = document.querySelector('.cart-page');
    const cartItems = document.querySelector('.cart-items');
    if (!cartPage || !cartItems) return;

    const cardPageUrl = cartPage.dataset.cardPage;
    const rowTemplate = document.getElementById('gift-card-row-template');

    const summaryItems = document.querySelector('.summary-items');
    const summarySubtotal = document.querySelector('.summary-subtotal');
    const summaryGiftLabel = document.querySelector('.summary-gift-label');
    const summaryGiftTotal = document.querySelector('.summary-gift-total');
    const summaryShipping = document.querySelector('.summary-shipping');
    const summaryTotal = document.querySelector('.summary-total');
    const payButton = document.querySelector('.order-summary .primary-button');

    // Elemen Sticky Bar Khusus Tablet & Mobile
    const mobileCheckoutBar = document.getElementById('mobile-checkout-bar');
    const mobileSummaryTotal = document.querySelector('.mobile-summary-total');
    const mobilePayButton = document.querySelector('.mobile-pay-button');

    const pageHeading = document.querySelector('.page-heading');
    const checkoutLayout = document.querySelector('.checkout-layout');
    const emptyCartState = document.getElementById('empty-cart-state');

    function toggleEmptyCartState() {
        const isEmpty = cartItems.querySelectorAll('.cart-item').length === 0;
        if (pageHeading) pageHeading.classList.toggle('is-hidden', isEmpty);
        if (checkoutLayout) checkoutLayout.classList.toggle('is-hidden', isEmpty);
        if (emptyCartState) emptyCartState.classList.toggle('is-hidden', !isEmpty);
        if (mobileCheckoutBar) mobileCheckoutBar.classList.toggle('is-hidden', isEmpty);
    }

    const state = loadState();

    cartItems.querySelectorAll('.cart-item').forEach((item) => {
        const id = item.dataset.id;
        const saved = state[id] || {};
        state[id] = {
            qty: Number(saved.qty) || Number(item.dataset.qty),
            stock: Number(item.dataset.stock ?? 99),
            sameCard: Boolean(saved.sameCard),
            cards: Array.isArray(saved.cards)
                ? saved.cards.filter((card) => card.message && card.message.trim() !== '')
                : [],
        };
    });

    function buildCardRow(card) {
        const row = rowTemplate.content.firstElementChild.cloneNode(true);
        row.dataset.cardId = card.id;
        row.querySelector('.gift-card-thumbnail').style.backgroundColor = card.bg;
        row.querySelector('.gift-card-message').textContent = card.message;
        return row;
    }

    function renderItem(item) {
        const data = state[item.dataset.id];
        const price = Number(item.dataset.price);
        const cardCount = data.cards.length;
        const isUnavailable = data.stock <= 0;
        const isOverStock = !isUnavailable && data.qty > data.stock;

        item.classList.toggle('is-unavailable', isUnavailable);

        const errorBanner = item.querySelector('.stock-error-banner');
        const errorText = item.querySelector('.stock-error-text');

        if (isUnavailable) {
            errorBanner.classList.remove('is-hidden');
            errorText.textContent = 'Buket ini sudah tidak tersedia.';
            return;
        }

        if (isOverStock) {
            errorBanner.classList.remove('is-hidden');
            errorText.textContent = `Stok buket ini tidak mencukupi, kurangi jumlahnya. Stok tersisa ${data.stock}.`;
        } else {
            errorBanner.classList.add('is-hidden');
            errorText.textContent = '';
        }

        item.querySelector('.quantity-number').textContent = data.qty;
        item.querySelector('.item-total').textContent = formatRupiah(price * data.qty);

        const minusButton = item.querySelector('.quantity-minus');
        const blockedByCards = data.qty > 1 && data.qty - 1 < cardCount;
        minusButton.disabled = data.qty <= 1 || blockedByCards;
        minusButton.title = blockedByCards ? 'Hapus salah satu kartu dulu untuk mengurangi jumlah' : '';

        if (data.qty < 2) data.sameCard = false;

        const box = item.querySelector('.gift-card-box');
        const canAddCard = cardCount < data.qty && !(data.sameCard && cardCount >= 1);

        box.classList.toggle('is-compact', cardCount === 0);
        box.querySelector('.gift-card-count').textContent = cardCount + '/' + data.qty;

        box.querySelectorAll('.add-card-button').forEach((btn) => {
            btn.disabled = !canAddCard;
            btn.classList.toggle('is-disabled', !canAddCard);
            btn.title = !canAddCard ? 'Kuota kartu ucapan sudah penuh' : '';
        });

        const list = box.querySelector('.gift-card-list');
        list.innerHTML = '';
        data.cards.forEach((card) => list.append(buildCardRow(card)));

        box.querySelector('.gift-card-slot').classList.toggle('is-hidden', !canAddCard);

        const sameCardOption = box.querySelector('.same-card-option');
        const sameCardCheckbox = box.querySelector('.same-card-checkbox');
        const sameCardHint = box.querySelector('.same-card-hint');

        sameCardOption.classList.toggle('is-hidden', data.qty < 2);
        sameCardCheckbox.checked = data.sameCard;
        sameCardCheckbox.disabled = cardCount > 1;
        sameCardHint.classList.toggle('is-hidden', cardCount <= 1);
    }

    // Elemen Alamat & Pengiriman
    const recipientNameInput = document.getElementById('recipient-name');
    const recipientPhoneInput = document.getElementById('recipient-phone');
    const addressTabBtns = document.querySelectorAll('.address-tab-btn');
    const savedAddressList = document.getElementById('saved-address-list');
    const manualAddressBox = document.getElementById('manual-address-box');
    const manualAddressInput = document.getElementById('recipient-address');
    const dateInput = document.getElementById('delivery-date');
    const timeSelect = document.getElementById('delivery-time');
    const courierNoteInput = document.getElementById('courier-note');

    let deliveryMethod = 'delivery'; // 'delivery' | 'pickup'
    let addressMode = 'saved';       // 'saved' | 'manual'
    const MANUAL_SHIPPING_FEE = 20000;

    function getShippingDetails() {
        if (deliveryMethod === 'pickup') {
            return {
                isValidAddress: true,
                cost: 0,
                label: 'Rp0',
                addressText: 'Ambil di Toko Florea',
            };
        }

        if (addressMode === 'saved') {
            const checkedRadio = document.querySelector('input[name="saved-address"]:checked');
            if (checkedRadio) {
                const cost = Number(checkedRadio.dataset.shipping || 0);
                return {
                    isValidAddress: true,
                    cost,
                    label: formatRupiah(cost),
                    addressText: checkedRadio.dataset.address,
                };
            }
            return { isValidAddress: false, cost: 0, label: 'Pilih Alamat Dahulu', addressText: '' };
        }

        // Mode manual
        const manualVal = manualAddressInput ? manualAddressInput.value.trim() : '';
        if (manualVal.length >= 10) {
            return {
                isValidAddress: true,
                cost: MANUAL_SHIPPING_FEE,
                label: formatRupiah(MANUAL_SHIPPING_FEE),
                addressText: manualVal,
            };
        }
        return { isValidAddress: false, cost: 0, label: 'Isi Alamat Dahulu', addressText: '' };
    }

    function saveFormState() {
        const checkedSaved = document.querySelector('input[name="saved-address"]:checked');
        const formState = {
            recipientName:  recipientNameInput?.value || '',
            recipientPhone: recipientPhoneInput?.value || '',
            deliveryMethod: deliveryMethod,
            addressMode:    addressMode,
            savedAddressId: checkedSaved ? checkedSaved.value : null,
            manualAddress:  manualAddressInput?.value || '',
            date:           dateInput?.value || '',
            time:           timeSelect?.value || '',
            courierNote:    courierNoteInput?.value || '',
        };
        try { localStorage.setItem(FORM_KEY, JSON.stringify(formState)); } catch (e) {}
    }

    function restoreFormState() {
        let data;
        try { data = JSON.parse(localStorage.getItem(FORM_KEY)); } catch (e) { return; }
        if (!data) return;

        if (data.deliveryMethod) {
            const r = document.querySelector(`input[name="delivery-method"][value="${data.deliveryMethod}"]`);
            if (r) r.checked = true;
            setDeliveryMethod(data.deliveryMethod);
        }

        if (data.addressMode) {
            const tab = document.querySelector(`.address-tab-btn[data-mode="${data.addressMode}"]`);
            if (tab) tab.click();
        }

        if (data.savedAddressId) {
            const r = document.querySelector(`input[name="saved-address"][value="${data.savedAddressId}"]`);
            if (r) { r.checked = true; r.dispatchEvent(new Event('change', { bubbles: true })); }
        }

        if (manualAddressInput && data.manualAddress) manualAddressInput.value = data.manualAddress;
        if (dateInput && data.date) dateInput.value = data.date;
        if (timeSelect && data.time) timeSelect.value = data.time;
        if (courierNoteInput && data.courierNote) courierNoteInput.value = data.courierNote;

        if (recipientNameInput && data.recipientName) recipientNameInput.value = data.recipientName;
        if (recipientPhoneInput && data.recipientPhone) recipientPhoneInput.value = data.recipientPhone;

        updateSummary();
    }

    function updateSummary() {
        let subtotal = 0;
        let giftCardCount = 0;
        let hasStockIssue = false;
        const summaryOrderItems = [];

        summaryItems.innerHTML = '';

        cartItems.querySelectorAll('.cart-item').forEach((item) => {
            const data = state[item.dataset.id];

            if (data.stock <= 0 || data.qty > data.stock) {
                hasStockIssue = true;
            }

            if (data.stock <= 0) return;

            const itemTotal = Number(item.dataset.price) * data.qty;
            subtotal += itemTotal;

            const name = item.querySelector('.item-name').textContent;
            const row = document.createElement('li');
            const label = document.createElement('span');
            const value = document.createElement('strong');
            row.className = 'summary-row';
            label.className = 'summary-label';
            value.className = 'summary-value';
            label.textContent = data.qty > 1 ? name + ' × ' + data.qty : name;
            value.textContent = formatRupiah(itemTotal);
            row.append(label, value);
            summaryItems.append(row);

            const writtenCards = data.cards.filter((card) => card.message.trim() !== '');
            giftCardCount += writtenCards.length;

            summaryOrderItems.push({
                id: item.dataset.id,
                name,
                qty: data.qty,
                price: Number(item.dataset.price),
                total: itemTotal,
                cards: writtenCards,
            });
        });

        const giftCardTotal = giftCardCount * GIFT_CARD_PRICE;
        const shippingInfo = getShippingDetails();
        const grandTotal = subtotal + giftCardTotal + shippingInfo.cost;
        const formattedGrandTotal = formatRupiah(grandTotal).toUpperCase();

        summarySubtotal.textContent = formatRupiah(subtotal);
        summaryGiftLabel.textContent = 'Kartu Ucapan × ' + giftCardCount;
        summaryGiftTotal.textContent = formatRupiah(giftCardTotal);
        summaryShipping.textContent = shippingInfo.label;
        summaryTotal.textContent = formattedGrandTotal;

        if (mobileSummaryTotal) {
            mobileSummaryTotal.textContent = formattedGrandTotal;
        }

        const hasRecipient = recipientNameInput?.value.trim() !== '' && recipientPhoneInput?.value.trim() !== '';
        const hasSchedule = dateInput?.value !== '' && timeSelect?.value !== '';

        const isButtonDisabled =
            hasStockIssue ||
            subtotal === 0 ||
            !shippingInfo.isValidAddress ||
            !hasRecipient ||
            !hasSchedule;

        if (payButton) payButton.classList.toggle('is-disabled', isButtonDisabled);
        if (mobilePayButton) mobilePayButton.classList.toggle('is-disabled', isButtonDisabled);

        localStorage.setItem('floreaCheckoutData', JSON.stringify({
            items: summaryOrderItems,
            subtotal,
            giftCardCount,
            giftCardTotal,
            shippingCost: shippingInfo.cost,
            grandTotal,
            deliveryMethod,
            address: shippingInfo.addressText,
            recipientName: recipientNameInput?.value.trim() || '',
            recipientPhone: recipientPhoneInput?.value.trim() || '',
            date: dateInput?.value || '',
            time: timeSelect?.value || '',
            courierNote: courierNoteInput?.value.trim() || '',
        }));
        saveFormState();
    }

    addressTabBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            addressMode = btn.dataset.mode;
            addressTabBtns.forEach((b) => b.classList.toggle('active', b === btn));

            if (savedAddressList) savedAddressList.classList.toggle('is-hidden', addressMode !== 'saved');
            if (manualAddressBox) manualAddressBox.classList.toggle('is-hidden', addressMode !== 'manual');

            updateSummary();
        });
    });

    // Event pilih salah satu card alamat tersimpan
    document.querySelectorAll('input[name="saved-address"]').forEach((radio) => {
        radio.addEventListener('change', () => {
            document.querySelectorAll('.saved-address-card').forEach((card) => {
                card.classList.toggle('selected', card.contains(radio));
            });

            // Isi otomatis nama & no HP sesuai alamat tersimpan
            if (recipientNameInput && radio.dataset.recipient) {
                recipientNameInput.value = radio.dataset.recipient;
            }
            if (recipientPhoneInput && radio.dataset.phone) {
                recipientPhoneInput.value = radio.dataset.phone;
            }

            updateSummary();
        });
    });

    // Event input manual, nama, no hp, tanggal, dan jam
    [manualAddressInput, recipientNameInput, recipientPhoneInput, dateInput, timeSelect, courierNoteInput].forEach((el) => {
        if (!el) return;
        el.addEventListener('input', updateSummary);
        el.addEventListener('change', updateSummary);
    });

    const deliveryOptions = document.querySelectorAll('.delivery-option');
    const deliveryOnlyFields = document.querySelectorAll('.delivery-only');
    const dateLabel = document.getElementById('delivery-date-label');
    const timeLabel = document.getElementById('delivery-time-label');

    function setDeliveryMethod(method) {
        deliveryMethod = method;
        const isDelivery = method === 'delivery';

        deliveryOptions.forEach((option) => {
            const radio = option.querySelector('input');
            option.classList.toggle('selected', radio.value === method);
        });

        deliveryOnlyFields.forEach((field) => {
            field.classList.toggle('is-hidden', !isDelivery);
        });

        dateLabel.textContent = isDelivery ? 'TANGGAL DIANTAR' : 'TANGGAL DIAMBIL';
        timeLabel.textContent = isDelivery ? 'JAM DIANTAR' : 'JAM DIAMBIL';
        updateSummary();
    }

    document.querySelectorAll('input[name="delivery-method"]').forEach((radio) => {
        radio.addEventListener('change', () => setDeliveryMethod(radio.value));
    });

    if (dateInput) {
        const today = new Date();
        today.setMinutes(today.getMinutes() - today.getTimezoneOffset());
        dateInput.min = today.toISOString().split('T')[0];
    }

    function renderAll() {
        cartItems.querySelectorAll('.cart-item').forEach(renderItem);
        updateSummary();
        saveState(state);
        toggleEmptyCartState();
    }

    function goToCardPage(productId, cardId) {
        saveState(state);
        let url = cardPageUrl + '?produk=' + encodeURIComponent(productId);
        if (cardId) url += '&kartu=' + encodeURIComponent(cardId);
        window.location.href = url;
    }

    cartItems.addEventListener('click', (event) => {
        const item = event.target.closest('.cart-item');
        if (!item) return;

        const id = item.dataset.id;
        const data = state[id];

        if (event.target.closest('.quantity-plus')) {
            data.qty += 1;
        } else if (event.target.closest('.quantity-minus')) {
            if (data.qty <= 1 || data.qty - 1 < data.cards.length) return;
            data.qty -= 1;
        } else if (event.target.closest('.delete-item')) {
            item.remove();
            delete state[id];
            updateSummary();
            saveState(state);
            toggleEmptyCartState();
            return;
        } else if (event.target.closest('.add-card-button')) {
            const addBtn = event.target.closest('.add-card-button');
            if (addBtn.disabled || addBtn.classList.contains('is-disabled')) return;
            goToCardPage(id);
            return;
        } else if (event.target.closest('.edit-card-button')) {
            const row = event.target.closest('.gift-card-row');
            goToCardPage(id, row.dataset.cardId);
            return;
        } else if (event.target.closest('.remove-card-button')) {
            const row = event.target.closest('.gift-card-row');
            data.cards = data.cards.filter((card) => card.id !== row.dataset.cardId);
        } else {
            return;
        }

        renderItem(item);
        updateSummary();
        saveState(state);
    });

    cartItems.addEventListener('change', (event) => {
        if (!event.target.classList.contains('same-card-checkbox')) return;

        const item = event.target.closest('.cart-item');
        state[item.dataset.id].sameCard = event.target.checked;

        renderItem(item);
        updateSummary();
        saveState(state);
    });

    window.addEventListener('pageshow', (event) => {
        if (event.persisted) window.location.reload();
    });

    restoreFormState();
    renderAll();
});