// Admin order management uses live records from the PetRide API.
const adminFilters = document.querySelectorAll(".admin-filter");
const adminOrderList = document.getElementById("admin-order-list");
const adminOrdersLoading = document.getElementById("admin-orders-loading");
const adminOrdersError = document.getElementById("admin-orders-error");
const adminEmptyOrders = document.getElementById("admin-empty-orders");

let liveAdminOrders = [];
let selectedAdminFilter = "all";

function adminLanguage() {
    return localStorage.getItem("petride-language") || "en";
}

function formatAdminRupiah(value) {
    const amount = Number(value);
    if (!Number.isFinite(amount)) return "—";

    const wholeRupiah = String(Math.round(amount));
    const groups = [];
    for (let end = wholeRupiah.length; end > 0; end -= 3) {
        groups.unshift(wholeRupiah.slice(Math.max(0, end - 3), end));
    }
    return "Rp " + groups.join(".");
}

function formatAdminSchedule(dateValue, timeValue) {
    if (!dateValue) return "—";
    const date = new Date(String(dateValue) + "T" + (timeValue || "00:00") + ":00");
    if (Number.isNaN(date.getTime())) {
        return [dateValue, timeValue].filter(Boolean).join(" ");
    }
    return date.toLocaleString(adminLanguage() === "id" ? "id-ID" : "en-US", {
        dateStyle: "medium",
        ...(timeValue ? { timeStyle: "short" } : {})
    });
}

function getAdminStatus(statusValue) {
    const status = String(statusValue || "pending").toLowerCase();
    const labels = {
        pending: { en: "Pending", id: "Menunggu", css: "status-pending", period: "pending" },
        confirmed: { en: "Courier Assigned", id: "Kurir Ditugaskan", css: "status-assigned", period: "active" },
        picked_up: { en: "Pet Picked Up", id: "Hewan Dijemput", css: "status-progress", period: "active" },
        in_transit: { en: "In Transit", id: "Dalam Perjalanan", css: "status-progress", period: "active" },
        completed: { en: "Completed", id: "Selesai", css: "status-completed", period: "completed" },
        cancelled: { en: "Cancelled", id: "Dibatalkan", css: "status-cancelled", period: "cancelled" }
    };
    return labels[status] || {
        en: status.replaceAll("_", " "),
        id: status.replaceAll("_", " "),
        css: "status-pending",
        period: "active"
    };
}

function createAdminOrderDetail(label, value) {
    const wrapper = document.createElement("div");
    const caption = document.createElement("span");
    const detail = document.createElement("strong");
    caption.textContent = label;
    detail.textContent = value || "—";
    wrapper.append(caption, detail);
    return wrapper;
}

function createAdminOrderCard(order) {
    const statusKey = String(order.status_pesanan || "pending").toLowerCase();
    const status = getAdminStatus(statusKey);
    const card = document.createElement("article");
    card.className = "admin-order-card";
    card.dataset.orderId = String(order.id_pesanan);
    card.dataset.status = status.period;

    const top = document.createElement("div");
    top.className = "admin-order-top";

    const titleGroup = document.createElement("div");
    const orderId = document.createElement("span");
    orderId.className = "admin-order-id";
    orderId.textContent = "Booking #" + String(order.id_pesanan);

    const title = document.createElement("h3");
    title.textContent = order.nama_hewan || "Pet";

    const petType = document.createElement("span");
    petType.textContent = order.jenis_hewan ? " · " + order.jenis_hewan : "";
    title.append(petType);

    const subtitle = document.createElement("p");
    subtitle.textContent = (adminLanguage() === "id" ? "Pelanggan: " : "Customer: ")
        + (order.nama_pelanggan || "—")
        + " · " + (order.nama_layanan || "Pet transport");

    titleGroup.append(orderId, title, subtitle);

    const statusBadge = document.createElement("span");
    statusBadge.className = "admin-order-status " + status.css;
    statusBadge.textContent = adminLanguage() === "id" ? status.id : status.en;
    top.append(titleGroup, statusBadge);

    const details = document.createElement("div");
    details.className = "admin-order-info";
    details.append(
        createAdminOrderDetail(adminLanguage() === "id" ? "Penjemputan" : "Pickup", order.lokasi_penjemputan),
        createAdminOrderDetail(adminLanguage() === "id" ? "Tujuan" : "Destination", order.lokasi_tujuan),
        createAdminOrderDetail(adminLanguage() === "id" ? "Jadwal" : "Schedule",
            formatAdminSchedule(order.tanggal_penjemputan, order.waktu_penjemputan)),
        createAdminOrderDetail(adminLanguage() === "id" ? "Kurir" : "Courier", order.nama_kurir || "—"),
        createAdminOrderDetail(adminLanguage() === "id" ? "Harga" : "Price", formatAdminRupiah(order.total_harga))
    );

    card.append(top, details);

    if (!["completed", "cancelled"].includes(statusKey)) {
        const actions = document.createElement("div");
        actions.className = "admin-order-actions";
        const cancelButton = document.createElement("button");
        cancelButton.type = "button";
        cancelButton.className = "btn admin-cancel-button";
        cancelButton.textContent = adminLanguage() === "id" ? "Batalkan pesanan" : "Cancel order";
        cancelButton.addEventListener("click", () => cancelAdminOrder(order.id_pesanan, statusKey, cancelButton));
        actions.append(cancelButton);
        card.append(actions);
    }

    return card;
}

