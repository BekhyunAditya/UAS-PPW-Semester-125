document.addEventListener('DOMContentLoaded', () => {
    const portionDisplay = document.getElementById('portion-count');
    const basePortion = portionDisplay ? parseInt(portionDisplay.dataset.base, 10) : 1;

    window.changePortion = function(delta) {
        if (!portionDisplay) return;
        let current = parseInt(portionDisplay.textContent, 10) + delta;
        if (current < 1) current = 1;
        portionDisplay.textContent = current;
        const ratio = current / basePortion;

        document.querySelectorAll('.ingredient-item').forEach(li => {
            const raw = li.dataset.raw;
            li.textContent = raw.replace(/^(\d+(\.\d+)?)/, (match) => {
                const scaled = parseFloat(match) * ratio;
                return Number.isInteger(scaled) ? scaled : scaled.toFixed(1);
            });
        });
    };
});