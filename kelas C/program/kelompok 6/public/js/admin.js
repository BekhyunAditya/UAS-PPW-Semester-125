// Live administrator workspace for orders, courier assignment, and availability.
(() => {
    "use strict";

    const apiBase = "../../public/api/index.php?route=";
    const adminFilters = document.querySelectorAll(".admin-filter");
    const adminOrderList = document.getElementById("admin-order-list");
    const adminOrdersLoading = document.getElementById("admin-orders-loading");
    const adminOrdersError = document.getElementById("admin-orders-error");
    const adminEmptyOrders = document.getElementById("admin-empty-orders");
    const courierList = document.getElementById("admin-courier-list");
    const couriersLoading = document.getElementById("admin-couriers-loading");
    const couriersError = document.getElementById("admin-couriers-error");
    const customerList = document.getElementById("admin-customer-list");
    const customersLoading = document.getElementById("admin-customers-loading");
    const customersError = document.getElementById("admin-customers-error");
    const emptyCustomers = document.getElementById("admin-empty-customers");
    const paymentList = document.getElementById("admin-payment-list");
    const paymentsLoading = document.getElementById("admin-payments-loading");
    const paymentsError = document.getElementById("admin-payments-error");
    const emptyPayments = document.getElementById("admin-empty-payments");

    let liveAdminOrders = [];
    let liveCouriers = [];
    let liveCustomers = [];
    let livePayments = [];
    let selectedAdminFilter = "all";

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

    function formatAdminRupiah(value) {
        const amount = Number(value);
        if (!Number.isFinite(amount)) return "—";
        const digits = String(Math.round(amount));
        const groups = [];
        for (let end = digits.length; end > 0; end -= 3) {
            groups.unshift(digits.slice(Math.max(0, end - 3), end));
        }
        return "Rp " + groups.join(".");
    }

    function formatSchedule(dateValue, timeValue) {
        if (!dateValue) return "—";
        const date = new Date(String(dateValue) + "T" + (timeValue || "00:00") + ":00");
        if (Number.isNaN(date.getTime())) return [dateValue, timeValue].filter(Boolean).join(" ");
        return date.toLocaleString(isIndonesian() ? "id-ID" : "en-US", {
            dateStyle: "medium",
            ...(timeValue ? { timeStyle: "short" } : {})
        });
    }

    function statusInfo(statusValue) {
        const status = String(statusValue || "pending").toLowerCase();
        const map = {
            pending: { en: "Pending", id: "Menunggu", css: "status-pending", period: "pending" },
            confirmed: { en: "Courier Assigned", id: "Kurir Ditugaskan", css: "status-assigned", period: "active" },
            picked_up: { en: "Pet Picked Up", id: "Hewan Dijemput", css: "status-progress", period: "active" },
            in_transit: { en: "In Transit", id: "Dalam Perjalanan", css: "status-progress", period: "active" },
            completed: { en: "Completed", id: "Selesai", css: "status-completed", period: "completed" },
            cancelled: { en: "Cancelled", id: "Dibatalkan", css: "status-cancelled", period: "cancelled" }
        };
        return map[status] || {
            en: status.replaceAll("_", " "),
            id: status.replaceAll("_", " "),
            css: "status-pending",
            period: "pending"
        };
    }

    function createDetail(label, value) {
        const wrapper = document.createElement("div");
        const caption = document.createElement("span");
        caption.textContent = label;
        const strong = document.createElement("strong");
        strong.textContent = value || "—";
        wrapper.append(caption, strong);
        return wrapper;
    }

    function createAdminOrderCard(order) {
        const orderId = Number(order.id_pesanan);
        const currentStatus = String(order.status_pesanan || "pending").toLowerCase();
        const status = statusInfo(currentStatus);

        const card = document.createElement("article");
        card.className = "admin-order-card";
        card.dataset.orderId = String(orderId);
        card.dataset.status = status.period;

        const top = document.createElement("div");
        top.className = "admin-order-top";
        const titleGroup = document.createElement("div");

        const id = document.createElement("span");
        id.className = "admin-order-id";
        id.textContent = "Booking #" + orderId;

        const title = document.createElement("h3");
        title.textContent = order.nama_hewan || "Pet";
        const petType = document.createElement("span");
        petType.textContent = order.jenis_hewan ? " · " + order.jenis_hewan : "";
        title.append(petType);

        const subtitle = document.createElement("p");
        subtitle.textContent = (isIndonesian() ? "Pelanggan: " : "Customer: ")
            + (order.nama_pelanggan || "—")
            + " · " + (order.nama_layanan || "Pet transport");
        titleGroup.append(id, title, subtitle);

        const badge = document.createElement("span");
        badge.className = "admin-order-status " + status.css;
        badge.textContent = isIndonesian() ? status.id : status.en;
        top.append(titleGroup, badge);

        const details = document.createElement("div");
        details.className = "admin-order-info";
        details.append(
            createDetail(isIndonesian() ? "Penjemputan" : "Pickup", order.lokasi_penjemputan),
            createDetail(isIndonesian() ? "Tujuan" : "Destination", order.lokasi_tujuan),
            createDetail(isIndonesian() ? "Jadwal" : "Schedule", formatSchedule(order.tanggal_penjemputan, order.waktu_penjemputan)),
            createDetail(isIndonesian() ? "Kurir" : "Courier", order.nama_kurir || "—"),
            createDetail(isIndonesian() ? "Harga" : "Price", formatAdminRupiah(order.total_harga))
        );
        card.append(top, details);

        if (currentStatus === "pending") {
            const assignment = document.createElement("div");
            assignment.className = "admin-assignment";

            const label = document.createElement("label");
            label.textContent = isIndonesian() ? "Tugaskan Kurir" : "Assign Courier";

            const select = document.createElement("select");
            select.className = "admin-courier-select";
            const placeholder = document.createElement("option");
            placeholder.value = "";
            placeholder.textContent = isIndonesian() ? "Pilih kurir tersedia" : "Choose an available courier";
            select.append(placeholder);

            const available = liveCouriers.filter(courier => courier.status_ketersediaan === "available");
            available.forEach(courier => {
                const option = document.createElement("option");
                option.value = String(courier.id_kurir);
                option.textContent = courier.nama + (courier.no_telepon ? " · " + courier.no_telepon : "");
                select.append(option);
            });
            select.disabled = available.length === 0;

            const assignButton = document.createElement("button");
            assignButton.type = "button";
            assignButton.className = "btn btn-primary admin-assign-button";
            assignButton.textContent = isIndonesian() ? "Tugaskan" : "Assign";
            assignButton.disabled = available.length === 0;
            assignButton.addEventListener("click", () => assignAdminCourier(orderId, select, assignButton));

            assignment.append(label, select, assignButton);
            card.append(assignment);

            const message = document.createElement("p");
            message.className = "admin-assignment-message";
            message.textContent = available.length === 0
                ? (isIndonesian() ? "Tidak ada kurir yang tersedia saat ini." : "No couriers are currently available.")
                : "";
            card.append(message);
        }

        if (!["completed", "cancelled"].includes(currentStatus)) {
            const actions = document.createElement("div");
            actions.className = "admin-order-actions";
            const cancelButton = document.createElement("button");
            cancelButton.type = "button";
            cancelButton.className = "btn admin-cancel-button";
            cancelButton.textContent = isIndonesian() ? "Batalkan Pesanan" : "Cancel Order";
            cancelButton.addEventListener("click", () => cancelAdminOrder(orderId, currentStatus, cancelButton));
            actions.append(cancelButton);
            card.append(actions);
        }

        return card;
    }

    function updateOrderCounts() {
        const pending = liveAdminOrders.filter(order => order.status_pesanan === "pending").length;
        const active = liveAdminOrders.filter(order =>
            ["confirmed", "picked_up", "in_transit"].includes(String(order.status_pesanan).toLowerCase())
        ).length;

        document.getElementById("admin-total-orders").textContent = String(liveAdminOrders.length);
        document.getElementById("admin-total-customers").textContent = String(liveCustomers.length);
        document.getElementById("admin-pending-orders").textContent = String(pending);
        document.getElementById("admin-active-orders").textContent = String(active);
        document.getElementById("admin-pending-payments").textContent = String(
            livePayments.filter(payment => String(payment.status_pembayaran).toLowerCase() === "pending").length
        );
    }

    function applyOrderFilter() {
        const visibleOrders = liveAdminOrders.filter(order => {
            return selectedAdminFilter === "all"
                || statusInfo(order.status_pesanan).period === selectedAdminFilter;
        });
        adminOrderList.replaceChildren(...visibleOrders.map(createAdminOrderCard));
        adminEmptyOrders.hidden = visibleOrders.length > 0;
    }

    function createCourierRow(courier) {
        const row = document.createElement("tr");
        const activeOrders = liveAdminOrders.filter(order =>
            Number(order.id_kurir) === Number(courier.id_kurir)
            && ["confirmed", "picked_up", "in_transit"].includes(String(order.status_pesanan).toLowerCase())
        );

        const nameCell = document.createElement("td");
        const name = document.createElement("strong");
        name.textContent = courier.nama || "Courier";
        const subtitle = document.createElement("span");
        subtitle.className = "admin-person-subtitle";
        subtitle.textContent = courier.email || ("Courier #" + courier.id_kurir);
        nameCell.append(name, subtitle);

        const countCell = document.createElement("td");
        countCell.textContent = String(activeOrders.length);

        const availabilityCell = document.createElement("td");
        const badge = document.createElement("span");
        const availability = courier.status_ketersediaan || "unavailable";
        badge.className = "courier-availability " + (
            availability === "available" ? "available" :
            availability === "busy" ? "busy" : "off-duty"
        );
        badge.textContent = isIndonesian()
            ? ({ available: "Tersedia", unavailable: "Tidak Bertugas", busy: "Sibuk" }[availability] || availability)
            : ({ available: "Available", unavailable: "Off Duty", busy: "Busy" }[availability] || availability);
        availabilityCell.append(badge);

        const actionCell = document.createElement("td");
        const button = document.createElement("button");
        button.type = "button";
        button.className = "admin-availability-button";
        button.disabled = activeOrders.length > 0;
        if (activeOrders.length > 0) {
            button.textContent = isIndonesian() ? "Sedang Bertugas" : "On Active Task";
        } else {
            const next = availability === "available" ? "unavailable" : "available";
            button.textContent = next === "available"
                ? (isIndonesian() ? "Aktifkan" : "Set Available")
                : (isIndonesian() ? "Nonaktifkan" : "Set Off Duty");
            button.addEventListener("click", () => setAdminCourierAvailability(courier.id_kurir, next, button));
        }
        actionCell.append(button);
        row.append(nameCell, countCell, availabilityCell, actionCell);
        return row;
    }

    function renderCouriers() {
        courierList.replaceChildren();
        if (liveCouriers.length === 0) {
            const row = document.createElement("tr");
            const cell = document.createElement("td");
            cell.colSpan = 4;
            cell.textContent = isIndonesian() ? "Belum ada profil kurir." : "No courier profiles found.";
            row.append(cell);
            courierList.append(row);
            return;
        }
        liveCouriers.forEach(courier => courierList.append(createCourierRow(courier)));
    }

    function createCustomerRow(customer) {
        const row = document.createElement("tr");

        const nameCell = document.createElement("td");
        const name = document.createElement("strong");
        name.textContent = customer.nama || "Customer";
        const id = document.createElement("span");
        id.className = "admin-person-subtitle";
        id.textContent = "Customer #" + String(customer.id_user);
        nameCell.append(name, id);

        const emailCell = document.createElement("td");
        emailCell.textContent = customer.email || "—";

        const phoneCell = document.createElement("td");
        phoneCell.textContent = customer.no_telepon || (isIndonesian() ? "Tidak tersedia" : "Not provided");

        const bookingsCell = document.createElement("td");
        bookingsCell.textContent = String(Number(customer.booking_count) || 0);

        row.append(nameCell, emailCell, phoneCell, bookingsCell);
        return row;
    }

    function renderCustomers() {
        customerList.replaceChildren();
        emptyCustomers.hidden = liveCustomers.length > 0;

        if (liveCustomers.length === 0) {
            return;
        }

        liveCustomers.forEach(customer => customerList.append(createCustomerRow(customer)));
    }

    function paymentStatusInfo(statusValue) {
        const status = String(statusValue || "pending").toLowerCase();
        const map = {
            pending: { en: "Pending", id: "Menunggu", css: "payment-pending" },
            paid: { en: "Paid", id: "Dibayar", css: "payment-paid" },
            failed: { en: "Failed", id: "Gagal", css: "payment-failed" },
            refunded: { en: "Refunded", id: "Dikembalikan", css: "payment-refunded" }
        };
        return map[status] || {
            en: status.replaceAll("_", " "),
            id: status.replaceAll("_", " "),
            css: "payment-pending"
        };
    }

    function createPaymentRow(payment) {
        const row = document.createElement("tr");
        const paymentId = Number(payment.id_pembayaran);
        const currentStatus = String(payment.status_pembayaran || "pending").toLowerCase();

        const idCell = document.createElement("td");
        idCell.textContent = "PAY-" + String(paymentId).padStart(3, "0");

        const bookingCell = document.createElement("td");
        bookingCell.textContent = "#" + String(payment.id_pesanan);

        const customerCell = document.createElement("td");
        customerCell.textContent = payment.nama_pelanggan || "—";

        const methodCell = document.createElement("td");
        methodCell.textContent = payment.metode_pembayaran || "—";

        const amountCell = document.createElement("td");
        amountCell.textContent = formatAdminRupiah(payment.jumlah_pembayaran ?? payment.total_harga);

        const statusCell = document.createElement("td");
        const statusBadge = document.createElement("span");
        const status = paymentStatusInfo(currentStatus);
        statusBadge.className = "payment-status " + status.css;
        statusBadge.textContent = isIndonesian() ? status.id : status.en;
        statusCell.append(statusBadge);

        const actionCell = document.createElement("td");
        const controls = document.createElement("div");
        controls.className = "admin-payment-controls";

        const select = document.createElement("select");
        select.className = "admin-payment-status-select";
        select.setAttribute("aria-label", isIndonesian()
            ? "Ubah status pembayaran"
            : "Change payment status");

        [
            ["pending", "Pending", "Menunggu"],
            ["paid", "Paid", "Dibayar"],
            ["failed", "Failed", "Gagal"],
            ["refunded", "Refunded", "Dikembalikan"]
        ].forEach(([value, english, indonesian]) => {
            const option = document.createElement("option");
            option.value = value;
            option.textContent = isIndonesian() ? indonesian : english;
            select.append(option);
        });
        select.value = currentStatus;

        const updateButton = document.createElement("button");
        updateButton.type = "button";
        updateButton.className = "admin-payment-update-button";
        updateButton.textContent = isIndonesian() ? "Perbarui" : "Update";
        updateButton.disabled = true;
        select.addEventListener("change", () => {
            updateButton.disabled = select.value === currentStatus;
        });
        updateButton.addEventListener("click", () => {
            updatePaymentStatus(paymentId, select, updateButton);
        });

        controls.append(select, updateButton);
        actionCell.append(controls);
        row.append(idCell, bookingCell, customerCell, methodCell, amountCell, statusCell, actionCell);
        return row;
    }

    function renderPayments() {
        paymentList.replaceChildren();
        emptyPayments.hidden = livePayments.length > 0;

        if (livePayments.length === 0) {
            return;
        }

        livePayments.forEach(payment => paymentList.append(createPaymentRow(payment)));
    }

    async function updatePaymentStatus(paymentId, select, button) {
        const nextStatus = select.value;
        button.disabled = true;
        button.textContent = isIndonesian() ? "Menyimpan..." : "Saving...";

        try {
            await request("payments/" + encodeURIComponent(paymentId) + "/status", {
                method: "PATCH",
                body: JSON.stringify({ status: nextStatus })
            });
            await loadAdminWorkspace();
        } catch (error) {
            button.disabled = false;
            button.textContent = isIndonesian() ? "Coba Lagi" : "Try Again";
            paymentsError.hidden = false;
            paymentsError.textContent = error.message || "The payment status could not be updated.";
        }
    }

    async function loadAdminWorkspace() {
        adminOrdersLoading.hidden = false;
        adminOrdersError.hidden = true;
        couriersLoading.hidden = false;
        couriersError.hidden = true;
        paymentsLoading.hidden = false;
        paymentsError.hidden = true;
        customersLoading.hidden = false;
        customersError.hidden = true;

        try {
            const [orderData, courierData, customerData, paymentData] = await Promise.all([
                request("orders"),
                request("couriers"),
                request("customers"),
                request("payments")
            ]);
            if (!Array.isArray(orderData.orders)
                || !Array.isArray(courierData.couriers)
                || !Array.isArray(customerData.customers)
                || !Array.isArray(paymentData.payments)) {
                throw new Error("The API returned an unexpected order, courier, customer, or payment list.");
            }
            liveAdminOrders = orderData.orders;
            liveCouriers = courierData.couriers;
            liveCustomers = customerData.customers;
            livePayments = paymentData.payments;
            updateOrderCounts();
            applyOrderFilter();
            renderCouriers();
            renderCustomers();
            renderPayments();
            adminOrdersLoading.hidden = true;
            couriersLoading.hidden = true;
            customersLoading.hidden = true;
            paymentsLoading.hidden = true;
        } catch (error) {
            adminOrdersLoading.hidden = true;
            couriersLoading.hidden = true;
            customersLoading.hidden = true;
            paymentsLoading.hidden = true;
            adminOrdersError.hidden = false;
            adminOrdersError.textContent = error.message || "Orders could not be loaded.";
            couriersError.hidden = false;
            couriersError.textContent = error.message || "Couriers could not be loaded.";
            customersError.hidden = false;
            customersError.textContent = error.message || "Customers could not be loaded.";
            paymentsError.hidden = false;
            paymentsError.textContent = error.message || "Payments could not be loaded.";
            console.error("PetRide admin workspace error:", error);
        }
    }

    async function assignAdminCourier(orderId, select, button) {
        const courierId = Number(select.value);
        if (!courierId) {
            window.alert(isIndonesian() ? "Pilih kurir terlebih dahulu." : "Choose a courier first.");
            return;
        }
        button.disabled = true;
        button.textContent = isIndonesian() ? "Menugaskan..." : "Assigning...";

        try {
            await request("orders/" + encodeURIComponent(orderId) + "/assign", {
                method: "POST",
                body: JSON.stringify({ courier_id: courierId })
            });
            await loadAdminWorkspace();
        } catch (error) {
            button.disabled = false;
            button.textContent = isIndonesian() ? "Coba Lagi" : "Try Again";
            adminOrdersError.hidden = false;
            adminOrdersError.textContent = error.message || "The courier could not be assigned.";
        }
    }

    async function cancelAdminOrder(orderId, currentStatus, button) {
        const started = ["picked_up", "in_transit"].includes(currentStatus);
        const confirmed = window.confirm(isIndonesian()
            ? "Batalkan pesanan #" + orderId + " sebagai admin? Pembatalan ini dapat menghentikan perjalanan yang belum selesai"
                + (started ? ", termasuk perjalanan yang sudah dimulai." : ".")
                + " Kurir yang ditugaskan akan ditandai tersedia kembali. Pembayaran tidak otomatis dikembalikan."
            : "Cancel booking #" + orderId + " as an administrator? This can stop any unfinished trip"
                + (started ? ", including one that has already started." : ".")
                + " The assigned courier will be marked available again. Payments are not automatically refunded.");
        if (!confirmed) return;

        button.disabled = true;
        button.textContent = isIndonesian() ? "Membatalkan..." : "Cancelling...";
        try {
            await request("orders/" + encodeURIComponent(orderId) + "/status", {
                method: "PATCH",
                body: JSON.stringify({ status: "cancelled" })
            });
            await loadAdminWorkspace();
        } catch (error) {
            button.disabled = false;
            button.textContent = isIndonesian() ? "Batalkan Pesanan" : "Cancel Order";
            adminOrdersError.hidden = false;
            adminOrdersError.textContent = error.message || "The order could not be cancelled.";
        }
    }

    async function setAdminCourierAvailability(courierId, status, button) {
        button.disabled = true;
        try {
            await request("couriers/" + encodeURIComponent(courierId) + "/availability", {
                method: "PATCH",
                body: JSON.stringify({ status })
            });
            await loadAdminWorkspace();
        } catch (error) {
            button.disabled = false;
            window.alert(error.message || "Courier availability could not be updated.");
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
            applyOrderFilter();
        });
    });

    document.getElementById("language-toggle")?.addEventListener("click", () => {
        applyOrderFilter();
        renderCouriers();
        renderCustomers();
        renderPayments();
    });

    loadAdminWorkspace();
})();