function updateAdminOrderCounts() {
    const pending = liveAdminOrders.filter(order =>
        String(order.status_pesanan).toLowerCase() === "pending"
    ).length;
    const active = liveAdminOrders.filter(order =>
        ["confirmed", "picked_up", "in_transit"].includes(String(order.status_pesanan).toLowerCase())
    ).length;

    document.getElementById("admin-total-orders").textContent = String(liveAdminOrders.length);
    document.getElementById("admin-pending-orders").textContent = String(pending);
    document.getElementById("admin-active-orders").textContent = String(active);
}

function applyAdminOrderFilter() {
    const visibleOrders = liveAdminOrders.filter(order => {
        const period = getAdminStatus(order.status_pesanan).period;
        return selectedAdminFilter === "all" || period === selectedAdminFilter;
    });

    adminOrderList.replaceChildren(...visibleOrders.map(createAdminOrderCard));
    adminEmptyOrders.hidden = visibleOrders.length > 0;
}

async function loadAdminOrders() {
    adminOrdersLoading.hidden = false;
    adminOrdersError.hidden = true;
    adminEmptyOrders.hidden = true;
    adminOrderList.replaceChildren();

    try {
        const response = await fetch("../../public/api/index.php?route=orders", {
            method: "GET",
            credentials: "same-origin",
            cache: "no-store",
            headers: { "Accept": "application/json" }
        });
        const result = await response.json().catch(() => ({}));

        if (response.status === 401) {
            window.location.replace("login.php?reason=auth_required");
            return;
        }
        if (!response.ok || !result.success) {
            throw new Error(result.message || "Could not load orders.");
        }
        if (!Array.isArray(result.data?.orders)) {
            throw new Error("The orders API returned an unexpected response.");
        }

        liveAdminOrders = result.data.orders;
        updateAdminOrderCounts();
        adminOrdersLoading.hidden = true;
        applyAdminOrderFilter();
    } catch (error) {
        adminOrdersLoading.hidden = true;
        adminOrdersError.hidden = false;
        adminOrdersError.textContent = error.message || "Orders could not be loaded.";
    }
}

async function cancelAdminOrder(orderId, currentStatus, button) {
    const isIndonesian = adminLanguage() === "id";
    const started = ["picked_up", "in_transit"].includes(currentStatus);
    const message = isIndonesian
        ? "Batalkan pesanan #" + orderId + " sebagai admin? Pembatalan admin dapat mengesampingkan status pesanan yang belum selesai"
            + (started ? ", termasuk perjalanan yang sudah dimulai." : ".")
            + " Kurir yang ditugaskan akan ditandai tersedia kembali."
        : "Cancel booking #" + orderId + " as an administrator? This override can cancel any unfinished order"
            + (started ? ", including a trip that has already started." : ".")
            + " Any assigned courier will be marked available again. Payments are not automatically refunded.";
    if (!window.confirm(message)) return;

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
            throw new Error(result.message || "The order could not be cancelled.");
        }

        await loadAdminOrders();
    } catch (error) {
        adminOrdersError.hidden = false;
        adminOrdersError.textContent = error.message || "The order could not be cancelled.";
        button.disabled = false;
        button.textContent = isIndonesian ? "Batalkan pesanan" : "Cancel order";
    }
}

adminFilters.forEach(button => {
    button.addEventListener("click", () => {
        adminFilters.forEach(filterButton => {
            const selected = filterButton === button;
            filterButton.classList.toggle("active", selected);
            filterButton.setAttribute("aria-pressed", String(selected));
        });
        selectedAdminFilter = button.dataset.filter || "all";
        applyAdminOrderFilter();
    });
});

// The courier availability table remains a demo until its management workflow is connected.
document.querySelectorAll("[data-courier-row]").forEach(row => {
    const availability = row.querySelector(".courier-availability");
    const button = row.querySelector(".admin-availability-button");
    if (!availability || !button) return;

    button.addEventListener("click", () => {
        const isAvailable = availability.classList.contains("available");
        if (isAvailable) {
            availability.className = "courier-availability off-duty";
            availability.setAttribute("data-en", "Off Duty");
            availability.setAttribute("data-id", "Tidak Bertugas");
            button.setAttribute("data-en", "Set On Duty");
            button.setAttribute("data-id", "Aktifkan");
        } else {
            availability.className = "courier-availability available";
            availability.setAttribute("data-en", "Available");
            availability.setAttribute("data-id", "Tersedia");
            button.setAttribute("data-en", "Set Off Duty");
            button.setAttribute("data-id", "Nonaktifkan");
        }

        availability.textContent = availability.getAttribute(
            adminLanguage() === "en" ? "data-en" : "data-id"
        );
        button.textContent = button.getAttribute(
            adminLanguage() === "en" ? "data-en" : "data-id"
        );
    });
});

loadAdminOrders();
