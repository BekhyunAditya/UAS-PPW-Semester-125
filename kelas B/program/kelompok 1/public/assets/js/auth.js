window.MatraAuth = (() => {
    let user = null;

    async function request(path, options = {}) {
        const method = options.method || "GET";
        const headers = {Accept: "application/json", ...options.headers};

        if (method !== "GET") {
            const csrf = await request("/api/csrf-token");
            headers["X-CSRF-TOKEN"] = csrf.token;
        }
        if (options.body !== undefined) {
            headers["Content-Type"] = "application/json";
        }

        let response;
        try {
            response = await fetch(path, {
                ...options,
                method,
                headers,
                credentials: "same-origin",
                cache: "no-store",
                body: options.body === undefined ? undefined : JSON.stringify(options.body),
            });
        } catch {
            throw new Error("Server tidak dapat dihubungi. Periksa koneksi lalu coba lagi.");
        }

        let payload = null;
        if (response.status !== 204) {
            try {
                payload = await response.json();
            } catch {
                throw new Error("Respons server tidak dapat dibaca. Silakan coba lagi.");
            }
        }
        if (!response.ok) {
            if (response.status === 401 && !["/api/login", "/api/me"].includes(path.split("?")[0])) {
                window.dispatchEvent(new Event("matra-session-expired"));
            }
            const messages = {
                401: "Email atau kata sandi tidak valid, atau sesi telah berakhir.",
                403: "Akun ini tidak memiliki akses ke halaman tersebut.",
                419: "Sesi keamanan berubah. Silakan coba lagi.",
                429: "Terlalu banyak percobaan login. Tunggu satu menit lalu coba lagi.",
            };
            const error = new Error(response.status === 401 ? messages[401] : payload?.message || messages[response.status] || "Permintaan gagal diproses.");
            error.status = response.status;
            error.errors = payload?.errors;
            throw error;
        }
        return payload;
    }

    async function currentUser() {
        try {
            user = (await request("/api/me")).data;
        } catch (error) {
            if (error.status !== 401) throw error;
            user = null;
        }
        return user;
    }

    function dashboardUrl(role) {
        const params = new URLSearchParams(location.search);
        if (role === "PJ" && /^\d+$/.test(params.get("occurrence") || "")) {
            return "/dashboardPJ.html?" + new URLSearchParams({occurrence: params.get("occurrence")}) + "#ajukan";
        }
        if (role === "PJ" && params.get("room") && params.get("date") && params.get("start") && params.get("end")) {
            return "/dashboardPJ.html?" + new URLSearchParams({room:params.get("room"),date:params.get("date"),start:params.get("start"),end:params.get("end")}) + "#ajukan";
        }
        return role === "ADMIN" ? "/dashboardAdmin.html" : "/dashboardPJ.html";
    }

    async function logout() {
        try {
            await request("/api/logout", {method: "POST"});
        } catch (error) {
            if (error.status !== 401) throw error;
        }
        user = null;
    }

    return {request, currentUser, dashboardUrl, logout, get user() { return user; }};
})();

document.addEventListener("DOMContentLoaded", () => {
    const form = document.querySelector("[data-login]");
    if (!form) return;

    const errorBox = document.getElementById("error");
    const submit = form.querySelector('[type="submit"]');
    const label = submit.value;
    let submitting = false;

    function showError(error) {
        errorBox.textContent = Object.values(error.errors || {}).flat().join(" ") || error.message;
        errorBox.classList.add("tampil");
    }

    form.addEventListener("submit", async (event) => {
        event.preventDefault();
        if (submitting) return;
        submitting = true;
        submit.disabled = true;
        submit.value = "Sedang masuk...";
        errorBox.classList.remove("tampil");
        errorBox.textContent = "";

        try {
            const data = new FormData(form);
            const body = {email: data.get("email").trim(), password: data.get("password")};
            if (form.dataset.loginRole) {
                body.role = form.dataset.loginRole;
            }
            const result = await MatraAuth.request("/api/login", {
                method: "POST",
                body,
            });
            window.location.replace(MatraAuth.dashboardUrl(result.data.role));
        } catch (error) {
            showError(error);
        } finally {
            submitting = false;
            submit.disabled = false;
            submit.value = label;
        }
    });

    async function restoreSession() {
        submit.disabled = true;
        try {
            const user = await MatraAuth.currentUser();
            if (user) window.location.replace(MatraAuth.dashboardUrl(user.role));
        } catch (error) {
            showError(error);
        } finally {
            submit.disabled = false;
        }
    }

    restoreSession();
    window.addEventListener("pageshow", (event) => {
        if (event.persisted) restoreSession();
    });
});
