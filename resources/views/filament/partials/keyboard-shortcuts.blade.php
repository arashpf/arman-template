{{-- Panel keyboard shortcuts (v8, vanilla JS).
     Include once per panel page; coordinator can also register it
     panel-wide via a Filament render hook (see docs/v8-front-fa.md).
     Shortcuts never fire while typing in a field. --}}
<div data-arman-shortcuts>
    <dialog data-arman-shortcuts-dialog aria-labelledby="arman-shortcuts-title"
            class="rounded-2xl border p-0 shadow-2xl backdrop:bg-black/50" style="max-width:26rem;width:calc(100% - 2rem)">
        <div class="p-6">
            <h2 id="arman-shortcuts-title" class="text-lg font-bold mb-4">میانبرهای کیبورد پنل</h2>
            <table class="w-full text-sm">
                <caption class="sr-only">فهرست میانبرهای کیبورد</caption>
                <tbody>
                    @foreach([
                        ['؟ یا Shift + /', 'نمایش همین راهنما'],
                        ['g سپس h', 'داشبورد'],
                        ['g سپس c', 'شخصی‌ساز قالب'],
                        ['g سپس s', 'راهنمای ساخت اولین سایت'],
                        ['g سپس p', 'برگه‌ها'],
                        ['g سپس o', 'سفارش‌ها'],
                        ['Ctrl/Cmd + K', 'جستجوی پنل (اگر باشد)'],
                        ['Esc', 'بستن این پنجره'],
                    ] as [$keys, $label])
                        <tr class="border-b last:border-0">
                            <th scope="row" class="py-2 text-start font-mono" dir="ltr">{{ $keys }}</th>
                            <td class="py-2">{{ $label }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <button type="button" data-arman-shortcuts-close
                    class="mt-5 rounded-lg bg-primary-600 px-4 py-2 text-sm font-bold text-white">
                بستن (Esc)
            </button>
        </div>
    </dialog>
</div>
<script>
(function () {
    'use strict';
    if (window.__armanShortcuts) return;
    window.__armanShortcuts = true;
    var dialog = document.querySelector('[data-arman-shortcuts-dialog]');
    var lastFocus = null;
    var pendingG = 0;
    var routes = {
        h: '/admin',
        c: '/admin/customizer',
        s: '/admin/getting-started',
        p: '/admin/pages',
        o: '/admin/orders'
    };
    function typing(el) {
        return el && (el.isContentEditable ||
            ['INPUT', 'TEXTAREA', 'SELECT'].indexOf(el.tagName) !== -1);
    }
    function openDialog() {
        if (!dialog || dialog.open) return;
        lastFocus = document.activeElement;
        if (dialog.showModal) dialog.showModal(); else dialog.setAttribute('open', '');
        var close = dialog.querySelector('[data-arman-shortcuts-close]');
        if (close) close.focus();
    }
    function closeDialog() {
        if (!dialog || !dialog.open) return;
        dialog.close();
        if (lastFocus && lastFocus.focus) lastFocus.focus();
    }
    if (dialog) {
        dialog.querySelector('[data-arman-shortcuts-close]')
            .addEventListener('click', closeDialog);
        dialog.addEventListener('click', function (event) {
            if (event.target === dialog) closeDialog();
        });
    }
    document.addEventListener('keydown', function (event) {
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
            var search = document.querySelector(
                'input[type="search"], [data-global-search] input, .fi-global-search input');
            if (search) {
                event.preventDefault();
                search.focus();
                search.select();
            }
            return;
        }
        if (typing(document.activeElement) || event.ctrlKey || event.metaKey || event.altKey) return;
        if (event.key === '?' || event.key === '؟') {
            event.preventDefault();
            openDialog();
            return;
        }
        var now = Date.now();
        if (event.key.toLowerCase() === 'g') {
            pendingG = now;
            return;
        }
        if (pendingG && now - pendingG < 1200 && routes[event.key.toLowerCase()]) {
            event.preventDefault();
            window.location.href = routes[event.key.toLowerCase()];
        }
        pendingG = 0;
    });
})();
</script>
