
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
