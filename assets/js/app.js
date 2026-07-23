// assets/js/app.js
document.addEventListener('DOMContentLoaded', function() {
    // Sidebar Toggle
    const toggleBtn = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('sidebar');

    if (toggleBtn && sidebar) {
        toggleBtn.addEventListener('click', function() {
            sidebar.classList.toggle('collapsed');
        });
    }

    // Confirm Delete
    const deleteForms = document.querySelectorAll('.delete-form');
    deleteForms.forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            if (confirm('Apakah Anda yakin ingin menghapus data ini?')) {
                this.submit();
            }
        });
    });

    // Auto dismiss success and danger alerts
    const alerts = document.querySelectorAll('.alert-success, .alert-danger');
    if(alerts.length > 0) {
        setTimeout(() => {
            alerts.forEach(alert => {
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 300);
            });
        }, 5000);
    }

    // Initialize simple-datatables
    if (typeof simpleDatatables !== 'undefined') {
        const dataTables = document.querySelectorAll('.datatable');
        dataTables.forEach(table => {
            const dt = new simpleDatatables.DataTable(table, {
                perPageSelect: [10, 25, 50, 100],
                labels: {
                    placeholder: "Cari data...",
                    perPage: "data per halaman",
                    noRows: "Tidak ada data yang ditemukan",
                    info: "Menampilkan {start} sampai {end} dari {rows} data"
                }
            });
            
            // Add sorting tooltips to headers
            dt.on('datatable.init', () => {
                const wrapper = table.closest('.datatable-wrapper') || table.closest('.dataTable-wrapper');
                if (wrapper) {
                    const headers = wrapper.querySelectorAll('th');
                    headers.forEach(th => {
                        th.setAttribute('title', 'Klik untuk urutkan: Angka (Terkecil ↔ Terbesar) | Teks (A-Z / Terbaru ↔ Terlawas)');
                    });
                }
            });
        });
    }
});
