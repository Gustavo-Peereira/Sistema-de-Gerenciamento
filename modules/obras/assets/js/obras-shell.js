/**
 * Shell Sistema de Obras — menu mobile
 */
(function () {
    'use strict';

    function init() {
        var toggle = document.getElementById('ob-sidebar-toggle');
        var sidebar = document.getElementById('ob-sidebar');
        var backdrop = document.getElementById('ob-sidebar-backdrop');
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

        sidebar.querySelectorAll('.ob-nav__link').forEach(function (link) {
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
