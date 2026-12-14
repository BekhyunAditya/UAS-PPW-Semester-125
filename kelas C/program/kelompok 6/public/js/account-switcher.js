// Shared account switcher for the homepage and main role dashboards.
// Only email and role shortcuts are stored. Passwords are entered per switch and never saved.
(() => {
    const roots = document.querySelectorAll("[data-account-switcher]");
    if (!roots.length) return;

    const storageKey = "petride-saved-accounts";
    const language = () => localStorage.getItem("petride-language") || "en";
    const dashboardByRole = {
        admin: "admin-dashboard.php",
        courier: "courier-dashboard.php",
        customer: "dashboard.php"
    };

    function getSavedAccounts() {
        try {
            const accounts = JSON.parse(localStorage.getItem(storageKey) || "[]");
            return Array.isArray(accounts)
                ? accounts.filter(account =>
                    account
                    && typeof account.email === "string"
                    && account.email.trim()
                    && typeof account.role === "string"
                ).slice(0, 5)
                : [];
        } catch (error) {
            return [];
        }
    }

    function saveCurrentAccount(email, role) {
        if (!email) return;
        const accounts = getSavedAccounts().filter(account =>
            account.email.toLowerCase() !== email.toLowerCase()
        );
        accounts.unshift({ email, role });
        try {
            localStorage.setItem(storageKey, JSON.stringify(accounts.slice(0, 5)));
        } catch (error) {
            console.warn("PetRide could not save this account shortcut.", error);
        }
    }

    function roleLabel(role) {
        const labels = {
            admin: language() === "en" ? "Administrator" : "Administrator",
            courier: language() === "en" ? "Courier" : "Kurir",
            customer: language() === "en" ? "Customer" : "Pelanggan"
        };
        return labels[role] || (language() === "en" ? "Account" : "Akun");
    }

    function buildAccountButton(account, onSelect) {
        const button = document.createElement("button");
        button.type = "button";
        button.className = "account-switcher-choice";

        const email = document.createElement("strong");
        email.textContent = account.email;

        const role = document.createElement("small");
        role.textContent = roleLabel(account.role);

        button.append(email, role);
        button.addEventListener("click", onSelect);
        return button;
    }

    async function readApiResponse(response) {
        try {
            return await response.json();
        } catch (error) {
            throw new Error("The server returned an invalid response.");
        }
    }

    roots.forEach(root => {
        const toggle = root.querySelector("[data-account-toggle]");
        const menu = root.querySelector("[data-account-menu]");
        const list = root.querySelector("[data-account-list]");
        const addButton = root.querySelector("[data-account-add]");
        const signOutButton = root.querySelector("[data-account-signout]");
        const loginPanel = root.querySelector("[data-account-login]");
        const loginForm = root.querySelector("[data-account-login-form]");
        const loginEmail = root.querySelector("[data-account-login-email]");
        const passwordInput = root.querySelector("[data-account-login-password]");
        const rememberInput = root.querySelector("[data-account-login-remember]");
        const loginMessage = root.querySelector("[data-account-login-message]");
        const cancelLoginButton = root.querySelector("[data-account-login-cancel]");
        const loginSubmitButton = loginForm?.querySelector('button[type="submit"]');
        const currentEmail = (root.dataset.currentEmail || "").trim();
        const currentRole = root.dataset.currentRole || "customer";
        let selectedAccount = null;

        if (!toggle || !menu || !list || !addButton || !signOutButton
            || !loginPanel || !loginForm || !loginEmail || !passwordInput
            || !rememberInput || !loginMessage || !cancelLoginButton || !loginSubmitButton) {
            return;
        }

        function renderSavedAccounts() {
            list.replaceChildren();
            const others = getSavedAccounts().filter(account =>
                account.email.toLowerCase() !== currentEmail.toLowerCase()
            );

            if (!others.length) {
                const empty = document.createElement("p");
                empty.className = "account-switcher-empty";
                empty.textContent = language() === "en"
                    ? "No other saved accounts yet."
                    : "Belum ada akun lain yang tersimpan.";
                list.appendChild(empty);
                return;
            }

            others.forEach(account => {
                const button = buildAccountButton(account, () => {
                    selectedAccount = account;
                    loginEmail.textContent = account.email;
                    passwordInput.value = "";
                    rememberInput.checked = false;
                    loginMessage.textContent = "";
                    loginPanel.hidden = false;
                    passwordInput.focus();
                });
                list.appendChild(button);
            });
        }

        function closeMenu() {
            menu.hidden = true;
            toggle.setAttribute("aria-expanded", "false");
        }

        function setBusy(busy) {
            toggle.disabled = busy;
            addButton.disabled = busy;
            signOutButton.disabled = busy;
            loginSubmitButton.disabled = busy;
            cancelLoginButton.disabled = busy;
        }

        async function logoutAndNavigate(destination) {
            setBusy(true);
            try {
                const response = await fetch("../../public/api/index.php?route=auth/logout", {
                    method: "POST",
                    credentials: "same-origin",
                    headers: { "Accept": "application/json" }
                });
                const result = await readApiResponse(response);

                if (!response.ok || !result.success) {
                    throw new Error(result.message || "Logout failed.");
                }

                window.location.replace(destination);
            } catch (error) {
                console.error("PetRide account switch error:", error);
                window.alert(language() === "en"
                    ? "Could not sign out. Please check that the PHP server is running and try again."
                    : "Tidak dapat keluar. Pastikan server PHP berjalan lalu coba lagi.");
                setBusy(false);
            }
        }

        saveCurrentAccount(currentEmail, currentRole);
        renderSavedAccounts();

        toggle.addEventListener("click", () => {
            const opening = menu.hidden;
            menu.hidden = !opening;
            toggle.setAttribute("aria-expanded", String(opening));
            if (opening) renderSavedAccounts();
        });

        loginForm.addEventListener("submit", async event => {
            event.preventDefault();
            if (!selectedAccount) return;

            const password = passwordInput.value;
            if (!password) {
                loginMessage.textContent = language() === "en"
                    ? "Enter the account password to continue."
                    : "Masukkan kata sandi akun untuk melanjutkan.";
                passwordInput.focus();
                return;
            }

            setBusy(true);
            loginMessage.textContent = language() === "en"
                ? "Switching account..."
                : "Sedang beralih akun...";

            try {
                // Authenticate directly; do not log out the current user until
                // the selected account's credentials have been verified.
                const response = await fetch("../../public/api/index.php?route=auth/login", {
                    method: "POST",
                    credentials: "same-origin",
                    headers: {
                        "Content-Type": "application/json",
                        "Accept": "application/json"
                    },
                    body: JSON.stringify({
                        email: selectedAccount.email,
                        password,
                        remember_me: rememberInput.checked,
                        expected_role: selectedAccount.role === "courier" ? "courier" : undefined
                    })
                });
                const result = await readApiResponse(response);

                if (!response.ok || !result.success) {
                    throw new Error(result.message || (
                        language() === "en"
                            ? "Could not switch accounts. Check the password and try again."
                            : "Tidak dapat beralih akun. Periksa kata sandi lalu coba lagi."
                    ));
                }

                const user = result.data?.user;
                const destination = dashboardByRole[user?.role];
                if (!user?.email || !destination
                    || user.email.toLowerCase() !== selectedAccount.email.toLowerCase()) {
                    throw new Error(language() === "en"
                        ? "The server returned an unexpected account. Please sign in again."
                        : "Server mengembalikan akun yang tidak sesuai. Silakan masuk kembali.");
                }

                saveCurrentAccount(user.email, user.role);
                window.location.replace(destination);
            } catch (error) {
                console.error("PetRide account switch error:", error);
                loginMessage.textContent = error.message || (
                    language() === "en"
                        ? "Could not switch accounts. Please try again."
                        : "Tidak dapat beralih akun. Silakan coba lagi."
                );
                passwordInput.value = "";
                passwordInput.focus();
                setBusy(false);
            }
        });

        cancelLoginButton.addEventListener("click", () => {
            selectedAccount = null;
            passwordInput.value = "";
            loginMessage.textContent = "";
            loginPanel.hidden = true;
        });

        addButton.addEventListener("click", () => {
            logoutAndNavigate("login.php?switch=1&new=1");
        });

        signOutButton.addEventListener("click", () => {
            logoutAndNavigate("home.php?logged_out=1");
        });

        document.addEventListener("click", event => {
            if (!root.contains(event.target)) closeMenu();
        });

        document.addEventListener("keydown", event => {
            if (event.key === "Escape") closeMenu();
        });
    });
})();
