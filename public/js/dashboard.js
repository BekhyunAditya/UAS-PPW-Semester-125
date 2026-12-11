// Load the signed-in customer's real bookings from the PetRide REST API.
const bookingFilterButtons = document.querySelectorAll(".booking-filter");
const bookingList = document.getElementById("booking-list");
const emptyBookingsMessage = document.getElementById("empty-bookings");
const loadingBookingsMessage = document.getElementById("bookings-loading");
const bookingsErrorMessage = document.getElementById("bookings-error");
const bookingNotice = document.getElementById("booking-notice");
const accountContext = document.getElementById("customer-account-context");

const formatRupiah = value => {
    const amount = Number(value);
    if (!Number.isFinite(amount)) return "—";

    const wholeRupiah = String(Math.round(amount));
    const groups = [];
    for (let end = wholeRupiah.length; end > 0; end -= 3) {
        groups.unshift(wholeRupiah.slice(Math.max(0, end - 3), end));
    }

    return "Rp " + groups.join(".");
};

let allCustomerOrders = [];
let selectedBookingFilter = "all";

const dashboardLanguage = () => localStorage.getItem("petride-language") || "en";

const bookingStatusLabels = {
    pending: { en: "Pending", id: "Menunggu", css: "status-pending", period: "active" },
    confirmed: { en: "Courier Assigned", id: "Kurir Ditugaskan", css: "status-assigned", period: "active" },
    picked_up: { en: "Pet Picked Up", id: "Hewan Dijemput", css: "status-progress", period: "active" },
    in_transit: { en: "In Transit", id: "Dalam Perjalanan", css: "status-progress", period: "active" },
    completed: { en: "Completed", id: "Selesai", css: "status-completed", period: "completed" },
    cancelled: { en: "Cancelled", id: "Dibatalkan", css: "status-cancelled", period: "cancelled" }
};

function createBookingDetail(labelEn, labelId, value) {
    const wrapper = document.createElement("div");
    const label = document.createElement("span");
    const detail = document.createElement("strong");
    label.textContent = dashboardLanguage() === "id" ? labelId : labelEn;
    label.dataset.en = labelEn;
    label.dataset.id = labelId;
    detail.textContent = value || "—";
    wrapper.append(label, detail);
    return wrapper;
}

function getPetIcon(petType) {
    const type = String(petType || "").toLowerCase();
    if (type.includes("cat") || type.includes("kucing")) return "🐱";
    if (type.includes("dog") || type.includes("anjing")) return "🐶";
    if (type.includes("rabbit") || type.includes("kelinci")) return "🐰";
    if (type.includes("bird") || type.includes("burung")) return "🐦";
    return "🐾";
}

function formatPickupDate(value, time) {
    if (!value) return "—";
    const date = new Date(String(value) + "T" + (time || "00:00") + ":00");
    if (Number.isNaN(date.getTime())) return [value, time].filter(Boolean).join(" ");
    return date.toLocaleString(dashboardLanguage() === "id" ? "id-ID" : "en-US", {
        dateStyle: "medium",
        ...(time ? { timeStyle: "short" } : {})
    });
}


const paymentStatusLabels = {
    pending: { en: "Pending", id: "Menunggu", css: "pending" },
    paid: { en: "Paid", id: "Dibayar", css: "paid" },
    failed: { en: "Failed", id: "Gagal", css: "failed" },
    refunded: { en: "Refunded", id: "Dikembalikan", css: "refunded" }
};

