document.querySelectorAll('[data-scholarship-chart]').forEach((panel) => {
    const details = panel.querySelector('details');
    if (typeof window.Chart !== 'function') {
        details.open = true;
        return;
    }

    const rows = Array.from(panel.querySelectorAll('tbody tr'));
    const labels = rows.map((row) => row.cells[0].textContent.trim());
    const counts = rows.map((row) => Number(row.cells[1].textContent.replace(/,/g, '')));
    const canvas = panel.querySelector('canvas');
    canvas.parentElement.style.height = `${Math.max(180, rows.length * 30 + 40)}px`;
    canvas.parentElement.hidden = false;

    new window.Chart(canvas, {
        type: 'bar',
        data: {
            labels,
            datasets: [{ label: 'Scholarships', data: counts, backgroundColor: '#245b93' }],
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                x: { beginAtZero: true, ticks: { precision: 0 } },
                y: { ticks: { autoSkip: false, callback(value) {
                    const label = this.getLabelForValue(value);
                    return label.length > 23 ? `${label.slice(0, 22)}…` : label;
                } } },
            },
        },
    });
});
