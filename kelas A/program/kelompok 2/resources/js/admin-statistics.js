
document.addEventListener('DOMContentLoaded', () => {
    const svg = document.getElementById('revenueSvg');
    const xLabelsContainer = document.getElementById('chartXLabels');
    const tooltip = document.getElementById('chartTooltip');
    const toggleBtn = document.getElementById('periodToggleBtn');
    const chartTitle = document.getElementById('chartTitle');

    const statRevenue = document.getElementById('statRevenue');
    const statOrders = document.getElementById('statOrders');
    const statAvgOrder = document.getElementById('statAvgOrder');
    const statNewCustomers = document.getElementById('statNewCustomers');

    const datasets = window.statisticsData;

    if (!datasets || !svg || !toggleBtn) {
        console.error('Data statistik atau elemen grafik tidak ditemukan.');
        return;
    }

    function formatRupiah(num) {
        return 'Rp' + Number(num).toLocaleString('id-ID');
    }

    function renderLineChart(periodKey) {
        const data = datasets[periodKey];

        if (!data) return;

        // Update judul dan tombol periode
        chartTitle.textContent = data.title;
        toggleBtn.textContent = data.btnText;
        toggleBtn.dataset.period = periodKey;

        // Update KPI
        statRevenue.textContent = formatRupiah(data.kpi.revenue);
        statOrders.textContent = Number(data.kpi.orders).toLocaleString('id-ID');
        statAvgOrder.textContent = formatRupiah(data.kpi.avg);
        statNewCustomers.textContent = Number(data.kpi.customers).toLocaleString('id-ID');

        const width = 460;
        const height = 175;
        const padX = 18;
        const padTop = 22;
        const padBottom = 18;

        const values = data.values;
        const labels = data.labels;

        if (!values.length) {
            svg.innerHTML = '';
            xLabelsContainer.innerHTML = '';
            return;
        }

        const minVal = Math.min(...values) * 0.8;
        const maxVal = Math.max(...values) * 1.08;

        const stepX = values.length > 1
            ? (width - padX * 2) / (values.length - 1)
            : 0;

        const points = values.map((val, idx) => {
            const x = padX + idx * stepX;

            const ratio = (val - minVal) / (maxVal - minVal || 1);

            const y = height - padBottom -
                ratio * (height - padTop - padBottom);

            return {
                x,
                y,
                val,
                label: labels[idx]
            };
        });

        const lineCoords = points
            .map(p => `${p.x},${p.y}`)
            .join(' ');

        const areaCoords =
            `${points[0].x},${height - padBottom} ` +
            `${lineCoords} ` +
            `${points[points.length - 1].x},${height - padBottom}`;

        // Render grafik
        svg.innerHTML = `
            <polygon
                class="chart-area-path"
                points="${areaCoords}">
            </polygon>

            <polyline
                class="chart-line-path"
                points="${lineCoords}">
            </polyline>

            ${points.map(p => `
                <circle
                    class="chart-dot"
                    cx="${p.x}"
                    cy="${p.y}"
                    r="4.2"
                    data-label="${p.label}"
                    data-value="${formatRupiah(p.val)}">
                </circle>
            `).join('')}
        `;

        // Label sumbu X
        xLabelsContainer.innerHTML = labels
            .map(label => `<span>${label}</span>`)
            .join('');

        // Tooltip saat titik grafik diarahkan kursor
        svg.querySelectorAll('.chart-dot').forEach(dot => {
            dot.addEventListener('mouseenter', () => {
                const cx = Number(dot.getAttribute('cx'));
                const cy = Number(dot.getAttribute('cy'));

                const rect = svg.getBoundingClientRect();

                const scaleX = rect.width / width;
                const scaleY = rect.height / 190;

                tooltip.textContent =
                    `${dot.dataset.label}: ${dot.dataset.value}`;

                tooltip.style.left = `${cx * scaleX}px`;
                tooltip.style.top = `${cy * scaleY}px`;

                tooltip.classList.add('visible');
            });

            dot.addEventListener('mouseleave', () => {
                tooltip.classList.remove('visible');
            });
        });
    }

    // Ganti periode 7 hari dan 30 hari
    toggleBtn.addEventListener('click', () => {
        const currentPeriod = toggleBtn.dataset.period;

        const nextPeriod = currentPeriod === '7d'
            ? '30d'
            : '7d';

        renderLineChart(nextPeriod);
    });

    // Tampilkan data awal 7 hari
    renderLineChart('7d');
});
