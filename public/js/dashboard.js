// Filter the sample bookings shown on the customer dashboard.
const bookingFilterButtons = document.querySelectorAll(".booking-filter");
const dashboardBookingCards = document.querySelectorAll(".dashboard-booking-card");
const emptyBookingsMessage = document.getElementById("empty-bookings");

bookingFilterButtons.forEach((button) => {
    button.addEventListener("click", () => {
        const selectedFilter = button.dataset.filter;
        let visibleCount = 0;

        bookingFilterButtons.forEach((filterButton) => {
            const isSelected = filterButton === button;
            filterButton.classList.toggle("active", isSelected);
            filterButton.setAttribute("aria-pressed", String(isSelected));
        });

        dashboardBookingCards.forEach((card) => {
            const shouldShow =
                selectedFilter === "all" ||
                card.dataset.period === selectedFilter;

            card.hidden = !shouldShow;

            if (shouldShow) {
                visibleCount += 1;
            }
        });

        emptyBookingsMessage.hidden = visibleCount !== 0;
    });
});
