// Homepage account switcher. Saved shortcuts contain emails and roles only, never passwords.
(() => {
    const root = document.getElementById("home-account-switcher");
    if (!root) return;

    const toggle = document.getElementById("home-account-toggle");
    const menu = document.getElementById("home-account-menu");
    const list = document.getElementById("home-saved-account-list");
    const addButton = document.getElementById("home-add-account");
    const signOutButton = document.getElementById("home-sign-out");
    const currentEmail = (root.dataset.currentEmail || "").toLowerCase();
    const currentRole = root.dataset.currentRole || "customer";
    const storageKey = "petride-saved-accounts";
    const language = () => localStorage.getItem("petride-language") || "en";

    function getAccounts() {
        try {
            const items = JSON.parse(localStorage.getItem(storageKey) || "[]");
            return Array.isArray(items)
                ? items.filter(item => item && typeof item.email === "string" && item.email.trim())
                : [];
        } catch (error) {
            return [];
        }
    }

    function rememberCurrentAccount() {
        const accounts = getAccounts().filter(item =>
            item.email.toLowerCase() !== currentEmail
        );
        accounts.unshift({ email: currentEmail, role: currentRole });
        try {
            localStorage.setItem(storageKey, JSON.stringify(accounts.slice(0, 5)));
        } catch (error) {
            console.warn("PetRide could not update saved account shortcuts.", error);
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

    function renderSavedAccounts() {
        list.replaceChildren();
        const others = getAccounts().filter(item =>
            item.email.toLowerCase() !== currentEmail
        );

        if (others.length === 0) {
            const empty = document.createElement("p");
            empty.className = "account-switcher-empty";
            empty.textContent = language() === "en"
                ? "No other saved accounts yet."
                : "Belum ada akun lain yang tersimpan.";
            list.appendChild(empty);
            return;
        }

        others.forEach(account => {
            const button = document.createElement("button");
            button.type = "button";
            button.className = "account-switcher-choice";
            button.innerHTML = "";
            const email = document.createElement("strong");
            email.textContent = account.email;
            const role = document.createElement("small");
            role.textContent = roleLabel(account.role);
            button.append(email, role);
            button.addEventListener("click", () => {
                const destination = "login.php?switch=1&email=" + encodeURIComponent(account.email);
                logoutAndGo(destination);
            });
            list.appendChild(button);
        });
    }

    async function logoutAndGo(destination) {
        toggle.disabled = true;
        addButton.disabled = true;
        if (signOutButton) signOutButton.disabled = true;

        try {
            const response = await fetch("../../public/api/index.php?route=auth/logout", {
                method: "POST",
                credentials: "same-origin",
                headers: { "Accept": "application/json" }
            });
            const result = await response.json();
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
            if (signOutButton) signOutButton.disabled = false;
        }
    }

    function closeMenu() {
        menu.hidden = true;
        toggle.setAttribute("aria-expanded", "false");
    }

    rememberCurrentAccount();
    renderSavedAccounts();

    toggle.addEventListener("click", () => {
        const opening = menu.hidden;
        menu.hidden = !opening;
        toggle.setAttribute("aria-expanded", String(opening));
    });

    addButton.addEventListener("click", () => {
        logoutAndGo("login.php?switch=1&new=1");
    });

    signOutButton.addEventListener("click", () => {
        logoutAndGo("home.php?logged_out=1");
    });

    document.addEventListener("click", event => {
        if (!root.contains(event.target)) closeMenu();
    });

    document.addEventListener("keydown", event => {
        if (event.key === "Escape") closeMenu();
    });
})();
