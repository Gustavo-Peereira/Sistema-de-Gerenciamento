/**
 * Shell Pastoral Social — menu mobile
 */
(function () {
    'use strict';

    function init() {
        var toggle = document.getElementById('ps-sidebar-toggle');
        var sidebar = document.getElementById('ps-sidebar');
        var backdrop = document.getElementById('ps-sidebar-backdrop');
        if (!toggle || !sidebar) return;

        function open() {
            sidebar.classList.add('open');
            if (backdrop) backdrop.classList.add('show');
            document.body.style.overflow = 'hidden';
        }

        function close() {
            sidebar.classList.remove('open');
            if (backdrop) backdrop.classList.remove('show');
            document.body.style.overflow = '';
        }

        toggle.addEventListener('click', function () {
            if (sidebar.classList.contains('open')) close();
            else open();
        });

        if (backdrop) {
            backdrop.addEventListener('click', close);
        }

        sidebar.querySelectorAll('.ps-nav__link').forEach(function (link) {
            link.addEventListener('click', function () {
                if (window.innerWidth < 992) close();
            });
        });

        window.addEventListener('resize', function () {
            if (window.innerWidth >= 992) close();
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
