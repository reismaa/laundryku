    </main><!-- end main-content -->
</div><!-- end d-flex -->

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<!-- Chart.js (untuk dashboard) -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Otomatis tutup alert setelah 3 detik
setTimeout(function() {
    let alerts = document.querySelectorAll('.alert-dismissible');
    alerts.forEach(function(alert) {
        new bootstrap.Alert(alert).close();
    });
}, 3000);
</script>
</body>
</html>
