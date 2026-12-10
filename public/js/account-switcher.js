// Shared account switcher for the homepage and main role dashboards.
// Only account email and role shortcuts are stored; passwords are never saved.
(() => {
    const roots = document.querySelectorAll("[data-account-switcher]");
    if (!roots.length) return;

    const storageKey = "petride-saved-accounts";
    const language = () => localStorage.getItem("petride-language") || "en";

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

    roots.forEach(root => {
        const toggle = root.querySelector("[data-account-toggle]");
        const menu = root.querySelector("[data-account-menu]");
        const list = root.querySelector("[data-account-list]");
        const addButton = root.querySelector("[data-account-add]");
        const signOutButton = root.querySelector("[data-account-signout]");
        const currentEmail = (root.dataset.currentEmail || "").trim();
        const currentRole = root.dataset.currentRole || "customer";

        if (!toggle || !menu || !list || !addButton || !signOutButton) return;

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
                    const destination = "login.php?switch=1&email="
                        + encodeURIComponent(account.email);
                    logoutAndNavigate(destination);
                });
                list.appendChild(button);
            });
        }

        function closeMenu() {
            menu.hidden = true;
            toggle.setAttribute("aria-expanded", "false");
        }

        async function logoutAndNavigate(destination) {
            toggle.disabled = true;
            addButton.disabled = true;
            signOutButton.disabled = true;

            try {
                const response = await fetch("../../public/api/index.php?route=auth/logout", {
                    method: "POST",
                    credentials: "same-origin",
                    headers: { "Accept": "application/json" }
                });
                let result;
                try {
                    result = await response.json();
                } catch (error) {
                    throw new Error("The server returned an invalid response.");
                }

                if (!response.ok || !result.success) {
                    throw new Error(result.message || "Logout failed.");
                }

                window.location.replace(destination);
            } catch (error) {
                console.error("PetRide account switch error:", error);
                window.alert(language() === "en"
                    ? "Could not switch accounts. Please check that the PHP server is running and try again."
                    : "Tidak dapat berganti akun. Pastikan server PHP berjalan lalu coba lagi.");
                toggle.disabled = false;
                addButton.disabled = false;
                signOutButton.disabled = false;
            }
        }

        saveCurrentAccount(currentEmail, currentRole);
        renderSavedAccounts();

        toggle.addEventListener("click", () => {
            const opening = menu.hidden;
            menu.hidden = !opening;
            toggle.setAttribute("aria-expanded", String(opening));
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
