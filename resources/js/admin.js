import 'bootstrap/dist/js/bootstrap.bundle.min.js';
import 'admin-lte/dist/js/adminlte.js';
import Chart from 'chart.js/auto';

if (document.querySelector('[data-extraction]')) {
    import('./extraction-document.js').catch((reason) => {
        console.error('Remplissage automatique indisponible.', reason);
    });
}

if (document.querySelector('[data-similarite]')) {
    import('./similarite.js').catch((reason) => {
        console.error('Détection de similarité indisponible.', reason);
    });
}

const chartCanvas = document.getElementById('memoires-par-filiere');
const chartDataElement = document.getElementById('memoires-par-filiere-data');

if (chartCanvas instanceof HTMLCanvasElement && chartDataElement instanceof HTMLScriptElement) {
    const chartData = JSON.parse(chartDataElement.textContent ?? '{}');
    const palette = ['#2563eb', '#14b8a6', '#f59e0b', '#8b5cf6', '#f43f5e', '#0ea5e9'];
    const total = chartData.values.reduce((sum, value) => sum + Number(value), 0);

    new Chart(chartCanvas, {
        type: 'doughnut',
        data: {
            labels: chartData.labels,
            datasets: [{
                label: 'Mémoires',
                data: chartData.values,
                backgroundColor: chartData.values.map((_, index) => palette[index % palette.length]),
                borderColor: '#fff',
                borderWidth: 4,
                borderRadius: 5,
                hoverOffset: 8,
                spacing: 3,
            }],
        },
        options: {
            cutout: '70%',
            maintainAspectRatio: false,
            responsive: true,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        color: '#475569',
                        usePointStyle: true,
                        pointStyle: 'circle',
                        boxWidth: 10,
                        padding: 16,
                        font: { size: 13 },
                    },
                },
                tooltip: {
                    callbacks: {
                        label(context) {
                            const count = Number(context.raw) || 0;
                            const share = total ? Math.round((count / total) * 100) : 0;

                            return ` ${context.label}: ${count} · ${share}%`;
                        },
                    },
                },
            },
        },
        plugins: [{
            id: 'doughnut-center-total',
            afterDraw(chart) {
                const { ctx, chartArea } = chart;
                if (!chartArea) {
                    return;
                }

                const centerX = (chartArea.left + chartArea.right) / 2;
                const centerY = (chartArea.top + chartArea.bottom) / 2;

                ctx.save();
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                ctx.fillStyle = '#17243b';
                ctx.font = '700 28px sans-serif';
                ctx.fillText(new Intl.NumberFormat('fr-FR').format(total), centerX, centerY - 9);
                ctx.fillStyle = '#64748b';
                ctx.font = '500 12px sans-serif';
                ctx.fillText('mémoires', centerX, centerY + 15);
                ctx.restore();
            },
        }],
    });
}

const userRoleSelect = document.querySelector('[data-user-role]');

if (userRoleSelect instanceof HTMLSelectElement) {
    const roleDependentFields = document.querySelectorAll('[data-required-roles]');

    const updateRequiredFields = () => {
        roleDependentFields.forEach((field) => {
            const requiredRoles = field.dataset.requiredRoles.split(',');
            const hasExistingValue = field.dataset.optionalIfExisting === 'true'
                && field.dataset.hasExistingValue === 'true';
            field.required = requiredRoles.includes(userRoleSelect.value) && !hasExistingValue;
        });
    };

    userRoleSelect.addEventListener('change', updateRequiredFields);
    updateRequiredFields();
}
