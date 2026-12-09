// ============================================================
// SIDESA - Main JavaScript
// ============================================================

document.addEventListener('DOMContentLoaded', function () {
    // Sidebar toggle
    const toggleBtn = document.getElementById('toggleSidebar');
    const sidebar   = document.getElementById('sidebar');
    const body      = document.body;

    if (toggleBtn) {
        toggleBtn.addEventListener('click', function () {
            if (window.innerWidth <= 992) {
                sidebar.classList.toggle('show');
            } else {
                body.classList.toggle('sidebar-collapsed');
            }
        });
    }

    // Close sidebar on overlay click (mobile)
    document.addEventListener('click', function (e) {
        if (window.innerWidth <= 992 && sidebar && sidebar.classList.contains('show')) {
            if (!sidebar.contains(e.target) && e.target !== toggleBtn) {
                sidebar.classList.remove('show');
            }
        }
    });

    // Auto-dismiss alerts
    setTimeout(function () {
        document.querySelectorAll('.alert.auto-dismiss').forEach(function (a) {
            a.classList.remove('show');
        });
    }, 5000);

    // Confirm delete
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            if (!confirm(this.dataset.confirm || 'Yakin ingin menghapus?')) {
                e.preventDefault();
            }
        });
    });

    // Number formatting
    document.querySelectorAll('.format-rupiah').forEach(function (el) {
        const num = parseFloat(el.textContent.replace(/[^0-9.]/g, ''));
        if (!isNaN(num)) {
            el.textContent = 'Rp ' + num.toLocaleString('id-ID');
        }
    });

    // Initialize tooltips
    const tooltipEls = document.querySelectorAll('[data-bs-toggle="tooltip"]');
    tooltipEls.forEach(function (el) {
        new bootstrap.Tooltip(el);
    });

    // DataTable-like sorting (simple)
    document.querySelectorAll('.sortable th').forEach(function (th) {
        th.style.cursor = 'pointer';
        th.addEventListener('click', function () {
            sortTable(this);
        });
    });
});

function sortTable(th) {
    const table = th.closest('table');
    const idx   = Array.from(th.parentNode.children).indexOf(th);
    const asc   = th.dataset.sortDir !== 'asc';
    th.dataset.sortDir = asc ? 'asc' : 'desc';
    const rows  = Array.from(table.querySelectorAll('tbody tr'));
    rows.sort(function (a, b) {
        const va = a.cells[idx]?.textContent.trim() || '';
        const vb = b.cells[idx]?.textContent.trim() || '';
        const na = parseFloat(va.replace(/[^0-9.,-]/g, '').replace(',', '.'));
        const nb = parseFloat(vb.replace(/[^0-9.,-]/g, '').replace(',', '.'));
        if (!isNaN(na) && !isNaN(nb)) return asc ? na - nb : nb - na;
        return asc ? va.localeCompare(vb, 'id') : vb.localeCompare(va, 'id');
    });
    rows.forEach(function (r) { table.querySelector('tbody').appendChild(r); });
}

// AJAX helper
function ajaxPost(url, data, cb) {
    fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        body: JSON.stringify(data)
    }).then(function (r) { return r.json(); }).then(cb).catch(function (err) {
        console.error('AJAX error:', err);
    });
}

function ajaxGet(url, cb) {
    fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function (r) { return r.json(); }).then(cb)
        .catch(function (err) { console.error('AJAX error:', err); });
}

// Chart helper
function makeBarChart(canvasId, labels, datasets, options) {
    const ctx = document.getElementById(canvasId);
    if (!ctx) return;
    return new Chart(ctx, {
        type: 'bar',
        data: { labels: labels, datasets: datasets },
        options: Object.assign({
            responsive: true,
            plugins: { legend: { position: 'top' } },
            scales: {
                y: { beginAtZero: true, grid: { color: '#f0f0f0' } },
                x: { grid: { display: false } }
            }
        }, options || {})
    });
}

function makePieChart(canvasId, labels, data, colors) {
    const ctx = document.getElementById(canvasId);
    if (!ctx) return;
    return new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: labels,
            datasets: [{ data: data, backgroundColor: colors || ['#1a6b4a','#2d7d5a','#f0a500','#0891b2','#dc3545','#8b5cf6'] }]
        },
        options: {
            responsive: true,
            plugins: { legend: { position: 'right' } },
            cutout: '65%'
        }
    });
}

function makeLineChart(canvasId, labels, datasets) {
    const ctx = document.getElementById(canvasId);
    if (!ctx) return;
    return new Chart(ctx, {
        type: 'line',
        data: { labels: labels, datasets: datasets },
        options: {
            responsive: true,
            plugins: { legend: { position: 'top' } },
            scales: {
                y: { beginAtZero: true, grid: { color: '#f0f0f0' } },
                x: { grid: { display: false } }
            },
            elements: { line: { tension: 0.4 } }
        }
    });
}

// Print function
function printPage() {
    window.print();
}

// Export table to CSV
function exportTableCSV(tableId, filename) {
    const table = document.getElementById(tableId);
    if (!table) return;
    let csv = [];
    table.querySelectorAll('tr').forEach(function (row) {
        let cols = [];
        row.querySelectorAll('td, th').forEach(function (col) {
            cols.push('"' + col.innerText.replace(/"/g, '""') + '"');
        });
        csv.push(cols.join(','));
    });
    const blob = new Blob([csv.join('\n')], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = (filename || 'export') + '.csv';
    link.click();
}

// Image preview
function previewImage(input, previewId) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function (e) {
            const img = document.getElementById(previewId);
            if (img) { img.src = e.target.result; img.style.display = 'block'; }
        };
        reader.readAsDataURL(input.files[0]);
    }
}

// Format currency input
document.querySelectorAll('.currency-input').forEach(function (el) {
    el.addEventListener('input', function () {
        let val = this.value.replace(/[^0-9]/g, '');
        this.value = val ? parseInt(val).toLocaleString('id-ID') : '';
    });
});
