(() => {
    "use strict";

    const apiBase = "../../public/api/index.php?route=";

    async function sendRequest(route, method, body = null) {
        const options = {
            method,
            credentials: "same-origin",
            headers: {}
        };

        if (body !== null) {
            options.headers["Content-Type"] = "application/json";
            options.body = JSON.stringify(body);
        }

        const response = await fetch(apiBase + route, options);
        let result;

        try {
            result = await response.json();
        } catch {
            throw new Error("The server returned an unreadable response.");
        }

        if (!response.ok || !result.success) {
            throw new Error(result.message || "The request could not be completed.");
        }

        return result;
    }

    const serviceForm = document.getElementById("service-form");

    if (serviceForm) {
        const idInput = document.getElementById("service-id");
        const nameInput = document.getElementById("service-name");
        const descriptionInput = document.getElementById("service-description");
        const priceInput = document.getElementById("service-price");
        const submitButton = document.getElementById("service-submit");
        const resetButton = document.getElementById("service-reset");
        const message = document.getElementById("service-form-message");

        function showServiceMessage(text, isError = false) {
            message.textContent = text;
            message.classList.toggle("is-error", isError);
            message.classList.toggle("is-success", !isError && text !== "");
        }

        function resetServiceForm() {
            serviceForm.reset();
            idInput.value = "";
            submitButton.textContent = "Add service";
            resetButton.hidden = true;
            showServiceMessage("");
            document.getElementById("service-manager-title").textContent = "Add a service";
        }

        resetButton.addEventListener("click", resetServiceForm);

        document.querySelectorAll("[data-service-edit]").forEach((button) => {
            button.addEventListener("click", () => {
                idInput.value = button.dataset.id || "";
                nameInput.value = button.dataset.name || "";
                descriptionInput.value = button.dataset.description || "";
                priceInput.value = button.dataset.price || "";
                submitButton.textContent = "Save changes";
                resetButton.hidden = false;
                document.getElementById("service-manager-title").textContent = "Edit service";
                showServiceMessage("Editing service #" + idInput.value);
                serviceForm.scrollIntoView({ behavior: "smooth", block: "center" });
                nameInput.focus();
            });
        });

        serviceForm.addEventListener("submit", async (event) => {
            event.preventDefault();

            const serviceId = idInput.value.trim();
            const payload = {
                name: nameInput.value.trim(),
                description: descriptionInput.value.trim(),
                price: priceInput.value
            };

            if (!payload.name || payload.price === "" || !Number.isFinite(Number(payload.price)) || Number(payload.price) < 0) {
                showServiceMessage("Enter a service name and a valid non-negative price.", true);
                return;
            }

            submitButton.disabled = true;
            resetButton.disabled = true;
            showServiceMessage(serviceId ? "Saving service changes..." : "Adding service...");

            try {
                await sendRequest(
                    serviceId ? "services/" + encodeURIComponent(serviceId) : "services",
                    serviceId ? "PUT" : "POST",
                    payload
                );
                showServiceMessage(serviceId ? "Service updated." : "Service added.");
                window.location.reload();
            } catch (error) {
                showServiceMessage(error.message, true);
            } finally {
                submitButton.disabled = false;
                resetButton.disabled = false;
            }
        });
    }

    document.querySelectorAll("[data-record-delete]").forEach((button) => {
        button.addEventListener("click", async () => {
            const table = button.dataset.table;
            const id = button.dataset.recordId;
            const label = button.dataset.recordLabel || ("record #" + id);

            const warnings = {
                users: " This also removes the account's linked pets and courier profile. Accounts tied to booking history are protected.",
                hewan: " Pets used by existing bookings are protected.",
                kurir: " This removes only the courier profile; the linked user account remains.",
                layanan: " Services used by existing bookings are protected."
            };
            const prompt = "Delete " + label + " from " + table + "?"
                + (warnings[table] || " This action cannot be undone.");

            if (!window.confirm(prompt)) {
                return;
            }

            button.disabled = true;
            const originalText = button.textContent;
            button.textContent = "Deleting...";

            try {
                await sendRequest(
                    "database/" + encodeURIComponent(table) + "/" + encodeURIComponent(id),
                    "DELETE"
                );
                window.location.reload();
            } catch (error) {
                window.alert(error.message);
                button.disabled = false;
                button.textContent = originalText;
            }
        });
    });
})();
