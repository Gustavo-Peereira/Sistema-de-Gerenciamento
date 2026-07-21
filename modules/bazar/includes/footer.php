    </main><!-- /.main-wrapper -->
<?php if (!empty($bazar_pdv_layout)): ?>
</div><!-- /.pdv-shell -->
<?php endif; ?>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Fechar alertas automaticamente após 5 segundos
document.addEventListener('DOMContentLoaded', function () {
    var currentPage = window.location.pathname.split('/').pop();
    document.querySelectorAll('.nav-tab-item').forEach(function (item) {
        var href = item.getAttribute('href');
        if (href && href === currentPage) {
            item.classList.add('active');
        }
    });

    setTimeout(function () {
        document.querySelectorAll('.alert.alert-dismissible').forEach(function (el) {
            var bsAlert = bootstrap.Alert.getOrCreateInstance(el);
            bsAlert.close();
        });
    }, 5000);
});
</script>
</body>
</html>
