{{--
    Accessibility scripts (v5), vanilla JS only. Include once before
    </body> in the front layout:

        @include('front.partials.a11y-scripts')

    1) Keyboard navigation for the main menu: submenu parents get
       aria-haspopup/aria-expanded, ArrowDown opens + focuses first item,
       Escape closes and returns focus, focus leaving the item closes it.
       Works with the existing markup (nav link + sibling submenu span)
       and with explicit hooks: [data-a11y-menu] > [data-a11y-submenu].
    2) Cart modal / dialogs: [data-mini-cart] panel and any
       [role="dialog"][aria-modal="true"] get a focus trap while open,
       Escape closes, focus returns to the opener.
    3) window.ArmanA11y.announce(message) — polite live-region updates
       (e.g. "به سبد خرید اضافه شد") for screen readers.
--}}
<div class="sr-only" role="status" aria-live="polite" data-a11y-live></div>
<script>
(function () {
    'use strict';
    var live = document.querySelector('[data-a11y-live]');
    window.ArmanA11y = window.ArmanA11y || {};
    window.ArmanA11y.announce = function (message) {
        if (!live || !message) return;
        live.textContent = '';
        window.setTimeout(function () { live.textContent = message; }, 30);
    };

    function focusable(root) {
        return Array.prototype.slice.call(root.querySelectorAll(
            'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]),' +
            ' textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
        )).filter(function (el) { return el.offsetParent !== null || el === document.activeElement; });
    }

    /* ---------- Main-menu keyboard navigation ---------- */
    document.querySelectorAll('nav').forEach(function (nav) {
        nav.querySelectorAll('a, button').forEach(function (link) {
            var wrap = link.parentElement;
            if (!wrap) return;
            var submenu = wrap.querySelector(':scope > [data-a11y-submenu], :scope > span, :scope > ul');
            if (!submenu || submenu === link || !submenu.querySelector('a')) return;
            submenu.setAttribute('data-a11y-submenu', '');
            link.setAttribute('aria-haspopup', 'true');
            link.setAttribute('aria-expanded', 'false');
            if (!submenu.id) submenu.id = 'a11y-submenu-' + Math.random().toString(36).slice(2, 8);
            link.setAttribute('aria-controls', submenu.id);

            function open(focusFirst) {
                submenu.classList.add('a11y-open');
                link.setAttribute('aria-expanded', 'true');
                if (focusFirst) {
                    var first = submenu.querySelector('a, button');
                    if (first) first.focus();
                }
            }
            function close(returnFocus) {
                submenu.classList.remove('a11y-open');
                link.setAttribute('aria-expanded', 'false');
                if (returnFocus) link.focus();
            }
            link.addEventListener('keydown', function (event) {
                if (event.key === 'ArrowDown' || event.key === ' ') {
                    if (event.key === ' ') event.preventDefault();
                    open(true);
                } else if (event.key === 'Escape') {
                    close(false);
                }
            });
            wrap.addEventListener('focusin', function () { open(false); });
            wrap.addEventListener('focusout', function (event) {
                if (!wrap.contains(event.relatedTarget)) close(false);
            });
            submenu.addEventListener('keydown', function (event) {
                var items = focusable(submenu);
                var index = items.indexOf(document.activeElement);
                if (event.key === 'Escape') {
                    event.preventDefault();
                    close(true);
                } else if (event.key === 'ArrowDown' && index > -1) {
                    event.preventDefault();
                    (items[index + 1] || items[0]).focus();
                } else if (event.key === 'ArrowUp' && index > -1) {
                    event.preventDefault();
                    (items[index - 1] || items[items.length - 1]).focus();
                } else if (event.key === 'Home' && items.length) {
                    event.preventDefault();
                    items[0].focus();
                } else if (event.key === 'End' && items.length) {
                    event.preventDefault();
                    items[items.length - 1].focus();
                }
            });
        });
    });

    /* ---------- Cart modal / dialog focus trap ---------- */
    function trap(container, opener) {
        function onKeydown(event) {
            if (container.hidden || container.getAttribute('aria-hidden') === 'true') return;
            if (event.key === 'Escape') {
                event.preventDefault();
                var toggle = opener || container.querySelector('[data-a11y-close]');
                if (toggle && toggle !== container) toggle.click();
                container.hidden = true;
                if (opener) opener.focus();
                return;
            }
            if (event.key !== 'Tab') return;
            var items = focusable(container);
            if (!items.length) return;
            var first = items[0];
            var last = items[items.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
        container.addEventListener('keydown', onKeydown);
    }

    document.querySelectorAll('[data-mini-cart]').forEach(function (root) {
        var toggle = root.querySelector('[data-mini-cart-toggle]');
        var panel = root.querySelector('[data-mini-cart-panel]');
        if (!panel) return;
        panel.setAttribute('role', 'dialog');
        panel.setAttribute('aria-modal', 'false');
        if (toggle && !panel.getAttribute('aria-label')) {
            panel.setAttribute('aria-label', toggle.getAttribute('aria-label') || 'پنل کناری');
        }
        trap(panel, toggle);
    });
    document.querySelectorAll('[role="dialog"][aria-modal="true"], [data-a11y-dialog]').forEach(function (dialog) {
        trap(dialog, null);
    });
})();
</script>
