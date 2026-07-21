    </main><!-- /.main-wrapper -->
<?php if (!empty($loja_use_sidebar)): ?>
    </div><!-- /.loja-main -->
</div><!-- /.loja-app -->
<?php endif; ?>
<?php if (!empty($loja_pdv_layout)): ?>
</div><!-- /.pdv-shell -->
<?php endif; ?>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    function garantirModalNoBody(modal) {
        if (!modal || !modal.classList || !modal.classList.contains('modal')) {
            return;
        }
        modal.addEventListener('show.bs.modal', function () {
            if (modal.parentElement !== document.body) {
                document.body.appendChild(modal);
            }
        });
    }

    document.querySelectorAll('.modal').forEach(garantirModalNoBody);

    var sidebar = document.getElementById('lojaSidebar');
    var toggle = document.getElementById('lojaSidebarToggle');
    var backdrop = document.getElementById('lojaSidebarBackdrop');

    function setSidebarOpen(open) {
        if (!sidebar) return;
        sidebar.classList.toggle('is-open', open);
        if (backdrop) backdrop.classList.toggle('show', open);
        document.body.classList.toggle('loja-sidebar-open', open);
        if (toggle) toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    if (toggle && sidebar) {
        toggle.addEventListener('click', function () {
            setSidebarOpen(!sidebar.classList.contains('is-open'));
        });
    }

    if (backdrop) {
        backdrop.addEventListener('click', function () {
            setSidebarOpen(false);
        });
    }

    document.querySelectorAll('.loja-sidebar-link').forEach(function (link) {
        link.addEventListener('click', function () {
            if (window.innerWidth < 992) {
                setSidebarOpen(false);
            }
        });
    });

    var currentPage = window.location.pathname.split('/').pop();
    document.querySelectorAll('.loja-sidebar-link').forEach(function (item) {
        var href = item.getAttribute('href');
        if (href && href === currentPage) {
            item.classList.add('active');
        }
    });

    window.addEventListener('resize', function () {
        if (window.innerWidth >= 992) {
            setSidebarOpen(false);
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
