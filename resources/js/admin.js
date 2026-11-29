import 'bootstrap/dist/js/bootstrap.bundle.min.js';
import 'admin-lte/dist/js/adminlte.js';
import Chart from 'chart.js/auto';

const chartCanvas = document.getElementById('memoires-par-filiere');
const chartDataElement = document.getElementById('memoires-par-filiere-data');

if (chartCanvas instanceof HTMLCanvasElement && chartDataElement instanceof HTMLScriptElement) {
    const chartData = JSON.parse(chartDataElement.textContent ?? '{}');

    new Chart(chartCanvas, {
        type: 'bar',
        data: {
            labels: chartData.labels,
            datasets: [{
                label: 'Mémoires',
                data: chartData.values,
                backgroundColor: '#0d6efd',
                borderRadius: 4,
                maxBarThickness: 36,
            }],
        },
        options: {
            indexAxis: 'y',
            maintainAspectRatio: false,
            responsive: true,
            scales: {
                x: {
                    beginAtZero: true,
                    ticks: {
                        precision: 0,
                        stepSize: 1,
                    },
                },
                y: {
                    grid: {
                        display: false,
                    },
                },
            },
            plugins: {
                legend: {
                    display: false,
                },
            },
        },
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
