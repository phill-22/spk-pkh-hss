<?php
// includes/footer.php
?>
            </div> <!-- content-wrapper -->
        </div> <!-- main-content -->
    </div> <!-- wrapper -->

    <!-- SweetAlert2 untuk Pop-up Notification -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            let msgs = [];
            // Target the alert divs that are usually used for flash messages
            const alerts = document.querySelectorAll('.alert-success, .alert-danger, .alert-warning');
            
            alerts.forEach(alert => {
                // Ignore alerts that are clearly static UI panels (e.g. they contain lists or are alert-info)
                if (alert.querySelector('ul') || alert.querySelector('form') || alert.querySelector('table')) return;
                
                // Get message text
                const message = (alert.innerText || alert.textContent).trim();
                if (!message) return;
                
                let icon = 'info';
                let title = 'Informasi';
                if (alert.classList.contains('alert-success')) { icon = 'success'; title = 'Berhasil!'; }
                else if (alert.classList.contains('alert-danger')) { icon = 'error'; title = 'Terjadi Kesalahan!'; }
                else if (alert.classList.contains('alert-warning')) { icon = 'warning'; title = 'Perhatian!'; }
                
                msgs.push({ title, text: message, icon });
                
                // Sembunyikan alert HTML aslinya
                alert.style.display = 'none';
            });
            
            if (msgs.length > 0) {
                // Function to chain Swal pop-ups if there are multiple messages
                let i = 0;
                const showNext = () => {
                    if (i < msgs.length) {
                        const m = msgs[i++];
                        Swal.fire({
                            title: m.title,
                            text: m.text,
                            icon: m.icon,
                            width: '500px',
                            confirmButtonText: 'OK',
                            confirmButtonColor: '#3b82f6'
                        }).then(showNext);
                    }
                };
                showNext();
            }
        });
    </script>

    <script src="<?= base_url('assets/plugins/simple-datatables/simple-datatables.js') ?>" type="text/javascript"></script>
    <script src="<?= base_url('assets/js/app.js') ?>?v=<?= time() ?>"></script>
</body>
</html>
