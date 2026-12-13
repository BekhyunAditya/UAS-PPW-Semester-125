// PetRide authentication: login, registration, and saved account shortcuts.
const petRideLanguage = () => localStorage.getItem("petride-language") || "en";
const PETRIDE_SAVED_ACCOUNTS_KEY = "petride-saved-accounts";

function petRideMessage(element, english, indonesian) {
    if (element) element.textContent = petRideLanguage() === "en" ? english : indonesian;
}

async function petRideReadApiResponse(response) {
    try { return await response.json(); }
    catch (error) { throw new Error("The server returned an invalid response."); }
}

function petRideGetSavedAccounts() {
    try {
        const saved = JSON.parse(localStorage.getItem(PETRIDE_SAVED_ACCOUNTS_KEY) || "[]");
        return Array.isArray(saved)
            ? saved.filter(item => item && typeof item.email === "string").slice(0, 5)
            : [];
    } catch (error) { return []; }
}

function petRideRememberAccount(user) {
    if (!user || !user.email) return;
    const accounts = petRideGetSavedAccounts()
        .filter(item => item.email.toLowerCase() !== user.email.toLowerCase());
    accounts.unshift({ email: user.email, role: user.role || "customer" });
    try {
        localStorage.setItem(PETRIDE_SAVED_ACCOUNTS_KEY, JSON.stringify(accounts.slice(0, 5)));
    } catch (error) {
        console.warn("PetRide could not save this account shortcut.", error);
    }
}

function petRideRenderSavedAccounts(requiredRole = null) {
    const container = document.getElementById("saved-accounts");
    const list = document.getElementById("saved-account-list");
    if (!container || !list) return;
    const accounts = petRideGetSavedAccounts().filter(item => !requiredRole || item.role === requiredRole);
    list.replaceChildren();
    container.hidden = accounts.length === 0;
    accounts.forEach(account => {
        const button = document.createElement("button");
        button.type = "button";
        button.className = "saved-account-choice";
        button.textContent = account.role + " · " + account.email;
        button.addEventListener("click", () => {
            const emailInput = document.getElementById("email");
            if (emailInput) {
                emailInput.value = account.email;
                document.getElementById("password")?.focus();
            }
        });
        list.appendChild(button);
    });
}