function createPaymentPanel(order) {
    const panel = document.createElement("section");
    panel.className = "dashboard-payment-panel";

    const heading = document.createElement("div");
    heading.className = "dashboard-payment-heading";

    const title = document.createElement("strong");
    title.textContent = dashboardLanguage() === "id" ? "Pembayaran (Demo)" : "Payment (Demo)";
    heading.append(title);

    const paymentId = Number(order.id_pembayaran || 0);
    const statusValue = String(order.status_pembayaran || "").toLowerCase();
    const status = paymentStatusLabels[statusValue];

    panel.append(heading);
    const amount = document.createElement("p");
    amount.textContent = (dashboardLanguage() === "id" ? "Jumlah: " : "Amount: ")
        + formatRupiah(order.jumlah_pembayaran ?? order.total_harga);
    panel.append(amount);

    if (paymentId > 0) {
        const badge = document.createElement("span");
        badge.className = "dashboard-payment-status " + (status?.css || "pending");
        badge.textContent = status
            ? (dashboardLanguage() === "id" ? status.id : status.en)
            : statusValue.replaceAll("_", " ");
        heading.append(badge);

        const method = document.createElement("p");
        method.textContent = (dashboardLanguage() === "id" ? "Metode: " : "Method: ")
            + (order.metode_pembayaran || "—");
        panel.append(method);
    } else {
        const badge = document.createElement("span");
        badge.className = "dashboard-payment-status not-created";
        badge.textContent = dashboardLanguage() === "id" ? "Belum dibuat" : "Not created";
        heading.append(badge);
        if (String(order.status_pesanan || "").toLowerCase() !== "cancelled") {
            const controls = document.createElement("div");
            controls.className = "dashboard-payment-controls";

            const select = document.createElement("select");
            select.className = "dashboard-payment-method";
            select.setAttribute("aria-label", dashboardLanguage() === "id"
                ? "Pilih metode pembayaran demo"
                : "Choose a demo payment method");

            const placeholder = document.createElement("option");
            placeholder.value = "";
            placeholder.disabled = true;
            placeholder.selected = true;
            placeholder.textContent = dashboardLanguage() === "id"
                ? "Pilih metode pembayaran"
                : "Choose a payment method";
            select.append(placeholder);

            [
                ["Cash on delivery", "Cash on delivery", "Bayar saat penjemputan"],
                ["Bank transfer (demo)", "Bank transfer (demo)", "Transfer bank (demo)"],
                ["E-wallet (demo)", "E-wallet (demo)", "E-wallet (demo)"]
            ].forEach(([value, english, indonesian]) => {
                const option = document.createElement("option");
                option.value = value;
                option.textContent = dashboardLanguage() === "id" ? indonesian : english;
                select.append(option);
            });

            const button = document.createElement("button");
            button.type = "button";
            button.className = "btn btn-primary dashboard-payment-create";
            button.textContent = dashboardLanguage() === "id" ? "Buat Pembayaran Demo" : "Create Demo Payment";
            button.addEventListener("click", () => createDemoPayment(order.id_pesanan, select, button));
            controls.append(select, button);
            panel.append(controls);
        } else {
            const cancelledNote = document.createElement("p");
            cancelledNote.textContent = dashboardLanguage() === "id"
                ? "Pesanan yang dibatalkan tidak dapat menerima pembayaran."
                : "Cancelled bookings cannot receive a payment record.";
            panel.append(cancelledNote);
        }
    }

    const note = document.createElement("small");
    note.textContent = dashboardLanguage() === "id"
        ? "Simulasi tugas kuliah: tidak ada uang yang ditagihkan atau ditransfer. Admin memperbarui status secara manual."
        : "Class project simulation only: no money is charged or transferred. An admin updates the status manually.";
    panel.append(note);

    return panel;
}

