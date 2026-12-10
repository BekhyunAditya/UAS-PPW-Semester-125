// Shared logout behavior for authenticated PetRide pages.
document.querySelectorAll("[data-logout]").forEach((control) => {
    control.addEventListener("click", async (event) => {
        event.preventDefault();

        if (control.dataset.loggingOut === "true") return;
        control.dataset.loggingOut = "true";
        control.setAttribute("aria-disabled", "true");

        const language = localStorage.getItem("petride-language") || "en";

        try {
            const response = await fetch("../../public/api/index.php?route=auth/logout", {
                method: "POST",
                credentials: "same-origin",
                headers: {
                    "Accept": "application/json"
                }
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || "Logout failed.");
            }

            const destination = control.hasAttribute("data-switch-account")
                ? "login.php?switch=1"
                : "home.php?logged_out=1";
            window.location.replace(destination);
        } catch (error) {
            console.error("PetRide logout error:", error);
            window.alert(language === "en"
                ? "Could not log out. Please check that the PHP server is running and try again."
                : "Tidak dapat keluar. Pastikan server PHP berjalan lalu coba lagi.");
            delete control.dataset.loggingOut;
            control.removeAttribute("aria-disabled");
        }
    });
});