const loginForm = document.getElementById("login-form");
if (loginForm) {
    const loginMessage = document.getElementById("login-message");
    const query = new URLSearchParams(window.location.search);

    // Database resets do not clear browser localStorage. Offer a one-time
    // URL flag to remove the saved email/role shortcuts from this browser.
    if (query.get("clear-saved") === "1") {
        localStorage.removeItem(PETRIDE_SAVED_ACCOUNTS_KEY);
    }

    const courierPortalLogin = query.get("role") === "courier";
    petRideRenderSavedAccounts(courierPortalLogin ? "courier" : null);

    const requestedEmail = query.get("email");
    if (requestedEmail && petRideGetSavedAccounts().some(item =>
        item.email.toLowerCase() === requestedEmail.toLowerCase()
        && (!courierPortalLogin || item.role === "courier")
    )) {
        document.getElementById("email").value = requestedEmail;
        document.getElementById("password")?.focus();
    }
    if (query.get("new") === "1") {
        document.getElementById("email").value = "";
        document.getElementById("email").focus();
    }

    if (query.get("registered") === "1") {
        if (query.get("role") === "courier") {
            petRideMessage(loginMessage, "Your courier account has been created. Please log in.", "Akun kurir Anda berhasil dibuat. Silakan masuk.");
        } else {
            petRideMessage(loginMessage, "Your account has been created. Please log in.", "Akun Anda berhasil dibuat. Silakan masuk.");
        }
    }
    if (query.get("switch") === "1") {
        petRideMessage(
            loginMessage,
            "Choose a saved account or enter another email to switch accounts.",
            "Pilih akun tersimpan atau masukkan email lain untuk berganti akun."
        );
    }

    loginForm.addEventListener("submit", async function (event) {
        event.preventDefault();
        const submitButton = loginForm.querySelector('button[type="submit"]');
        const email = document.getElementById("email").value.trim();
        const password = document.getElementById("password").value;
        const rememberMe = document.getElementById("remember-me")?.checked || false;
        petRideMessage(loginMessage, "Signing in...", "Sedang masuk...");
        if (submitButton) submitButton.disabled = true;

        try {
            const response = await fetch("../../public/api/index.php?route=auth/login", {
                method: "POST",
                credentials: "same-origin",
                headers: { "Content-Type": "application/json", "Accept": "application/json" },
                body: JSON.stringify({
                    email,
                    password,
                    remember_me: rememberMe,
                    expected_role: query.get("role") === "courier" ? "courier" : undefined
                })
            });
            const result = await petRideReadApiResponse(response);
            if (!response.ok || !result.success) {
                const fallback = petRideLanguage() === "en"
                    ? "Login failed. Please check your details."
                    : "Login gagal. Periksa kembali data Anda.";
                if (loginMessage) loginMessage.textContent = result.message || fallback;
                return;
            }

            const user = result.data?.user;
            const dashboardByRole = {
                admin: "admin-dashboard.php",
                courier: "courier-dashboard.php",
                customer: "dashboard.php"
            };
            const destination = dashboardByRole[user?.role];
            if (!destination) {
                petRideMessage(
                    loginMessage,
                    "Your account has an unsupported role. Please contact an administrator.",
                    "Peran akun Anda tidak didukung. Hubungi administrator."
                );
                return;
            }
            petRideRememberAccount(user);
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
                headers: { "Content-Type": "application/json", "Accept": "application/json" },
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
            window.setTimeout(() => window.location.assign("login.php?registered=1"), 900);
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

const courierRegisterForm = document.getElementById("courier-register-form");
if (courierRegisterForm) {
    courierRegisterForm.addEventListener("submit", async function (event) {
        event.preventDefault();
        const message = document.getElementById("courier-register-message");
        const submitButton = courierRegisterForm.querySelector('button[type="submit"]');
        const fullName = document.getElementById("courier-full-name").value.trim();
        const email = document.getElementById("courier-register-email").value.trim();
        const phone = document.getElementById("courier-phone").value.trim();
        const password = document.getElementById("courier-register-password").value;
        const confirmPassword = document.getElementById("courier-confirm-password").value;

        if (password !== confirmPassword) {
            petRideMessage(message, "The passwords do not match.", "Kata sandi tidak cocok.");
            return;
        }
        if (password.length < 8) {
            petRideMessage(message, "Password must be at least 8 characters.", "Kata sandi minimal 8 karakter.");
            return;
        }

        petRideMessage(message, "Creating your courier account...", "Sedang membuat akun kurir...");
        if (submitButton) submitButton.disabled = true;

        try {
            const response = await fetch("../../public/api/index.php?route=auth/register-courier", {
                method: "POST",
                credentials: "same-origin",
                headers: { "Content-Type": "application/json", "Accept": "application/json" },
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
                if (message) message.textContent = result.message || (
                    petRideLanguage() === "en"
                        ? "Courier registration failed. Please try again."
                        : "Pendaftaran kurir gagal. Silakan coba lagi."
                );
                return;
            }

            // A visitor may have opened courier signup while another account
            // was active. Clear that session before opening the courier login.
            const logoutResponse = await fetch("../../public/api/index.php?route=auth/logout", {
                method: "POST",
                credentials: "same-origin",
                headers: { "Accept": "application/json" }
            });
            const logoutResult = await petRideReadApiResponse(logoutResponse);
            if (!logoutResponse.ok || !logoutResult.success) {
                throw new Error("Courier account created, but the current account could not be signed out. Please sign out and log in as a courier.");
            }

            window.location.assign("login.php?role=courier&registered=1");
        } catch (error) {
            console.error("PetRide courier registration error:", error);
            petRideMessage(
                message,
                error.message || "Could not connect to PetRide. Make sure the PHP server is running.",
                "Tidak dapat terhubung ke PetRide. Pastikan server PHP sedang berjalan."
            );
        } finally {
            if (submitButton) submitButton.disabled = false;
        }
    });
}
