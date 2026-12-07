(function () {
    'use strict';

    const root = document.getElementById('dashboardRoot');
    if (!root || typeof window.Chart === 'undefined') {
        return;
    }

    const endpoint = root.dataset.endpoint || '/api/dashboard';
    const palette = {
        brass: '#e8c07a',
        brassSoft: 'rgba(232, 192, 122, 0.16)',
        sage: '#8fc7a8',
        sageSoft: 'rgba(143, 199, 168, 0.14)',
        terracotta: '#e58a7c',
        amber: '#e7b56b',
        mist: '#8eb7cf',
        ivory: '#f5f0e4',
        muted: '#9fac9d',
        grid: 'rgba(232, 224, 204, 0.08)',
        canvas: '#0a160f'
    };

    Chart.defaults.color = palette.muted;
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
            padding: 14,
            color: palette.muted,
            font: { size: 10 }
        }
    };

    const baseScales = {
        x: {
            grid: { display: false },
            border: { display: false },
            ticks: { color: palette.muted, font: { size: 10 } }
        },
        y: {
            beginAtZero: true,
            ticks: { precision: 0, color: palette.muted, font: { size: 10 } },
            grid: { color: palette.grid, drawTicks: false },
            border: { display: false }
        }
    };

    const doughnutOptions = {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '68%',
        plugins: { legend },
        animation: { duration: 550 }
    };

    const lineOptions = {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { intersect: false, mode: 'index' },
        plugins: { legend: { display: false } },
        scales: baseScales
    };

    const barOptions = {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: baseScales
    };

    const charts = {};

    const dailyCanvas = document.getElementById('chartDailyWorkload');
    if (dailyCanvas) {
        charts.daily = new Chart(dailyCanvas, {
            type: 'bar',
            data: {
                labels: [],
                datasets: [
                    {
                        label: 'Alerts raised',
                        data: [],
                        backgroundColor: palette.brass,
                        borderRadius: 4,
                        borderSkipped: false,
                        barThickness: 13
                    },
                    {
                        label: 'Completed',
                        data: [],
                        backgroundColor: palette.sage,
                        borderRadius: 4,
                        borderSkipped: false,
                        barThickness: 13
                    }
                ]
            },
            options: {
                ...barOptions,
                plugins: {
                    legend: {
                        ...legend,
                        position: 'bottom'
                    }
                }
            }
        });
    }

    const alertCanvas = document.getElementById('chartAlertPriority');
    if (alertCanvas) {
        charts.alertPriority = new Chart(alertCanvas, {
            type: 'doughnut',
            data: {
                labels: ['Critical', 'High', 'Medium', 'Low'],
                datasets: [{
                    data: [0, 0, 0, 0],
                    backgroundColor: [palette.terracotta, palette.amber, palette.brass, palette.muted],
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
                    backgroundColor: [palette.mist, palette.brass, palette.sage, palette.amber, '#b9dcc7', palette.muted],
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
                    borderColor: palette.brass,
                    backgroundColor: (context) => {
                        const chart = context.chart;
                        const area = chart.chartArea;
                        if (!area) return palette.brassSoft;
                        const gradient = chart.ctx.createLinearGradient(0, area.top, 0, area.bottom);
                        gradient.addColorStop(0, 'rgba(232, 192, 122, 0.25)');
                        gradient.addColorStop(1, 'rgba(232, 192, 122, 0.01)');
                        return gradient;
                    },
                    fill: true,
                    tension: 0.38,
                    borderWidth: 2,
                    pointRadius: 3,
                    pointHoverRadius: 5,
                    pointBackgroundColor: palette.brass,
                    pointBorderColor: palette.canvas,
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
                    backgroundColor: 'rgba(232, 192, 122, 0.58)',
                    borderColor: 'transparent',
                    borderWidth: 0,
                    borderRadius: 5,
                    barThickness: 16
                }]
            },
            options: {
                ...barOptions,
                indexAxis: 'y',
                scales: {
                    x: {
                        beginAtZero: true,
                        ticks: { precision: 0, color: palette.muted, font: { size: 10 } },
                        grid: { color: palette.grid, drawTicks: false },
                        border: { display: false }
                    },
                    y: {
                        grid: { display: false },
                        border: { display: false },
                        ticks: { color: palette.muted, font: { size: 10 } }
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
        const data = payload.charts;

        if (charts.daily && data.daily_operations) {
            charts.daily.data.labels = data.daily_operations.labels || [];
            charts.daily.data.datasets[0].data = data.daily_operations.alerts || [];
            charts.daily.data.datasets[1].data = data.daily_operations.completed || [];
            charts.daily.update();
            toggleEmpty('daily', totalOf(data.daily_operations.alerts) + totalOf(data.daily_operations.completed) === 0);
        }

        if (charts.alertPriority && data.alert_priority) {
            charts.alertPriority.data.datasets[0].data = data.alert_priority.data;
            charts.alertPriority.update();
            toggleEmpty('alertPriority', totalOf(data.alert_priority.data) === 0);
        }

        if (charts.workOrders && data.work_order_status) {
            charts.workOrders.data.datasets[0].data = data.work_order_status.data;
            charts.workOrders.update();
            toggleEmpty('workOrders', totalOf(data.work_order_status.data) === 0);
        }

        if (charts.monthly && data.monthly_completions) {
            charts.monthly.data.labels = data.monthly_completions.labels;
            charts.monthly.data.datasets[0].data = data.monthly_completions.data;
            charts.monthly.update();
            toggleEmpty('monthly', totalOf(data.monthly_completions.data) === 0);
        }

        if (charts.types && data.maintenance_types) {
            charts.types.data.labels = data.maintenance_types.labels;
            charts.types.data.datasets[0].data = data.maintenance_types.data;
            charts.types.update();
            toggleEmpty('types', totalOf(data.maintenance_types.data) === 0);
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
                updated.textContent = date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
            }
        } catch (error) {
            if (updated) updated.textContent = 'Refresh paused';
        }
    };

    refresh();
    window.setInterval(() => {
        if (!document.hidden) refresh();
    }, 30000);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) refresh();
    });

    ['daily', 'alertPriority', 'workOrders', 'monthly', 'types'].forEach((name) => toggleEmpty(name, true));
})();