function createBookingCard(order) {
    const card = document.createElement("article");
    card.className = "dashboard-booking-card";

    const rawStatus = String(order.status_pesanan || "pending").toLowerCase();
    const status = bookingStatusLabels[rawStatus] || {
        en: rawStatus.replaceAll("_", " "),
        id: rawStatus.replaceAll("_", " "),
        css: "status-pending",
        period: "active"
    };
    card.dataset.period = status.period;

    const top = document.createElement("div");
    top.className = "dashboard-booking-top";

    const avatar = document.createElement("div");
    avatar.className = "dashboard-pet-avatar";
    avatar.textContent = getPetIcon(order.jenis_hewan);

    const title = document.createElement("div");
    title.className = "dashboard-booking-title";

    const petName = document.createElement("h3");
    petName.textContent = order.nama_hewan || "Pet";

    const service = document.createElement("span");
    service.textContent = [order.jenis_hewan, order.nama_layanan].filter(Boolean).join(" · ") || "Pet transportation";

    title.append(petName, service);

    const statusBadge = document.createElement("span");
    statusBadge.className = "booking-status " + status.css;
    statusBadge.textContent = dashboardLanguage() === "id" ? status.id : status.en;
    statusBadge.dataset.en = status.en;
    statusBadge.dataset.id = status.id;

    top.append(avatar, title, statusBadge);

    const details = document.createElement("div");
    details.className = "dashboard-booking-details";
    details.append(
        createBookingDetail("Booking ID", "ID Pesanan", "#" + String(order.id_pesanan ?? "")),
        createBookingDetail("Pickup", "Penjemputan", order.lokasi_penjemputan),
        createBookingDetail("Destination", "Tujuan", order.lokasi_tujuan),
        createBookingDetail("Schedule", "Jadwal", formatPickupDate(order.tanggal_penjemputan, order.waktu_penjemputan)),
        createBookingDetail("Price", "Harga", formatRupiah(order.total_harga))
    );

    const actions = document.createElement("div");
    actions.className = "dashboard-booking-actions";
    const viewLink = document.createElement("a");
    viewLink.className = "btn btn-outline";
    viewLink.href = "order-details.php?order_id=" + encodeURIComponent(order.id_pesanan);
    viewLink.textContent = dashboardLanguage() === "id" ? "Lihat Detail" : "View Details";
    actions.append(viewLink);

    // Customers may cancel their own bookings only while the order is pending.
    if (rawStatus === "pending") {
        const cancelButton = document.createElement("button");
        cancelButton.type = "button";
        cancelButton.className = "btn btn-outline dashboard-cancel-button";
        cancelButton.dataset.en = "Cancel booking";
        cancelButton.dataset.id = "Batalkan pesanan";
        cancelButton.textContent = dashboardLanguage() === "id"
            ? cancelButton.dataset.id
            : cancelButton.dataset.en;
        cancelButton.addEventListener("click", () => cancelCustomerOrder(order.id_pesanan, cancelButton));
        actions.append(cancelButton);
    }

    card.append(top, details, createPaymentPanel(order), actions);
    return card;
}

async function createDemoPayment(orderId, select, button) {
    const isIndonesian = dashboardLanguage() === "id";
    const paymentMethod = select.value;

    if (!paymentMethod) {
        window.alert(isIndonesian ? "Pilih metode pembayaran terlebih dahulu." : "Choose a payment method first.");
        return;
    }

    button.disabled = true;
    button.textContent = isIndonesian ? "Membuat..." : "Creating...";

    try {
        const response = await fetch("../../public/api/index.php?route=orders/"
            + encodeURIComponent(orderId) + "/payment", {
            method: "POST",
            credentials: "same-origin",
            cache: "no-store",
            headers: {
                "Accept": "application/json",
                "Content-Type": "application/json"
            },
            body: JSON.stringify({ payment_method: paymentMethod })
        });

        const result = await response.json().catch(() => ({}));
        if (!response.ok || !result.success) {
            throw new Error(result.message || "The demo payment could not be created.");
        }

        await loadCustomerBookings();
        showBookingNotice(isIndonesian
            ? "Pembayaran demo untuk pesanan #" + orderId + " berhasil dibuat dan menunggu verifikasi admin."
            : "Demo payment for booking #" + orderId + " was created and is waiting for admin review.");
    } catch (error) {
        button.disabled = false;
        button.textContent = isIndonesian ? "Buat Pembayaran Demo" : "Create Demo Payment";
        showBookingNotice(error.message || "The demo payment could not be created.", true);
    }
}

