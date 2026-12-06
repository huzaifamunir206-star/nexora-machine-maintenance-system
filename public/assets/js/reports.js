(function () {
    'use strict';

    const root = document.getElementById('reportCharts');
    if (!root || typeof window.Chart === 'undefined') {
        return;
    }

    let payload = {};
    try {
        payload = JSON.parse(root.dataset.charts || '{}');
    } catch (error) {
        payload = {};
    }

    const palette = {
        cyan: '#22d3ee',
        cyanSoft: 'rgba(34, 211, 238, 0.14)',
        amber: '#fbbf24',
        orange: '#fb923c',
        red: '#fb7185',
        green: '#34d399',
        blue: '#60a5fa',
        violet: '#a78bfa',
        muted: '#64748b',
        grid: 'rgba(148, 163, 184, 0.09)',
        text: '#8fa0b8'
    };

    Chart.defaults.color = palette.text;
    Chart.defaults.font.family = "'Inter', 'Segoe UI', system-ui, sans-serif";
    Chart.defaults.font.size = 10;
    Chart.defaults.borderColor = palette.grid;

    const legend = {
        position: 'bottom',
        labels: {
            boxWidth: 7,
            boxHeight: 7,
            usePointStyle: true,
            pointStyle: 'rectRounded',
            padding: 12,
            color: palette.text,
            font: { size: 10 }
        }
    };

    const create = (id, type, labels, data, colors) => {
        const canvas = document.getElementById(id);
        if (!canvas) return;
        const isDoughnut = type === 'doughnut';
        const isLine = type === 'line';
        const isHorizontal = id === 'chartReportTypes' || id === 'chartReportTechnicians';

        new Chart(canvas, {
            type,
            data: {
                labels,
                datasets: [{
                    data,
                    backgroundColor: isLine ? palette.cyanSoft : colors,
                    borderColor: isLine ? palette.cyan : 'transparent',
                    borderWidth: isLine ? 2 : 1,
                    borderRadius: 5,
                    borderSkipped: false,
                    fill: isLine,
                    tension: 0.36,
                    pointRadius: isLine ? 3 : 0,
                    pointBackgroundColor: palette.cyan,
                    pointBorderColor: '#081220',
                    pointBorderWidth: 2,
                    hoverOffset: isDoughnut ? 3 : 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: isDoughnut ? '68%' : undefined,
                indexAxis: isHorizontal ? 'y' : 'x',
                plugins: {
                    legend: isDoughnut ? { ...legend } : { display: false }
                },
                scales: isDoughnut ? undefined : {
                    x: {
                        beginAtZero: true,
                        grid: { color: palette.grid, drawTicks: false },
                        border: { display: false },
                        ticks: { precision: 0, color: palette.text }
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: palette.grid, drawTicks: false },
                        border: { display: false },
                        ticks: { precision: 0, color: palette.text }
                    }
                }
            }
        });
    };

    create(
        'chartReportStatus',
        'bar',
        payload.status?.labels || [],
        payload.status?.data || [],
        [palette.blue, palette.cyan, palette.amber, palette.violet, palette.green, palette.muted]
    );
    create(
        'chartReportPriority',
        'doughnut',
        payload.priority?.labels || [],
        payload.priority?.data || [],
        [palette.red, palette.orange, palette.amber, palette.muted]
    );
    create(
        'chartReportMonthly',
        'line',
        payload.monthly?.labels || [],
        payload.monthly?.data || [],
        [palette.cyan]
    );
    create(
        'chartReportTypes',
        'bar',
        payload.types?.labels || [],
        payload.types?.data || [],
        [palette.cyan, palette.blue, palette.violet, palette.amber, palette.green]
    );
    create(
        'chartReportAlerts',
        'doughnut',
        payload.alerts?.labels || [],
        payload.alerts?.data || [],
        [palette.red, palette.orange, palette.amber, palette.muted]
    );
})();
