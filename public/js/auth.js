// PetRide authentication: login and customer registration.
const petRideLanguage = () => localStorage.getItem("petride-language") || "en";

function petRideMessage(element, english, indonesian) {
    if (element) {
        element.textContent = petRideLanguage() === "en" ? english : indonesian;
    }
}

async function petRideReadApiResponse(response) {
    try {
        return await response.json();
    } catch (error) {
        throw new Error("The server returned an invalid response.");
    }
}

// Show a friendly confirmation after a successful registration.
const loginForm = document.getElementById("login-form");
if (loginForm) {
    const loginMessage = document.getElementById("login-message");
    const query = new URLSearchParams(window.location.search);

    if (query.get("registered") === "1") {
        petRideMessage(
            loginMessage,
            "Your account has been created. Please log in.",
            "Akun Anda berhasil dibuat. Silakan masuk."
        );
    }

    loginForm.addEventListener("submit", async function (event) {
        event.preventDefault();

        const submitButton = loginForm.querySelector('button[type="submit"]');
        const email = document.getElementById("email").value.trim();
        const password = document.getElementById("password").value;

        petRideMessage(loginMessage, "Signing in...", "Sedang masuk...");
        if (submitButton) submitButton.disabled = true;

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

            const result = await petRideReadApiResponse(response);

            if (!response.ok || !result.success) {
                const fallback = petRideLanguage() === "en"
                    ? "Login failed. Please check your details."
                    : "Login gagal. Periksa kembali data Anda.";
                if (loginMessage) loginMessage.textContent = result.message || fallback;
                return;
            }

            const role = result.data?.user?.role;
            const dashboardByRole = {
                admin: "admin-dashboard.php",
                courier: "courier-dashboard.php",
                customer: "dashboard.php"
            };
            const destination = dashboardByRole[role];

            if (!destination) {
                petRideMessage(
                    loginMessage,
                    "Your account has an unsupported role. Please contact an administrator.",
                    "Peran akun Anda tidak didukung. Hubungi administrator."
                );
                return;
            }

            petRideMessage(loginMessage, "Login successful. Redirecting...", "Berhasil masuk. Mengalihkan...");
            window.location.assign(destination);
        } catch (error) {
            console.error("PetRide login error:", error);
            petRideMessage(
                loginMessage,
                "Could not connect to PetRide. Make sure the PHP server is running.",
                "Tidak dapat terhubung ke PetRide. Pastikan server PHP sedang berjalan."
            );
        } finally {
            if (submitButton) submitButton.disabled = false;
        }
    });
}

// Create a customer account through the REST API.
const registerForm = document.getElementById("register-form");
if (registerForm) {
    registerForm.addEventListener("submit", async function (event) {
        event.preventDefault();

        const message = document.getElementById("register-message");
        const submitButton = registerForm.querySelector('button[type="submit"]');
        const fullName = document.getElementById("full-name").value.trim();
        const email = document.getElementById("register-email").value.trim();
        const phone = document.getElementById("phone").value.trim();
        const password = document.getElementById("register-password").value;
        const confirmPassword = document.getElementById("confirm-password").value;

        if (password !== confirmPassword) {
            petRideMessage(message, "The passwords do not match.", "Kata sandi tidak cocok.");
            return;
        }

        if (password.length < 8) {
            petRideMessage(message, "Password must be at least 8 characters.", "Kata sandi minimal 8 karakter.");
            return;
        }

        petRideMessage(message, "Creating your account...", "Sedang membuat akun Anda...");
        if (submitButton) submitButton.disabled = true;

        try {
            const response = await fetch("../../public/api/index.php?route=auth/register", {
                method: "POST",
                credentials: "same-origin",
                headers: {
                    "Content-Type": "application/json",
                    "Accept": "application/json"
                },
                body: JSON.stringify({
                    full_name: fullName,
                    email,
                    phone,
                    password,
                    confirm_password: confirmPassword
                })
            });

            const result = await petRideReadApiResponse(response);

            if (!response.ok || !result.success) {
                const fallback = petRideLanguage() === "en"
                    ? "Registration failed. Please try again."
                    : "Pendaftaran gagal. Silakan coba lagi.";
                if (message) message.textContent = result.message || fallback;
                return;
            }

            registerForm.reset();
            petRideMessage(
                message,
                "Account created successfully! Redirecting you to login...",
                "Akun berhasil dibuat! Mengalihkan Anda ke halaman masuk..."
            );
            window.setTimeout(() => {
                window.location.assign("login.php?registered=1");
            }, 900);
        } catch (error) {
            console.error("PetRide registration error:", error);
            petRideMessage(
                message,
                "Could not connect to PetRide. Make sure the PHP server is running.",
                "Tidak dapat terhubung ke PetRide. Pastikan server PHP sedang berjalan."
            );
        } finally {
            if (submitButton) submitButton.disabled = false;
        }
    });
}
