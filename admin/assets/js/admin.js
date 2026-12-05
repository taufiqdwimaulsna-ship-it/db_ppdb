(function () {
    'use strict';

    var sidebar = document.getElementById('adminSidebar');
    var backdrop = document.getElementById('sidebarBackdrop');
    var openButton = document.getElementById('sidebarToggle');
    var closeButton = document.getElementById('sidebarClose');

    function setSidebarOpen(isOpen) {
        if (!sidebar || !backdrop) return;
        sidebar.classList.toggle('is-open', isOpen);
        backdrop.classList.toggle('is-open', isOpen);
        document.body.classList.toggle('sidebar-open', isOpen);
    }

    if (openButton) openButton.addEventListener('click', function () { setSidebarOpen(true); });
    if (closeButton) closeButton.addEventListener('click', function () { setSidebarOpen(false); });
    if (backdrop) backdrop.addEventListener('click', function () { setSidebarOpen(false); });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') setSidebarOpen(false);
    });

    document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
        button.addEventListener('click', function () {
            var input = button.parentElement.querySelector('input');
            if (!input) return;
            var reveal = input.type === 'password';
            input.type = reveal ? 'text' : 'password';
            button.setAttribute('aria-label', reveal ? 'Sembunyikan password' : 'Tampilkan password');
            button.innerHTML = '<i class="bi ' + (reveal ? 'bi-eye-slash' : 'bi-eye') + '"></i>';
        });
    });

    document.querySelectorAll('[data-dismiss-alert]').forEach(function (button) {
        button.addEventListener('click', function () {
            var alert = button.closest('.admin-alert');
            if (alert) alert.remove();
        });
    });

    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.getAttribute('data-confirm'))) event.preventDefault();
        });
    });

    document.querySelectorAll('[data-print]').forEach(function (button) {
        button.addEventListener('click', function () { window.print(); });
    });

    document.querySelectorAll('[data-chart]').forEach(function (canvas) {
        if (typeof window.Chart !== 'function') return;
        var labels;
        var values;
        try {
            labels = JSON.parse(canvas.getAttribute('data-labels') || '[]');
            values = JSON.parse(canvas.getAttribute('data-values') || '[]');
        } catch (error) {
            console.error('Grafik admin memiliki data yang tidak valid.', error);
            return;
        }
        var isBar = canvas.getAttribute('data-chart') === 'bar';
        var colors = (canvas.getAttribute('data-colors') || '').split(',').filter(Boolean);
        new window.Chart(canvas, {
            type: isBar ? 'bar' : 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: canvas.getAttribute('data-dataset-label') || 'Pendaftar',
                    data: values,
                    borderColor: colors.length ? colors : '#2563eb',
                    backgroundColor: colors.length ? colors.map(function (color) { return color + 'cc'; }) : (isBar ? 'rgba(37,99,235,.75)' : 'rgba(37,99,235,.12)'),
                    borderWidth: 2,
                    fill: !isBar,
                    tension: .36,
                    pointRadius: 3,
                    pointHoverRadius: 5,
                    borderRadius: isBar ? 5 : 0,
                    maxBarThickness: 30
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: { backgroundColor: '#102b4b', padding: 10, titleFont: { family: 'Plus Jakarta Sans' }, bodyFont: { family: 'Plus Jakarta Sans' } }
                },
                scales: {
                    x: { grid: { display: false }, border: { display: false }, ticks: { color: '#91a0af', font: { family: 'Plus Jakarta Sans', size: 9 } } },
                    y: { beginAtZero: true, grid: { color: '#eef2f6' }, border: { display: false }, ticks: { precision: 0, color: '#91a0af', font: { family: 'Plus Jakarta Sans', size: 9 } } }
                }
            }
        });
    });
}());
