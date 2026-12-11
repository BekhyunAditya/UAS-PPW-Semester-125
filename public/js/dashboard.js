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

    card.append(top, details, actions);
    return card;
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
