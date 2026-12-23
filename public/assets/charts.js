'use strict';

document.addEventListener('DOMContentLoaded', () => {
    const dataEl = document.getElementById('stats-data');
    if (!dataEl || typeof Chart === 'undefined') {
        return;
    }

    let payload;
    try {
        payload = JSON.parse(dataEl.textContent || '{}');
    } catch (err) {
        console.error('Failed to parse chart dataset:', err);
        return;
    }

    Chart.defaults.color = '#52525b';
    Chart.defaults.borderColor = '#f4f4f5';
    Chart.defaults.font.family = 'system-ui, -apple-system, "Segoe UI", sans-serif';
    Chart.defaults.font.size = 12;

    const statusColors = {
        pending: '#a1a1aa',
        in_progress: '#3f3f46',
        completed: '#18181b',
        cancelled: '#d4d4d8',
    };

    const neutralSeries = ['#18181b', '#3f3f46', '#52525b', '#71717a', '#a1a1aa', '#d4d4d8'];

    const statusRows = Array.isArray(payload.by_status) ? payload.by_status : [];
    const statusCtx = document.getElementById('statusChart');
    if (statusCtx) {
        new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: statusRows.map((r) => r.label),
                datasets: [{
                    data: statusRows.map((r) => Number(r.total)),
                    backgroundColor: statusRows.map((r) => statusColors[r.slug] || '#71717a'),
                    borderWidth: 2,
                    borderColor: '#ffffff',
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '70%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { boxWidth: 10, boxHeight: 10, padding: 14 },
                    },
                },
            },
        });
    }

    const priorityRows = Array.isArray(payload.by_priority) ? payload.by_priority : [];
    const priorityCtx = document.getElementById('priorityChart');
    if (priorityCtx) {
        new Chart(priorityCtx, {
            type: 'bar',
            data: {
                labels: priorityRows.map((r) => r.label),
                datasets: [{
                    label: 'Tasks',
                    data: priorityRows.map((r) => Number(r.total)),
                    backgroundColor: priorityRows.map((r, i) => r.color || neutralSeries[i % neutralSeries.length]),
                    borderRadius: 2,
                    barThickness: 28,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                },
                scales: {
                    x: { grid: { display: false } },
                    y: { beginAtZero: true, ticks: { precision: 0 } },
                },
            },
        });
    }

    const categoryRows = Array.isArray(payload.by_category) ? payload.by_category : [];
    const categoryCtx = document.getElementById('categoryChart');
    if (categoryCtx) {
        new Chart(categoryCtx, {
            type: 'bar',
            data: {
                labels: categoryRows.map((r) => r.label),
                datasets: [{
                    label: 'Tasks',
                    data: categoryRows.map((r) => Number(r.total)),
                    backgroundColor: categoryRows.map((_, i) => neutralSeries[i % neutralSeries.length]),
                    borderRadius: 2,
                    barThickness: 18,
                }],
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                },
                scales: {
                    x: { beginAtZero: true, ticks: { precision: 0 } },
                    y: { grid: { display: false } },
                },
            },
        });
    }

    const monthlyRows = Array.isArray(payload.monthly) ? payload.monthly : [];
    const monthlyCtx = document.getElementById('monthlyChart');
    if (monthlyCtx) {
        new Chart(monthlyCtx, {
            type: 'bar',
            data: {
                labels: monthlyRows.map((r) => r.month_key),
                datasets: [
                    {
                        label: 'Created',
                        data: monthlyRows.map((r) => Number(r.created_count)),
                        backgroundColor: '#d4d4d8',
                        borderRadius: 2,
                    },
                    {
                        label: 'Completed',
                        data: monthlyRows.map((r) => Number(r.completed_count)),
                        backgroundColor: '#18181b',
                        borderRadius: 2,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { boxWidth: 10, boxHeight: 10, padding: 14 },
                    },
                },
                scales: {
                    x: { grid: { display: false } },
                    y: { beginAtZero: true, ticks: { precision: 0 } },
                },
            },
        });
    }
});