async function cancelCustomerOrder(orderId, button) {
    const isIndonesian = dashboardLanguage() === "id";
    const confirmed = window.confirm(isIndonesian
        ? "Batalkan pesanan #" + orderId + "? Pesanan yang sudah ditugaskan ke kurir atau mulai dijemput tidak dapat dibatalkan dari akun pelanggan."
        : "Cancel booking #" + orderId + "? Customers can only cancel bookings that are still pending. Any existing payment is not automatically refunded.");
    if (!confirmed) return;

    button.disabled = true;
    button.textContent = isIndonesian ? "Membatalkan..." : "Cancelling...";

    try {
        const response = await fetch("../../public/api/index.php?route=orders/"
            + encodeURIComponent(orderId) + "/status", {
            method: "PATCH",
            credentials: "same-origin",
            cache: "no-store",
            headers: {
                "Accept": "application/json",
                "Content-Type": "application/json"
            },
            body: JSON.stringify({ status: "cancelled" })
        });

        const result = await response.json().catch(() => ({}));
        if (!response.ok || !result.success) {
            throw new Error(result.message || "The booking could not be cancelled.");
        }

        // Move away from All so the cancelled card disappears from the
        // current customer view while remaining available in Cancelled history.
        selectedBookingFilter = "active";
        bookingFilterButtons.forEach(filterButton => {
            const active = filterButton.dataset.filter === "active";
            filterButton.classList.toggle("active", active);
            filterButton.setAttribute("aria-pressed", String(active));
        });

        await loadCustomerBookings();
        showBookingNotice(isIndonesian
            ? "Pesanan #" + orderId + " berhasil dibatalkan. Anda dapat melihatnya di filter Dibatalkan."
            : "Booking #" + orderId + " was cancelled. You can still find it in the Cancelled filter.");
    } catch (error) {
        button.disabled = false;
        button.textContent = isIndonesian ? "Batalkan pesanan" : "Cancel booking";
        showBookingNotice(error.message, true);
    }
}

function applyBookingFilter() {
    const cards = bookingList.querySelectorAll(".dashboard-booking-card");
    let visibleCount = 0;

    cards.forEach(card => {
        const visible = selectedBookingFilter === "all" || card.dataset.period === selectedBookingFilter;
        card.hidden = !visible;
        if (visible) visibleCount += 1;
    });

    emptyBookingsMessage.hidden = visibleCount > 0;
    if (visibleCount === 0) {
        emptyBookingsMessage.textContent = allCustomerOrders.length === 0
            ? (dashboardLanguage() === "id"
                ? "Belum ada pesanan untuk akun " + (accountContext?.dataset.userEmail || "ini") + " (akun #" + (accountContext?.dataset.userId || "—") + "). Pastikan Anda masuk menggunakan akun yang dipakai saat membuat pesanan."
                : "No bookings are linked to " + (accountContext?.dataset.userEmail || "this account") + " (account #" + (accountContext?.dataset.userId || "—") + "). Make sure you are signed in with the same customer account used to book.")
            : (dashboardLanguage() === "id"
                ? "Belum ada pesanan dalam kategori ini."
                : "There are no bookings in this category yet.");
    }
}

bookingFilterButtons.forEach(button => {
    button.addEventListener("click", () => {
        selectedBookingFilter = button.dataset.filter || "all";
        bookingFilterButtons.forEach(filterButton => {
            const active = filterButton === button;
            filterButton.classList.toggle("active", active);
            filterButton.setAttribute("aria-pressed", String(active));
        });
        applyBookingFilter();
    });
});

function showBookingNotice(message, isWarning = false) {
    if (!bookingNotice) return;
    bookingNotice.textContent = message;
    bookingNotice.classList.toggle("is-warning", isWarning);
    bookingNotice.hidden = !message;
}

