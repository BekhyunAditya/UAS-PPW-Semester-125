function changePortion(delta) {
    const countEl = document.getElementById('portion-count');
    if (!countEl) return;

    const baseServings = parseFloat(countEl.getAttribute('data-base')) || 1;
    let currentServings = parseFloat(countEl.textContent) || baseServings;
    let newServings = currentServings + delta;

    if (newServings < 1) newServings = 1;
    countEl.textContent = newServings;

    const ratio = newServings / baseServings;
    document.querySelectorAll('.ingredient-item').forEach(item => {
        const raw = item.getAttribute('data-raw');
        if (!raw) return;

        item.textContent = raw.replace(/^(\d+(?:[.,]\d+)?)/, (match) => {
            const num = parseFloat(match.replace(',', '.'));
            const scaled = Math.round(num * ratio * 100) / 100;
            return scaled;
        });
    });
}