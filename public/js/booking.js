const bookingForm = document.getElementById("booking-form");
const apiUrl = "../../public/api/index.php?route=";
let customerPets = [];
let availableServices = [];
let pendingBooking = null;

const byId = id => document.getElementById(id);
const language = () => localStorage.getItem("petride-language") || "en";
const setMessage = (element, message, isError = false) => {
    element.textContent = message;
    element.style.color = isError ? "#b42318" : "";
};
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

async function apiRequest(route, options = {}) {
    const response = await fetch(apiUrl + route, {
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
        throw new Error("Please log in again.");
    }
    if (!response.ok || !result.success) {
        throw new Error(result.message || "The request could not be completed.");
    }
    return result.data || {};
}

function populatePets() {
    const select = byId("pet-id");
    select.replaceChildren(new Option("Select your pet", ""));
    customerPets.forEach(pet => {
        const ageLabel = pet.umur !== null && pet.umur !== "" ? pet.umur + " yr" : "";
        const label = [pet.nama_hewan, pet.jenis_hewan, pet.ras, ageLabel].filter(Boolean).join(" · ");
        select.add(new Option(label, pet.id_hewan));
    });
    select.disabled = customerPets.length === 0;
    updateSubmitAvailability();
}

function populateServices() {
    const select = byId("service-id");
    select.replaceChildren(new Option("Select a service", ""));
    availableServices.forEach(service => {
        select.add(new Option(
            service.nama_layanan + " — " + formatRupiah(service.harga),
            service.id_layanan
        ));
    });
    select.disabled = availableServices.length === 0;
    if (availableServices.length === 0) {
        setMessage(byId("booking-message"), "No services are available yet. Please contact the PetRide administrator.", true);
    }
    updateSubmitAvailability();
}

function updateSubmitAvailability() {
    byId("review-booking").disabled =
        customerPets.length === 0 || availableServices.length === 0;
}

function updateServiceSummary() {
    const service = availableServices.find(item =>
        String(item.id_layanan) === byId("service-id").value
    );
    byId("service-description-wrap").hidden = !service;
    if (service) {
        byId("service-description").textContent = service.deskripsi || "";
        byId("service-price").textContent = formatRupiah(service.harga);
    }
}

async function loadBookingOptions() {
    try {
        const [petData, serviceData] = await Promise.all([
            apiRequest("pets"),
            apiRequest("services")
        ]);
        customerPets = Array.isArray(petData.pets) ? petData.pets : [];
        availableServices = Array.isArray(serviceData.services) ? serviceData.services : [];
        populatePets();
        populateServices();
    } catch (error) {
        setMessage(byId("booking-message"), error.message, true);
    }
}

const dateInput = byId("pickup-date");
const now = new Date();
dateInput.min = new Date(now.getTime() - now.getTimezoneOffset() * 60000)
    .toISOString().slice(0, 10);

byId("service-id").addEventListener("change", updateServiceSummary);

byId("quick-add-pet-form").addEventListener("submit", async event => {
    event.preventDefault();
    const message = byId("pet-message");
    const payload = {
        pet_name: byId("new-pet-name").value.trim(),
        pet_type: byId("new-pet-type").value,
        breed: byId("new-pet-breed").value.trim(),
        age: byId("new-pet-age").value === "" ? null : Number(byId("new-pet-age").value),
        notes: byId("new-pet-notes").value.trim()
    };
    const saveButton = byId("save-pet-button");
    saveButton.disabled = true;
    try {
        const result = await apiRequest("pets", {
            method: "POST",
            body: JSON.stringify(payload)
        });
        const petData = await apiRequest("pets");
        customerPets = Array.isArray(petData.pets) ? petData.pets : [];
        populatePets();
        byId("pet-id").value = String(result.pet_id);
        byId("quick-add-pet-form").reset();
        setMessage(message, "Pet saved. You can select it in your booking below.");
    } catch (error) {
        setMessage(message, error.message, true);
    } finally {
        saveButton.disabled = false;
    }
});

bookingForm.addEventListener("submit", event => {
    event.preventDefault();
    if (!bookingForm.reportValidity()) return;

    const pet = customerPets.find(item => String(item.id_hewan) === byId("pet-id").value);
    const service = availableServices.find(item => String(item.id_layanan) === byId("service-id").value);
    if (!pet || !service) {
        setMessage(byId("booking-message"), "Choose a registered pet and an available service.", true);
        return;
    }

    pendingBooking = {
        pet_id: Number(pet.id_hewan),
        service_id: Number(service.id_layanan),
        pickup_location: byId("pickup-location").value.trim(),
        destination: byId("destination").value.trim(),
        pickup_date: byId("pickup-date").value,
        pickup_time: byId("pickup-time").value,
        notes: byId("booking-notes").value.trim()
    };

    byId("summary-pet").textContent = [pet.nama_hewan, pet.jenis_hewan, pet.ras].filter(Boolean).join(" · ");
    byId("summary-service").textContent = service.nama_layanan;
    byId("summary-price").textContent = formatRupiah(service.harga);
    byId("summary-pickup").textContent = pendingBooking.pickup_location;
    byId("summary-destination").textContent = pendingBooking.destination;
    byId("summary-date").textContent = pendingBooking.pickup_date;
    byId("summary-time").textContent = pendingBooking.pickup_time;
    byId("summary-notes").textContent = pendingBooking.notes || "—";

    byId("booking-summary").hidden = false;
    setMessage(byId("booking-message"), "Review your details, then confirm the booking.");
    byId("booking-summary").scrollIntoView({ behavior: "smooth", block: "start" });
});

byId("edit-booking").addEventListener("click", () => {
    byId("booking-summary").hidden = true;
    byId("booking-form").scrollIntoView({ behavior: "smooth", block: "start" });
});

byId("confirm-booking").addEventListener("click", async () => {
    if (!pendingBooking) return;
    const button = byId("confirm-booking");
    const message = byId("submit-message");
    button.disabled = true;
    button.textContent = "Submitting…";
    try {
        const result = await apiRequest("orders", {
            method: "POST",
            body: JSON.stringify(pendingBooking)
        });
        setMessage(message, "Booking submitted successfully! Your booking ID is #" + result.order_id + ".");
        const query = new URLSearchParams({
            booking_created: String(result.order_id),
            booking_user: String(result.customer_id || "")
        });
        window.location.href = "dashboard.php?" + query.toString();
    } catch (error) {
        setMessage(message, error.message, true);
        button.disabled = false;
        button.textContent = "Confirm Booking";
    }
});

loadBookingOptions();