async function loadCustomerBookings() {
    try {
        const response = await fetch("../../public/api/index.php?route=orders/mine", {
            method: "GET",
            credentials: "same-origin",
            headers: { "Accept": "application/json" },
            cache: "no-store"
        });

        let result;
        try { result = await response.json(); }
        catch (error) { throw new Error("The server returned an invalid response."); }

        if (response.status === 401) {
            window.location.replace("login.php?reason=auth_required");
            return;
        }
        if (!response.ok || !result.success) {
            throw new Error(result.message || "Could not load your bookings.");
        }

        if (!Array.isArray(result.data?.orders)) {
            throw new Error("The booking service returned an unexpected response. Please refresh and try again.");
        }

        allCustomerOrders = result.data.orders;
        const accountId = Number(accountContext?.dataset.userId || 0);
        const accountEmail = accountContext?.dataset.userEmail || "your signed-in account";
        const queryParams = new URLSearchParams(window.location.search);
        const requestedBookingId = queryParams.get("booking_created");
        const bookingCreatorId = Number(queryParams.get("booking_user") || 0);
        const apiCustomerId = Number(result.data.customer_id || 0);

        if (apiCustomerId > 0 && accountId > 0 && apiCustomerId !== accountId) {
            showBookingNotice(
                "Account/session mismatch: this dashboard is account #" + accountId
                + ", but the orders API is using account #" + apiCustomerId
                + ". Sign out completely, then sign back into the customer account.",
                true
            );
        } else if (allCustomerOrders.length === 0 && !requestedBookingId) {
            showBookingNotice(
                "The orders API checked customer account #" + (apiCustomerId || accountId)
                + " and returned " + (Number(result.data.orders_count) || 0)
                + " bookings. Compare this account ID with the id_user value on your booking in the admin database.",
                true
            );
        }

        if (requestedBookingId && /^\d+$/.test(requestedBookingId)) {
            const savedBookingIsListed = allCustomerOrders.some(order =>
                String(order.id_pesanan) === requestedBookingId
            );

            if (savedBookingIsListed) {
                showBookingNotice("Booking #" + requestedBookingId + " was saved and is now listed below.");
            } else {
                const createdForDifferentAccount = bookingCreatorId > 0 && bookingCreatorId !== accountId;
                const apiUsesDifferentAccount = apiCustomerId > 0 && apiCustomerId !== accountId;
                const diagnostic = createdForDifferentAccount
                    ? " It was created under customer account #" + bookingCreatorId + "."
                    : (apiUsesDifferentAccount
                        ? " The orders API is currently using customer account #" + apiCustomerId + "."
                        : " The orders API returned " + (Number(result.data.orders_count) || allCustomerOrders.length) + " orders for this account.");
                showBookingNotice(
                    "Booking #" + requestedBookingId + " was submitted, but it is not listed for " + accountEmail
                    + " (account #" + accountId + ")." + diagnostic
                    + " Do not submit it again yet; check the account IDs in the admin database.",
                    true
                );
            }
        }

        const activeStatuses = ["pending", "confirmed", "picked_up", "in_transit"];
        const activeCount = allCustomerOrders.filter(order =>
            activeStatuses.includes(String(order.status_pesanan || "").toLowerCase())
        ).length;
        const completedCount = allCustomerOrders.filter(order =>
            String(order.status_pesanan || "").toLowerCase() === "completed"
        ).length;

        document.getElementById("customer-total-bookings").textContent = String(allCustomerOrders.length);
        document.getElementById("customer-active-bookings").textContent = String(activeCount);
        document.getElementById("customer-completed-bookings").textContent = String(completedCount);

        bookingList.replaceChildren();
        allCustomerOrders.forEach(order => bookingList.appendChild(createBookingCard(order)));
        loadingBookingsMessage.hidden = true;
        applyBookingFilter();
    } catch (error) {
        console.error("PetRide customer dashboard error:", error);
        loadingBookingsMessage.hidden = true;
        bookingsErrorMessage.hidden = false;
        bookingsErrorMessage.textContent = dashboardLanguage() === "id"
            ? "Pesanan tidak dapat dimuat: " + error.message
            : "Your bookings could not be loaded: " + error.message;
    }
}

loadCustomerBookings();
document.getElementById("language-toggle")?.addEventListener("click", () => {
    bookingList.replaceChildren(...allCustomerOrders.map(createBookingCard));
    applyBookingFilter();
});

