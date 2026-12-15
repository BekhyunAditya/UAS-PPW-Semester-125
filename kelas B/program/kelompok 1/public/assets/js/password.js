document.addEventListener("DOMContentLoaded", () => {
    const form = document.querySelector("[data-password-page]");
    if (!form) return;

    const isReset = form.dataset.passwordPage === "reset";
    const hashParams = new URLSearchParams(location.hash.slice(1));
    const token = hashParams.get("token");
    const email = hashParams.get("email");

    if (!isReset) {
        const searchParams = new URLSearchParams(location.search);
        const rawOrigin = (searchParams.get("asal") || "").toLowerCase();
        const originRole = rawOrigin === "admin" ? "admin" : rawOrigin === "pj" ? "pj" : "";
        const backLink = form.querySelector("[data-password-back]");
        const altLink = form.querySelector("[data-password-alt]");
        const roleHeading = document.querySelector("[data-forgot-greeting]");
        if (backLink && originRole) {
            const targetHref = originRole === "admin" ? "/loginAdmin.html" : "/loginPJ.html";
            const targetLabel = originRole === "admin" ? "Kembali ke Login Admin" : "Kembali ke Login PJ";
            backLink.setAttribute("href", targetHref);
            backLink.textContent = targetLabel;
        }
        if (altLink && originRole) {
            const altHref = originRole === "admin" ? "/loginPJ.html" : "/loginAdmin.html";
            const altLabel = originRole === "admin" ? "Login PJ" : "Login Admin";
            altLink.setAttribute("href", altHref);
            altLink.textContent = altLabel;
        }
        if (roleHeading && originRole) {
            roleHeading.textContent = originRole === "admin"
                ? "Pemulihan akun Admin"
                : "Pemulihan akun PJ";
        }
    }

    if (isReset) {
        history.replaceState(null, "", location.pathname);

        if (!token || !email) {
            form.querySelector('[role="alert"]').textContent = "Tautan reset tidak lengkap. Minta tautan baru.";
            form.querySelector("button").disabled = true;
            return;
        }
    }

    MatraUI.bindForm(form, async values => {
        if (isReset && values.password !== values.password_confirmation) {
            throw new Error("Konfirmasi password tidak sesuai.");
        }

        const response = await MatraAuth.request(
            isReset ? "/api/reset-password" : "/api/forgot-password",
            {
                method: "POST",
                body: isReset ? {...values, token, email} : values,
            },
        );

        form.querySelector("[data-password-message]").textContent = response.message;
        form.reset();

        if (isReset) {
            form.querySelectorAll("input").forEach(input => {
                input.disabled = true;
            });
            return {keepDisabled: true};
        }
    }, {savingLabel: isReset ? "Menyimpan..." : "Mengirim..."});
});
