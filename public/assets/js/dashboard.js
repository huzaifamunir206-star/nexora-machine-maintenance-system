(function () {
    'use strict';

    const root = document.getElementById('dashboardRoot');
    if (!root || typeof window.Chart === 'undefined') {
        return;
    }

    const endpoint = root.dataset.endpoint || '/api/dashboard';
    const palette = {
        cyan: '#22d3ee',
        cyanSoft: 'rgba(34, 211, 238, 0.12)',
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

    const baseLegend = {
        position: 'bottom',
        labels: {
            boxWidth: 7,
            boxHeight: 7,
            usePointStyle: true,
            pointStyle: 'rectRounded',
            padding: 14,
            color: palette.text,
            font: { size: 10 }
        }
    };

    const doughnutOptions = {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '68%',
        plugins: { legend: baseLegend },
        animation: { duration: 550 }
    };

    const lineOptions = {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { intersect: false, mode: 'index' },
        plugins: { legend: { display: false } },
        scales: {
            x: {
                grid: { display: false },
                border: { display: false },
                ticks: { color: palette.text, font: { size: 10 } }
            },
            y: {
                beginAtZero: true,
                ticks: { precision: 0, color: palette.text, font: { size: 10 } },
                grid: { color: palette.grid, drawTicks: false },
                border: { display: false }
            }
        }
    };

    const barOptions = {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            x: {
                grid: { display: false },
                border: { display: false },
                ticks: { color: palette.text, font: { size: 10 } }
            },
            y: {
                beginAtZero: true,
                ticks: { precision: 0, color: palette.text, font: { size: 10 } },
                grid: { color: palette.grid, drawTicks: false },
                border: { display: false }
            }
        }
    };

    const charts = {};

    const alertPriorityCanvas = document.getElementById('chartAlertPriority');
    if (alertPriorityCanvas) {
        charts.alertPriority = new Chart(alertPriorityCanvas, {
            type: 'doughnut',
            data: {
                labels: ['Critical', 'High', 'Medium', 'Low'],
                datasets: [{
                    data: [0, 0, 0, 0],
                    backgroundColor: [palette.red, palette.orange, palette.amber, palette.muted],
                    borderWidth: 0,
                    hoverOffset: 3
                }]
            },
            options: doughnutOptions
        });
    }

    const workOrderCanvas = document.getElementById('chartWorkOrders');
    if (workOrderCanvas) {
        charts.workOrders = new Chart(workOrderCanvas, {
            type: 'bar',
            data: {
                labels: ['Open', 'Assigned', 'In progress', 'On hold', 'Completed', 'Cancelled'],
                datasets: [{
                    data: [0, 0, 0, 0, 0, 0],
                    backgroundColor: [palette.blue, palette.cyan, palette.amber, palette.violet, palette.green, palette.muted],
                    borderRadius: 5,
                    borderSkipped: false,
                    barThickness: 22
                }]
            },
            options: barOptions
        });
    }

    const monthlyCanvas = document.getElementById('chartMonthly');
    if (monthlyCanvas) {
        charts.monthly = new Chart(monthlyCanvas, {
            type: 'line',
            data: {
                labels: [],
                datasets: [{
                    label: 'Completed',
                    data: [],
                    borderColor: palette.cyan,
                    backgroundColor: (context) => {
                        const chart = context.chart;
                        const area = chart.chartArea;
                        if (!area) return palette.cyanSoft;
                        const gradient = chart.ctx.createLinearGradient(0, area.top, 0, area.bottom);
                        gradient.addColorStop(0, 'rgba(34, 211, 238, 0.28)');
                        gradient.addColorStop(1, 'rgba(34, 211, 238, 0.01)');
                        return gradient;
                    },
                    fill: true,
                    tension: 0.38,
                    borderWidth: 2,
                    pointRadius: 3,
                    pointHoverRadius: 5,
                    pointBackgroundColor: palette.cyan,
                    pointBorderColor: '#081220',
                    pointBorderWidth: 2
                }]
            },
            options: lineOptions
        });
    }

    const typeCanvas = document.getElementById('chartMaintenanceTypes');
    if (typeCanvas) {
        charts.types = new Chart(typeCanvas, {
            type: 'bar',
            data: {
                labels: [],
                datasets: [{
                    data: [],
                    backgroundColor: palette.cyanSoft,
                    borderColor: palette.cyan,
                    borderWidth: 1,
                    borderRadius: 5,
                    barThickness: 15
                }]
            },
            options: {
                ...barOptions,
                indexAxis: 'y',
                scales: {
                    x: {
                        beginAtZero: true,
                        ticks: { precision: 0, color: palette.text, font: { size: 10 } },
                        grid: { color: palette.grid, drawTicks: false },
                        border: { display: false }
                    },
                    y: {
                        grid: { display: false },
                        border: { display: false },
                        ticks: { color: palette.text, font: { size: 10 } }
                    }
                }
            }
        });
    }

    const setStat = (key, value) => {
        document.querySelectorAll('[data-stat="' + key + '"]').forEach((el) => {
            el.textContent = Number(value || 0).toLocaleString();
        });
    };

    const totalOf = (data) => (data || []).reduce((sum, value) => sum + Number(value || 0), 0);

    const toggleEmpty = (name, empty) => {
        const el = document.querySelector('[data-chart-empty="' + name + '"]');
        if (el) el.classList.toggle('is-hidden', !empty);
    };

    const updateCharts = (payload) => {
        if (!payload.charts) return;
        const chartsData = payload.charts;

        if (charts.alertPriority && chartsData.alert_priority) {
            charts.alertPriority.data.datasets[0].data = chartsData.alert_priority.data;
            charts.alertPriority.update();
            toggleEmpty('alertPriority', totalOf(chartsData.alert_priority.data) === 0);
        }

        if (charts.workOrders && chartsData.work_order_status) {
            charts.workOrders.data.datasets[0].data = chartsData.work_order_status.data;
            charts.workOrders.update();
            toggleEmpty('workOrders', totalOf(chartsData.work_order_status.data) === 0);
        }

        if (charts.monthly && chartsData.monthly_completions) {
            charts.monthly.data.labels = chartsData.monthly_completions.labels;
            charts.monthly.data.datasets[0].data = chartsData.monthly_completions.data;
            charts.monthly.update();
            toggleEmpty('monthly', totalOf(chartsData.monthly_completions.data) === 0);
        }

        if (charts.types && chartsData.maintenance_types) {
            charts.types.data.labels = chartsData.maintenance_types.labels;
            charts.types.data.datasets[0].data = chartsData.maintenance_types.data;
            charts.types.update();
            toggleEmpty('types', totalOf(chartsData.maintenance_types.data) === 0);
        }
    };

    const updateStats = (stats) => {
        Object.keys(stats || {}).forEach((key) => setStat(key, stats[key]));
    };

    const refresh = async () => {
        const updated = document.querySelector('[data-dashboard-updated]');
        try {
            const response = await fetch(endpoint, {
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin'
            });
            if (response.status === 401) {
                window.location.href = '/login';
                return;
            }
            if (!response.ok) throw new Error('Request failed');
            const payload = await response.json();
            if (!payload.ok) throw new Error(payload.message || 'Request failed');

            updateStats(payload.stats);
            updateCharts(payload);

            if (updated) {
                const date = new Date(payload.generated_at.replace(' ', 'T'));
                updated.textContent = 'Updated ' + date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
            }
        } catch (error) {
            if (updated) updated.textContent = 'Live refresh paused';
        }
    };

    refresh();
    window.setInterval(() => {
        if (!document.hidden) refresh();
    }, 30000);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) refresh();
    });

    // Initial empty overlays until data arrives.
    ['alertPriority', 'workOrders', 'monthly', 'types'].forEach((name) => toggleEmpty(name, true));
})();
