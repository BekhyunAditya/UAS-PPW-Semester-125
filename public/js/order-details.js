const apiUrl = "../../public/api/index.php?route=orders/mine";
const byId = id => document.getElementById(id);

const statusSteps = [
    { key: "pending", en: "Booking Received", id: "Pesanan Diterima", description: "Your booking has been received and is waiting for review." },
    { key: "confirmed", en: "Courier Assigned", id: "Kurir Ditugaskan", description: "A courier has been assigned to your booking." },
    { key: "picked_up", en: "Pet Picked Up", id: "Hewan Dijemput", description: "Your pet has been picked up by the courier." },
    { key: "in_transit", en: "On the Way", id: "Dalam Perjalanan", description: "Your pet is on the way to the destination." },
    { key: "completed", en: "Delivered", id: "Selesai", description: "This booking has been completed." }
];

function showError(message) {
    byId("tracking-loading").hidden = true;
    byId("tracking-error").hidden = false;
    byId("tracking-error").textContent = message;
}

function formatDate(dateValue, timeValue) {
    if (!dateValue) return "—";
    const date = new Date(dateValue + "T" + (timeValue || "00:00") + ":00");
    if (Number.isNaN(date.getTime())) return [dateValue, timeValue].filter(Boolean).join(" ");
    return date.toLocaleString(
        localStorage.getItem("petride-language") === "id" ? "id-ID" : "en-US",
        { dateStyle: "medium", timeStyle: timeValue ? "short" : undefined }
    );
}

function formatPrice(value) {
    const amount = Number(value);
    if (!Number.isFinite(amount)) return "—";

    const wholeRupiah = String(Math.round(amount));
    const groups = [];
    for (let end = wholeRupiah.length; end > 0; end -= 3) {
        groups.unshift(wholeRupiah.slice(Math.max(0, end - 3), end));
    }

    return "Rp " + groups.join(".");
}

function renderTimeline(status) {
    const timeline = byId("tracking-timeline");
    timeline.replaceChildren();

    if (status === "cancelled") {
        const item = document.createElement("li");
        item.className = "timeline-step current";
        const marker = document.createElement("span");
        marker.className = "timeline-marker";
        marker.textContent = "!";
        const body = document.createElement("div");
        const title = document.createElement("strong");
        title.textContent = "Booking Cancelled";
        const description = document.createElement("p");
        description.textContent = "This booking has been cancelled.";
        body.append(title, description);
        item.append(marker, body);
        timeline.append(item);
        return;
    }

    const currentIndex = Math.max(0, statusSteps.findIndex(step => step.key === status));
    statusSteps.forEach((step, index) => {
        const item = document.createElement("li");
        item.className = "timeline-step " + (
            index < currentIndex ? "completed" :
            index === currentIndex ? "current" : "upcoming"
        );
        const marker = document.createElement("span");
        marker.className = "timeline-marker";
        marker.textContent = index < currentIndex ? "✓" : String(index + 1);
        const body = document.createElement("div");
        const title = document.createElement("strong");
        title.textContent = localStorage.getItem("petride-language") === "id" ? step.id : step.en;
        const description = document.createElement("p");
        description.textContent = step.description;
        body.append(title, description);
        item.append(marker, body);
        timeline.append(item);
    });
}

async function loadOrderDetails() {
    const orderId = new URLSearchParams(window.location.search).get("order_id");
    if (!orderId || !/^\\d+$/.test(orderId)) {
        showError("Choose a booking from your customer dashboard to view its details.");
        return;
    }

    try {
        const response = await fetch(apiUrl, {
            credentials: "same-origin",
            cache: "no-store",
            headers: { Accept: "application/json" }
        });
        const result = await response.json();
        if (response.status === 401) {
            window.location.replace("login.php?reason=auth_required");
            return;
        }
        if (!response.ok || !result.success) {
            throw new Error(result.message || "Your booking could not be loaded.");
        }

        const orders = Array.isArray(result.data?.orders) ? result.data.orders : [];
        const order = orders.find(item => String(item.id_pesanan) === orderId);
        if (!order) {
            showError("That booking could not be found in your account.");
            return;
        }

        const status = String(order.status_pesanan || "pending").toLowerCase();
        byId("tracking-order-id").textContent = "#" + order.id_pesanan;
        byId("tracking-pet-name").textContent = order.nama_hewan || "Pet";
        byId("tracking-pet-service").textContent = [order.jenis_hewan, order.nama_layanan].filter(Boolean).join(" · ");
        byId("tracking-status").textContent = status.replaceAll("_", " ");
        byId("tracking-pickup").textContent = order.lokasi_penjemputan || "—";
        byId("tracking-destination").textContent = order.lokasi_tujuan || "—";
        byId("tracking-schedule").textContent = formatDate(order.tanggal_penjemputan, order.waktu_penjemputan);
        byId("tracking-service").textContent = order.nama_layanan || "—";
        byId("tracking-price").textContent = formatPrice(order.total_harga);
        byId("tracking-notes").textContent = order.catatan_pesanan || "—";
        byId("tracking-courier").textContent = order.nama_kurir || "Not assigned yet";
        byId("tracking-courier-note").textContent = order.nama_kurir
            ? "Your courier has been assigned to this booking."
            : "A courier has not been assigned yet. Please check back later.";
        byId("tracking-progress-description").textContent = status === "cancelled"
            ? "This booking is cancelled."
            : "The timeline reflects the current booking status.";
        renderTimeline(status);

        byId("tracking-loading").hidden = true;
        byId("tracking-content").hidden = false;
    } catch (error) {
        showError(error.message || "Your booking could not be loaded.");
    }
}

loadOrderDetails();
