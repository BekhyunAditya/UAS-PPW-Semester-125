// Login form (frontend placeholder until the backend is connected)
const loginForm = document.getElementById("login-form");

if (loginForm) {
    loginForm.addEventListener("submit", function (event) {
        event.preventDefault();

        const message = document.getElementById("login-message");
        const language = localStorage.getItem("petride-language") || "en";

        message.textContent = language === "en"
            ? "Login is not connected to the backend yet."
            : "Fitur login belum terhubung ke backend.";
    });
}

// Registration form (frontend placeholder until the backend is connected)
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
