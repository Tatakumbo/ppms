(function () {
    'use strict';

    /* ---- Mobile sidebar toggle ---- */
    var hamburger = document.getElementById('hamburgerBtn');
    var sidebar = document.getElementById('sidebar');
    var overlay = document.getElementById('sidebarOverlay');

    function closeMenu() {
        if (sidebar) sidebar.classList.remove('sidebar-open');
        if (overlay) overlay.classList.remove('sidebar-open');
    }

    if (hamburger && sidebar) {
        hamburger.addEventListener('click', function () {
            sidebar.classList.toggle('sidebar-open');
            if (overlay) overlay.classList.toggle('sidebar-open');
        });
        if (overlay) overlay.addEventListener('click', closeMenu);
        sidebar.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', closeMenu);
        });
    }

    /* ---- Password visibility toggle ----
       Usage: a .password-field wrapper containing an <input type="password">
       and a <button class="password-toggle"> with .icon-eye / .icon-eye-off svgs. */
    document.querySelectorAll('.password-toggle').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var field = btn.closest('.password-field');
            if (!field) return;
            var input = field.querySelector('input');
            if (!input) return;
            var showing = input.type === 'text';
            input.type = showing ? 'password' : 'text';
            btn.classList.toggle('is-visible', !showing);
            btn.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
            btn.setAttribute('aria-pressed', String(!showing));
        });
    });

    /* ---- Button loading state on form submit ----
       Any submit button inside a <form> gets a spinner + disabled state
       the moment the form is submitted, so navigation/async work always
       shows visible progress instead of a dead click. */
    document.querySelectorAll('form').forEach(function (form) {
        form.addEventListener('submit', function () {
            if (form.dataset.noLoading === 'true') return;
            var submitBtns = form.querySelectorAll('button[type="submit"], button:not([type])');
            submitBtns.forEach(function (btn) {
                if (btn.classList.contains('btn')) {
                    btn.classList.add('is-loading');
                    btn.setAttribute('disabled', 'disabled');
                }
            });
        });
    });

    /* ---- Stat card / alert row stagger on dashboard ----
       Entrance animation timing is already handled in CSS via nth-child
       delays; this just ensures elements added after load (e.g. AJAX)
       could opt in by adding the same class, kept here for extension. */
})();
