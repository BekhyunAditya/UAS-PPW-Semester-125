// Frontend booking preview only. This does not save or submit a booking.
const bookingForm = document.getElementById("booking-form");

if (bookingForm) {
    const bookingSummary = document.getElementById("booking-summary");
    const bookingMessage = document.getElementById("booking-message");
    const editBookingButton = document.getElementById("edit-booking");

    // Prevent customers from selecting a date in the past.
    const pickupDate = document.getElementById("pickup-date");
    const today = new Date();
    const localToday = new Date(
        today.getTime() - today.getTimezoneOffset() * 60000
    ).toISOString().split("T")[0];

    pickupDate.min = localToday;

    bookingForm.addEventListener("submit", function (event) {
        event.preventDefault();

        const language = localStorage.getItem("petride-language") || "en";
        const petType = document.getElementById("pet-type");
        const serviceType = document.getElementById("service-type");
        const breed = document.getElementById("pet-breed").value.trim();
        const notes = document.getElementById("booking-notes").value.trim();

        document.getElementById("summary-pet").textContent =
            document.getElementById("pet-name").value.trim();

        document.getElementById("summary-type").textContent =
            petType.options[petType.selectedIndex].textContent;

        document.getElementById("summary-breed").textContent =
            breed || (language === "en" ? "Not provided" : "Tidak diisi");

        document.getElementById("summary-service").textContent =
            serviceType.options[serviceType.selectedIndex].textContent;

        document.getElementById("summary-pickup").textContent =
            document.getElementById("pickup-address").value.trim();

        document.getElementById("summary-destination").textContent =
            document.getElementById("destination-address").value.trim();

        document.getElementById("summary-date").textContent = pickupDate.value;
        document.getElementById("summary-time").textContent =
            document.getElementById("pickup-time").value;

        document.getElementById("summary-notes").textContent =
            notes || (language === "en" ? "None" : "Tidak ada");

        bookingSummary.hidden = false;
        bookingMessage.textContent = language === "en"
            ? "Your booking preview is ready below."
            : "Pratinjau pesanan Anda sudah siap di bawah.";

        bookingSummary.scrollIntoView({ behavior: "smooth", block: "start" });
    });

    editBookingButton.addEventListener("click", function () {
        bookingSummary.hidden = true;
        bookingMessage.textContent = "";
        bookingForm.scrollIntoView({ behavior: "smooth", block: "start" });
    });
}
