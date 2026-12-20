// Arman front-end intentionally uses no JS framework (vanilla only).
(function () {
    'use strict';

    // حالت تاریک: انتخاب کاربر در localStorage؛ پیش‌فرض از تنظیم مدیر/سیستم.
    var root = document.documentElement;
    try {
        var saved = localStorage.getItem('arman_color_mode');
        if (saved === 'dark') root.classList.add('dark');
        if (saved === 'light') root.classList.remove('dark');
    } catch (e) { /* حریم خصوصی مرورگر */ }

    document.addEventListener('click', function (event) {
        var toggle = event.target.closest('[data-arman-dark-toggle]');
        if (toggle) {
            var dark = root.classList.toggle('dark');
            toggle.setAttribute('aria-pressed', dark ? 'true' : 'false');
            try { localStorage.setItem('arman_color_mode', dark ? 'dark' : 'light'); } catch (e) {}
            return;
        }

        // پیش‌نمایش دستگاه: دکمه‌ها با data-device و قاب با data-device-frame.
        var deviceBtn = event.target.closest('[data-arman-device]');
        if (deviceBtn) {
            var scope = deviceBtn.closest('[data-arman-device-scope]') || document;
            var frame = scope.querySelector('[data-arman-device-frame]');
            if (frame) {
                frame.classList.remove('device-frame--mobile', 'device-frame--tablet', 'device-frame--desktop');
                frame.classList.add('device-frame--' + deviceBtn.getAttribute('data-arman-device'));
            }
            scope.querySelectorAll('[data-arman-device]').forEach(function (btn) {
                btn.setAttribute('aria-pressed', btn === deviceBtn ? 'true' : 'false');
            });
        }
    });

    // خطای فرم: فوکوس روی خلاصه خطا تا کاربر کیبورد/صفحه‌خوان گم نشود.
    var formErrors = document.querySelector('[data-form-errors]');
    if (formErrors) formErrors.focus({ preventScroll: false });

    // جستجو/دستور سریع: فیلتر زنده فهرست لینک‌ها با data-quick-search.
    document.querySelectorAll('[data-arman-quick-search]').forEach(function (input) {
        var list = document.querySelector(input.getAttribute('data-arman-quick-search'));
        if (!list) return;
        input.addEventListener('input', function () {
            var q = input.value.trim().toLowerCase();
            list.querySelectorAll('[data-search-text]').forEach(function (item) {
                item.hidden = q !== '' && item.getAttribute('data-search-text').toLowerCase().indexOf(q) === -1;
            });
        });
    });
})();
