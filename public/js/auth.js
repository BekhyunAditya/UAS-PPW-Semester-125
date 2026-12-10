// Login form: send credentials to the PetRide REST API.
const loginForm = document.getElementById("login-form");

if (loginForm) {
    loginForm.addEventListener("submit", async function (event) {
        event.preventDefault();

        const message = document.getElementById("login-message");
        const submitButton = loginForm.querySelector('button[type="submit"]');
        const language = localStorage.getItem("petride-language") || "en";
        const email = document.getElementById("email").value.trim();
        const password = document.getElementById("password").value;

        message.textContent = language === "en"
            ? "Signing in..."
            : "Sedang masuk...";

        if (submitButton) {
            submitButton.disabled = true;
        }

        try {
            const response = await fetch("../../public/api/index.php?route=auth/login", {
                method: "POST",
                credentials: "same-origin",
                headers: {
                    "Content-Type": "application/json",
                    "Accept": "application/json"
                },
                body: JSON.stringify({ email, password })
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                message.textContent = result.message || (
                    language === "en"
                        ? "Login failed. Please check your details."
                        : "Login gagal. Periksa kembali data Anda."
                );
                return;
            }

            const role = result.data?.user?.role;

            message.textContent = language === "en"
                ? "Login successful. Redirecting..."
                : "Berhasil masuk. Mengalihkan...";

            // Send each account type to its existing dashboard page.
            const dashboardByRole = {
                admin: "admin-dashboard.php",
                courier: "courier-dashboard.php",
                customer: "dashboard.php"
            };

            const destination = dashboardByRole[role];

            if (!destination) {
                message.textContent = language === "en"
                    ? "Your account has an unsupported role. Please contact an administrator."
                    : "Peran akun Anda tidak didukung. Hubungi administrator.";
                return;
            }

            window.location.href = destination;
        } catch (error) {
            console.error("PetRide login error:", error);
            message.textContent = language === "en"
                ? "Could not connect to PetRide. Make sure the PHP server is running."
                : "Tidak dapat terhubung ke PetRide. Pastikan server PHP sedang berjalan.";
        } finally {
            if (submitButton) {
                submitButton.disabled = false;
            }
        }
    });
}

// Registration form remains a placeholder until the registration integration step.
const registerForm = document.getElementById("register-form");

if (registerForm) {
    registerForm.addEventListener("submit", function (event) {
        event.preventDefault();

        const message = document.getElementById("register-message");
        const language = localStorage.getItem("petride-language") || "en";
        const password = document.getElementById("register-password").value;
        const confirmPassword = document.getElementById("confirm-password").value;

        if (password !== confirmPassword) {
            message.textContent = language === "en"
                ? "The passwords do not match."
                : "Kata sandi tidak cocok.";
            return;
        }

        message.textContent = language === "en"
            ? "Registration is not connected to the backend yet."
            : "Pendaftaran belum terhubung ke backend.";
    });
}
