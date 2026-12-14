
const languageButton = document.getElementById("language-toggle");

let currentLanguage = localStorage.getItem("petride-language") || "en";

function setLanguage(language) {
    currentLanguage = language;

    const elements = document.querySelectorAll("[data-en][data-id]");

    elements.forEach((element) => {
        element.textContent = element.getAttribute(`data-${language}`);
    });
        // Translate input placeholders
    const placeholders = document.querySelectorAll(
        "[data-placeholder-en][data-placeholder-id]"
    );

    placeholders.forEach((element) => {
        element.placeholder = element.getAttribute(
            `data-placeholder-${language}`
        );
    });

    languageButton.textContent =
        language === "en" ? "🇬🇧 EN" : "🇮🇩 ID";

    document.documentElement.lang = language;

    localStorage.setItem("petride-language", language);
}

languageButton.addEventListener("click", () => {
    const newLanguage = currentLanguage === "en" ? "id" : "en";
    setLanguage(newLanguage);
});

setLanguage(currentLanguage);
