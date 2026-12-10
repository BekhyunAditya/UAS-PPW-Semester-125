// Admin dashboard demo interactions. Changes are temporary only.
const adminFilters = document.querySelectorAll(".admin-filter");
const adminOrderCards = document.querySelectorAll("[data-order]");
const adminEmptyOrders = document.getElementById("admin-empty-orders");

function adminLanguage() {
    return localStorage.getItem("petride-language") || "en";
}

function updateAdminOrderCounts() {
    let pending = 0;
    let active = 0;

    adminOrderCards.forEach((card) => {
        if (card.dataset.status === "pending") pending += 1;
        if (card.dataset.status === "active") active += 1;
    });

    document.getElementById("admin-pending-orders").textContent = pending;
    document.getElementById("admin-active-orders").textContent = active;
}

function filterAdminOrders(filter) {
    let visible = 0;

    adminOrderCards.forEach((card) => {
        const matches =
            filter === "all" ||
            card.dataset.status === filter;

        card.hidden = !matches;
        if (matches) visible += 1;
    });

    adminEmptyOrders.hidden = visible !== 0;
}

adminFilters.forEach((button) => {
    button.addEventListener("click", () => {
        adminFilters.forEach((filterButton) => {
            const selected = filterButton === button;
            filterButton.classList.toggle("active", selected);
            filterButton.setAttribute("aria-pressed", String(selected));
        });

        filterAdminOrders(button.dataset.filter);
    });
});

// Assign the selected courier to a pending sample order.
document.querySelectorAll(".admin-assign-button").forEach((button) => {
    button.addEventListener("click", () => {
        const card = button.closest("[data-order]");
        const select = card.querySelector(".admin-courier-select");
        const message = card.querySelector(".admin-assignment-message");
        const status = card.querySelector(".admin-order-status");
        const courierName = select.value;

        if (!courierName) {
            message.style.color = "#a33b36";
            message.textContent = adminLanguage() === "en"
                ? "Please choose a courier first."
                : "Silakan pilih kurir terlebih dahulu.";
            return;
        }

        card.dataset.status = "active";
        status.className = "admin-order-status status-assigned";
        status.setAttribute("data-en", "Courier Assigned");
        status.setAttribute("data-id", "Kurir Ditugaskan");
        status.textContent = adminLanguage() === "en"
            ? "Courier Assigned"
            : "Kurir Ditugaskan";

        const assignedLabel = adminLanguage() === "en"
            ? "Assigned courier"
            : "Kurir ditugaskan";
        const info = document.createElement("div");
        const label = document.createElement("span");
        const value = document.createElement("strong");
        label.textContent = assignedLabel;
        value.textContent = courierName;
        info.append(label, value);

        const infoGrid = card.querySelector(".admin-order-info");
        const existingCourier = infoGrid.querySelector(".admin-assigned-name");
        if (existingCourier) {
            existingCourier.textContent = courierName;
        } else {
            infoGrid.appendChild(info);
        }

        const assignment = card.querySelector(".admin-assignment");
        assignment.remove();
        message.style.color = "#23734e";
        message.textContent = adminLanguage() === "en"
            ? "Courier assigned successfully (demo only)."
            : "Kurir berhasil ditugaskan (hanya demo).";

        updateAdminOrderCounts();
        const activeFilter = document.querySelector(".admin-filter.active");
        if (activeFilter) filterAdminOrders(activeFilter.dataset.filter);
    });
});

// Toggle a courier's demo availability.
document.querySelectorAll("[data-courier-row]").forEach((row) => {
    const availability = row.querySelector(".courier-availability");
    const button = row.querySelector(".admin-availability-button");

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

updateAdminOrderCounts();
