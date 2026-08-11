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
                // Ignore alerts that are clearly static UI panels (e.g. they contain forms or tables)
                if (alert.querySelector('form') || alert.querySelector('table')) return;
                
                // Get message HTML
                const message = alert.innerHTML.trim();
                if (!message) return;
                
                let icon = 'info';
                let title = 'Informasi';
                if (alert.classList.contains('alert-success')) { icon = 'success'; title = 'Berhasil!'; }
                else if (alert.classList.contains('alert-danger')) { icon = 'error'; title = 'Terjadi Kesalahan!'; }
                else if (alert.classList.contains('alert-warning')) { icon = 'warning'; title = 'Perhatian!'; }
                
                msgs.push({ title, html: message, icon });
                
                // Sembunyikan alert HTML aslinya
                alert.style.display = 'none';
            });
            
            if (msgs.length > 0) {
                // Remove success/error parameters from URL so popup doesn't reappear on refresh
                if (window.history.replaceState) {
                    const url = new URL(window.location);
                    if (url.searchParams.has('success') || url.searchParams.has('error') || url.searchParams.has('msg') || url.searchParams.has('delete')) {
                        url.searchParams.delete('success');
                        url.searchParams.delete('error');
                        url.searchParams.delete('msg');
                        url.searchParams.delete('delete');
                        window.history.replaceState({path: url.href}, '', url.href);
                    }
                }

                // Function to chain Swal pop-ups if there are multiple messages
                let i = 0;
                const showNext = () => {
                    if (i < msgs.length) {
                        const m = msgs[i++];
                        Swal.fire({
                            title: m.title,
                            html: m.html,
                            icon: m.icon,
                            width: '500px',
                            confirmButtonText: 'OK',
                            confirmButtonColor: '#3b82f6'
                        }).then(showNext);
                    }
                };
                showNext();
            }

            // Event Delegation for SweetAlert Delete Confirmation
            document.body.addEventListener('click', function(e) {
                // For links with .btn-delete
                const btnDelete = e.target.closest('.btn-delete');
                if (btnDelete) {
                    e.preventDefault();
                    const url = btnDelete.getAttribute('href');
                    Swal.fire({
                        title: 'Apakah Anda Yakin?',
                        text: 'Data yang dihapus tidak dapat dikembalikan!',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#d33',
                        cancelButtonColor: '#6c757d',
                        confirmButtonText: 'Ya, Hapus!',
                        cancelButtonText: 'Batal'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            window.location.href = url;
                        }
                    });
                }
            });

            document.body.addEventListener('submit', function(e) {
                // For forms with .delete-form
                if (e.target.classList && e.target.classList.contains('delete-form')) {
                    e.preventDefault();
                    const form = e.target;
                    Swal.fire({
                        title: 'Apakah Anda Yakin?',
                        text: 'Data yang dihapus tidak dapat dikembalikan!',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#d33',
                        cancelButtonColor: '#6c757d',
                        confirmButtonText: 'Ya, Hapus!',
                        cancelButtonText: 'Batal'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            form.submit();
                        }
                    });
                }

                // For forms with .approve-form
                if (e.target.classList && e.target.classList.contains('approve-form')) {
                    e.preventDefault();
                    const form = e.target;
                    Swal.fire({
                        title: 'Konfirmasi Persetujuan',
                        text: 'Apakah Anda yakin ingin menyetujui secara massal? Aksi ini akan mengubah status calon penerima menjadi Disetujui.',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#28a745',
                        cancelButtonColor: '#6c757d',
                        confirmButtonText: 'Ya, Setujui!',
                        cancelButtonText: 'Batal'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            form.submit();
                        }
                    });
                }
            });
        });
    </script>

    <script src="<?= base_url('assets/plugins/simple-datatables/simple-datatables.js') ?>" type="text/javascript"></script>
    <script src="<?= base_url('assets/js/app.js') ?>?v=<?= time() ?>"></script>
    <script>
        // Notification functions
        function toggleNotif(e) {
            e.preventDefault();
            const dropdown = document.getElementById('notifDropdown');
            dropdown.style.display = dropdown.style.display === 'none' ? 'block' : 'none';
        }

        document.addEventListener('click', function(e) {
            const bell = document.querySelector('.notif-bell');
            const dropdown = document.getElementById('notifDropdown');
            if (bell && dropdown && !bell.contains(e.target) && !dropdown.contains(e.target)) {
                dropdown.style.display = 'none';
            }
        });

        function markRead(e, id, link) {
            e.preventDefault();
            fetch('<?= base_url("ajax/notifikasi.php") ?>', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'action=mark_read&id=' + id
            }).then(() => {
                if (link && link !== '#' && link !== 'null' && link !== window.location.href) {
                    window.location.href = link;
                } else {
                    window.location.reload();
                }
            });
        }

        function markAllRead(e) {
            e.preventDefault();
            fetch('<?= base_url("ajax/notifikasi.php") ?>', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'action=mark_all_read'
            }).then(() => {
                window.location.reload();
            });
        }

        // Kustomisasi pesan error validasi HTML5 form
        document.addEventListener('DOMContentLoaded', function() {
            const requiredElements = document.querySelectorAll('input[required], select[required], textarea[required]');
            requiredElements.forEach(el => {
                el.addEventListener('invalid', function(e) {
                    if (this.validity.valueMissing) {
                        this.setCustomValidity('Harap Isi Bidang Ini');
                    }
                });
                
                // Clear custom validity on change/input so the form can submit
                const clearValidity = function() {
                    this.setCustomValidity('');
                };
                el.addEventListener('input', clearValidity);
                el.addEventListener('change', clearValidity);
            });
        });
    </script>
</body>
</html>
