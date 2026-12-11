// Live courier workspace: assigned orders, delivery progress, and availability.
(() => {
    "use strict";

    const apiBase = "../../public/api/index.php?route=";
    const taskList = document.getElementById("courier-task-list");
    const loadingMessage = document.getElementById("courier-tasks-loading");
    const errorMessage = document.getElementById("courier-tasks-error");
    const emptyMessage = document.getElementById("courier-empty-state");
    const filterButtons = document.querySelectorAll(".courier-filter");
    const availabilitySelect = document.getElementById("courier-availability");
    const availabilityMessage = document.getElementById("courier-availability-message");

    let courierProfile = null;
    let assignedOrders = [];
    let selectedFilter = "all";

    const language = () => localStorage.getItem("petride-language") || "en";
    const isIndonesian = () => language() === "id";

    async function request(route, options = {}) {
        const response = await fetch(apiBase + route, {
            credentials: "same-origin",
            cache: "no-store",
            ...options,
            headers: {
                Accept: "application/json",
                ...(options.body ? { "Content-Type": "application/json" } : {}),
                ...(options.headers || {})
            }
        });

        const result = await response.json().catch(() => ({}));
        if (response.status === 401) {
            window.location.replace("login.php?reason=auth_required");
            throw new Error("Please sign in again.");
        }
        if (!response.ok || !result.success) {
            throw new Error(result.message || "The request could not be completed.");
        }
        return result.data || {};
    }

    function statusInfo(statusValue) {
        const status = String(statusValue || "confirmed").toLowerCase();
        const values = {
            confirmed: {
                period: "assigned", css: "status-assigned",
                en: "Assigned", id: "Ditugaskan"
            },
            picked_up: {
                period: "in-progress", css: "status-progress",
                en: "Pet Picked Up", id: "Hewan Dijemput"
            },
            in_transit: {
                period: "in-progress", css: "status-progress",
                en: "In Transit", id: "Dalam Perjalanan"
            },
            completed: {
                period: "completed", css: "status-completed",
                en: "Completed", id: "Selesai"
            },
            cancelled: {
                period: "cancelled", css: "status-cancelled",
                en: "Cancelled", id: "Dibatalkan"
            }
        };
        return values[status] || {
            period: "assigned", css: "status-assigned",
            en: status.replaceAll("_", " "), id: status.replaceAll("_", " ")
        };
    }

    function statusAction(status) {
        const actions = {
            confirmed: { next: "picked_up", en: "Confirm Pet Picked Up", id: "Konfirmasi Hewan Dijemput" },
            picked_up: { next: "in_transit", en: "Start Delivery", id: "Mulai Pengantaran" },
            in_transit: { next: "completed", en: "Mark as Delivered", id: "Tandai Telah Diantar" }
        };
        return actions[status] || null;
    }

    function formatSchedule(dateValue, timeValue) {
        if (!dateValue) return "—";
        const date = new Date(String(dateValue) + "T" + (timeValue || "00:00") + ":00");
        if (Number.isNaN(date.getTime())) {
            return [dateValue, timeValue].filter(Boolean).join(" ");
        }
        return date.toLocaleString(isIndonesian() ? "id-ID" : "en-US", {
            dateStyle: "medium",
            ...(timeValue ? { timeStyle: "short" } : {})
        });
    }

    function createRoutePoint(label, value, markerClass) {
        const point = document.createElement("div");
        point.className = "route-point";

        const marker = document.createElement("span");
        marker.className = "route-marker " + markerClass;

        const body = document.createElement("div");
        const caption = document.createElement("span");
        caption.textContent = label;
        const detail = document.createElement("strong");
        detail.textContent = value || "—";

        body.append(caption, detail);
        point.append(marker, body);
        return point;
    }

    function createMetaItem(icon, value) {
        const item = document.createElement("span");
        item.textContent = icon + " ";
        const strong = document.createElement("strong");
        strong.textContent = value || "—";
        item.append(strong);
        return item;
    }

    function createDetail(label, value) {
        const wrapper = document.createElement("div");
        const caption = document.createElement("span");
        caption.textContent = label;
        const detail = document.createElement("strong");
        detail.textContent = value || "—";
        wrapper.append(caption, detail);
        return wrapper;
    }

    function createTaskCard(order) {
        const orderId = Number(order.id_pesanan);
        const orderStatus = String(order.status_pesanan || "confirmed").toLowerCase();
        const state = statusInfo(orderStatus);
        const card = document.createElement("article");
        card.className = "courier-task-card";
        card.dataset.task = "";
        card.dataset.orderId = String(orderId);
        card.dataset.status = state.period;

        const header = document.createElement("div");
        header.className = "courier-task-header";

        const avatar = document.createElement("div");
        avatar.className = "courier-pet-avatar";
        const petType = String(order.jenis_hewan || "").toLowerCase();
        avatar.textContent = petType.includes("cat") || petType.includes("kucing") ? "🐱"
            : petType.includes("dog") || petType.includes("anjing") ? "🐶"
            : petType.includes("rabbit") || petType.includes("kelinci") ? "🐰"
            : petType.includes("bird") || petType.includes("burung") ? "🐦" : "🐾";

        const name = document.createElement("div");
        name.className = "courier-task-name";
        const title = document.createElement("h3");
        title.textContent = order.nama_hewan || "Pet";
        const id = document.createElement("span");
        id.className = "courier-task-id";
        id.textContent = "Booking #" + orderId;
        title.append(id);
        const subtitle = document.createElement("p");
        subtitle.textContent = [order.jenis_hewan, order.nama_layanan].filter(Boolean).join(" · ");
        name.append(title, subtitle);

        const badge = document.createElement("span");
        badge.className = "courier-task-status " + state.css;
        badge.textContent = isIndonesian() ? state.id : state.en;
        header.append(avatar, name, badge);

        const route = document.createElement("div");
        route.className = "courier-route";
        route.append(
            createRoutePoint(isIndonesian() ? "PENJEMPUTAN" : "PICKUP", order.lokasi_penjemputan, "pickup-marker")
        );
        const line = document.createElement("div");
        line.className = "route-line";
        route.append(line);
        route.append(
            createRoutePoint(isIndonesian() ? "TUJUAN" : "DESTINATION", order.lokasi_tujuan, "destination-marker")
        );

        const meta = document.createElement("div");
        meta.className = "courier-task-meta";
        meta.append(
            createMetaItem("🕘", formatSchedule(order.tanggal_penjemputan, order.waktu_penjemputan)),
            createMetaItem("👤", (isIndonesian() ? "Pelanggan: " : "Customer: ") + (order.nama_pelanggan || "—"))
        );

        const actions = document.createElement("div");
        actions.className = "courier-task-actions";

        const detailsButton = document.createElement("button");
        detailsButton.type = "button";
        detailsButton.className = "courier-detail-toggle";
        detailsButton.setAttribute("aria-expanded", "false");
        detailsButton.textContent = isIndonesian() ? "Lihat Detail" : "View Details";

        const details = document.createElement("div");
        details.className = "courier-task-details";
        details.hidden = true;
        details.append(
            createDetail(isIndonesian() ? "Telepon Pelanggan" : "Customer Phone", order.telepon_pelanggan),
            createDetail(isIndonesian() ? "Catatan Hewan" : "Pet Care Notes", order.catatan_hewan),
            createDetail(isIndonesian() ? "Catatan Pesanan" : "Booking Notes", order.catatan_pesanan)
        );

        detailsButton.addEventListener("click", () => {
            const expanded = detailsButton.getAttribute("aria-expanded") === "true";
            detailsButton.setAttribute("aria-expanded", String(!expanded));
            details.hidden = expanded;
            detailsButton.textContent = expanded
                ? (isIndonesian() ? "Lihat Detail" : "View Details")
                : (isIndonesian() ? "Sembunyikan Detail" : "Hide Details");
        });

        const action = statusAction(orderStatus);
        if (action) {
            const nextButton = document.createElement("button");
            nextButton.type = "button";
            nextButton.className = "btn btn-primary courier-next-step";
            nextButton.textContent = isIndonesian() ? action.id : action.en;
            nextButton.addEventListener("click", () => updateOrderStatus(orderId, action.next, nextButton));
            actions.append(detailsButton, nextButton);
        } else {
            const completedLabel = document.createElement("span");
            completedLabel.className = "courier-completed-button";
            completedLabel.textContent = isIndonesian()
                ? (orderStatus === "cancelled" ? "Pesanan Dibatalkan" : "Tugas Selesai")
                : (orderStatus === "cancelled" ? "Booking Cancelled" : "Task Completed");
            actions.append(detailsButton, completedLabel);
        }

        card.append(header, route, meta, actions, details);
        return card;
    }

    function updateCourierCounts() {
        const assigned = assignedOrders.filter(order => order.status_pesanan === "confirmed").length;
        const inProgress = assignedOrders.filter(order =>
            ["picked_up", "in_transit"].includes(String(order.status_pesanan).toLowerCase())
        ).length;
        const completed = assignedOrders.filter(order => order.status_pesanan === "completed").length;

        document.getElementById("assigned-count").textContent = String(assigned);
        document.getElementById("progress-count").textContent = String(inProgress);
        document.getElementById("completed-count").textContent = String(completed);
    }

    function applyFilter() {
        const cards = taskList.querySelectorAll("[data-task]");
        let visible = 0;
        cards.forEach(card => {
            const show = selectedFilter === "all" || card.dataset.status === selectedFilter;
            card.hidden = !show;
            if (show) visible += 1;
        });
        emptyMessage.hidden = visible > 0;
    }

    function renderTasks() {
        taskList.replaceChildren(...assignedOrders.map(createTaskCard));
        updateCourierCounts();
        applyFilter();
    }

    function updateAvailabilityMessage(en, id) {
        if (availabilityMessage) {
            availabilityMessage.textContent = isIndonesian() ? id : en;
        }
    }

    function syncAvailability() {
        if (!courierProfile || !availabilitySelect) return;

        const active = assignedOrders.some(order =>
            ["confirmed", "picked_up", "in_transit"].includes(String(order.status_pesanan).toLowerCase())
        );
        const current = courierProfile.status_ketersediaan || "unavailable";
        availabilitySelect.value = active ? "busy" : current;
        availabilitySelect.disabled = active;

        if (active) {
            updateAvailabilityMessage(
                "Your status is Busy while an order is assigned. It will become Available after delivery or cancellation.",
                "Status Anda Sibuk selama ada pesanan yang ditugaskan. Status akan menjadi Tersedia setelah pengantaran atau pembatalan."
            );
        } else {
            updateAvailabilityMessage(
                "Choose whether you are available to receive new assignments.",
                "Pilih apakah Anda tersedia untuk menerima penugasan baru."
            );
        }
    }

    async function loadCourierWorkspace() {
        loadingMessage.hidden = false;
        errorMessage.hidden = true;
        emptyMessage.hidden = true;

        try {
            const [profileData, taskData] = await Promise.all([
                request("courier/me"),
                request("orders/assigned")
            ]);

            if (!profileData.courier) throw new Error("Courier profile was not returned.");
            if (!Array.isArray(taskData.orders)) throw new Error("Assigned orders were not returned.");

            courierProfile = profileData.courier;
            assignedOrders = taskData.orders;
            renderTasks();
            syncAvailability();
            loadingMessage.hidden = true;
        } catch (error) {
            loadingMessage.hidden = true;
            errorMessage.hidden = false;
            errorMessage.textContent = error.message || "Your courier workspace could not be loaded.";
            console.error("PetRide courier workspace error:", error);
        }
    }

    async function updateOrderStatus(orderId, nextStatus, button) {
        const finalStep = nextStatus === "completed";
        if (finalStep && !window.confirm(isIndonesian()
            ? "Tandai pesanan #" + orderId + " sebagai selesai?"
            : "Mark booking #" + orderId + " as completed?")) return;

        button.disabled = true;
        button.textContent = isIndonesian() ? "Menyimpan..." : "Saving...";

        try {
            await request("orders/" + encodeURIComponent(orderId) + "/status", {
                method: "PATCH",
                body: JSON.stringify({ status: nextStatus })
            });
            await loadCourierWorkspace();
        } catch (error) {
            button.disabled = false;
            const action = statusAction(
                assignedOrders.find(order => Number(order.id_pesanan) === orderId)?.status_pesanan
            );
            button.textContent = action
                ? (isIndonesian() ? action.id : action.en)
                : (isIndonesian() ? "Coba Lagi" : "Try Again");
            errorMessage.hidden = false;
            errorMessage.textContent = error.message || "The delivery status could not be saved.";
        }
    }

    filterButtons.forEach(button => {
        button.addEventListener("click", () => {
            filterButtons.forEach(item => {
                const selected = item === button;
                item.classList.toggle("active", selected);
                item.setAttribute("aria-pressed", String(selected));
            });
            selectedFilter = button.dataset.filter || "all";
            applyFilter();
        });
    });

    if (availabilitySelect) {
        availabilitySelect.addEventListener("change", async () => {
            if (!courierProfile) return;
            const courierId = Number(courierProfile.id_kurir);
            const nextStatus = availabilitySelect.value;
            availabilitySelect.disabled = true;
            updateAvailabilityMessage("Saving availability...", "Menyimpan ketersediaan...");

            try {
                await request("couriers/" + encodeURIComponent(courierId) + "/availability", {
                    method: "PATCH",
                    body: JSON.stringify({ status: nextStatus })
                });
                courierProfile.status_ketersediaan = nextStatus;
                syncAvailability();
            } catch (error) {
                syncAvailability();
                updateAvailabilityMessage(
                    error.message || "Availability could not be updated.",
                    error.message || "Ketersediaan tidak dapat diperbarui."
                );
            }
        });
    }

    document.getElementById("language-toggle")?.addEventListener("click", () => {
        renderTasks();
        syncAvailability();
    });

    loadCourierWorkspace();
})();
