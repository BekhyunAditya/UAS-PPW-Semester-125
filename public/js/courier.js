// Courier dashboard interactions. Changes are temporary demo data only.
const courierCards = document.querySelectorAll("[data-task]");
const courierFilters = document.querySelectorAll(".courier-filter");
const courierEmptyState = document.getElementById("courier-empty-state");

const taskStages = [
    {
        status: "assigned",
        english: "Assigned",
        indonesian: "Ditugaskan",
        buttonEnglish: "Start Pickup",
        buttonIndonesian: "Mulai Penjemputan",
        className: "status-assigned"
    },
    {
        status: "in-progress",
        english: "Heading to Pickup",
        indonesian: "Menuju Penjemputan",
        buttonEnglish: "Confirm Pet Picked Up",
        buttonIndonesian: "Konfirmasi Hewan Dijemput",
        className: "status-progress"
    },
    {
        status: "in-progress",
        english: "Pet Picked Up",
        indonesian: "Hewan Dijemput",
        buttonEnglish: "Start Delivery",
        buttonIndonesian: "Mulai Pengantaran",
        className: "status-progress"
    },
    {
        status: "in-progress",
        english: "On the Way",
        indonesian: "Dalam Perjalanan",
        buttonEnglish: "Mark as Delivered",
        buttonIndonesian: "Tandai Telah Diantar",
        className: "status-progress"
    },
    {
        status: "completed",
        english: "Delivered",
        indonesian: "Telah Diantar",
        buttonEnglish: "Task Completed",
        buttonIndonesian: "Tugas Selesai",
        className: "status-completed"
    }
];

function currentLanguage() {
    return localStorage.getItem("petride-language") || "en";
}

function updateCourierCounts() {
    let assigned = 0;
    let inProgress = 0;
    let completed = 0;

    courierCards.forEach((card) => {
        if (card.dataset.status === "assigned") assigned += 1;
        if (card.dataset.status === "in-progress") inProgress += 1;
        if (card.dataset.status === "completed") completed += 1;
    });

    document.getElementById("assigned-count").textContent = assigned;
    document.getElementById("progress-count").textContent = inProgress;
    document.getElementById("completed-count").textContent = completed;
}

function applyCourierFilter(filter) {
    let visibleCount = 0;

    courierCards.forEach((card) => {
        const shouldShow = filter === "all" || card.dataset.status === filter;
        card.hidden = !shouldShow;
        if (shouldShow) visibleCount += 1;
    });

    courierEmptyState.hidden = visibleCount !== 0;
}

courierFilters.forEach((button) => {
    button.addEventListener("click", () => {
        courierFilters.forEach((filterButton) => {
            const selected = filterButton === button;
            filterButton.classList.toggle("active", selected);
            filterButton.setAttribute("aria-pressed", String(selected));
        });

        applyCourierFilter(button.dataset.filter);
    });
});

courierCards.forEach((card) => {
    const detailButton = card.querySelector(".courier-detail-toggle");
    const details = card.querySelector(".courier-task-details");
    const nextButton = card.querySelector(".courier-next-step");
    const statusLabel = card.querySelector(".courier-task-status");

    detailButton.addEventListener("click", () => {
        const isExpanded = detailButton.getAttribute("aria-expanded") === "true";
        detailButton.setAttribute("aria-expanded", String(!isExpanded));
        details.hidden = isExpanded;

        const language = currentLanguage();
        const labels = isExpanded
            ? { en: "View Details", id: "Lihat Detail" }
            : { en: "Hide Details", id: "Sembunyikan Detail" };

        detailButton.setAttribute("data-en", labels.en);
        detailButton.setAttribute("data-id", labels.id);
        detailButton.textContent = labels[language];
    });

    if (nextButton) {
        nextButton.addEventListener("click", () => {
            const nextStep = Number(card.dataset.step) + 1;
            const stage = taskStages[nextStep];

            if (!stage) return;

            card.dataset.step = nextStep;
            card.dataset.status = stage.status;

            statusLabel.className = "courier-task-status " + stage.className;
            statusLabel.setAttribute("data-en", stage.english);
            statusLabel.setAttribute("data-id", stage.indonesian);
            statusLabel.textContent = stage[currentLanguage() === "en" ? "english" : "indonesian"];

            if (nextStep === 4) {
                nextButton.disabled = true;
                nextButton.className = "courier-completed-button";
                nextButton.setAttribute("data-en", stage.buttonEnglish);
                nextButton.setAttribute("data-id", stage.buttonIndonesian);
                nextButton.textContent = stage[currentLanguage() === "en" ? "buttonEnglish" : "buttonIndonesian"];
            } else {
                nextButton.setAttribute("data-en", stage.buttonEnglish);
                nextButton.setAttribute("data-id", stage.buttonIndonesian);
                nextButton.textContent = stage[currentLanguage() === "en" ? "buttonEnglish" : "buttonIndonesian"];
            }

            updateCourierCounts();
        });
    }
});

updateCourierCounts();
