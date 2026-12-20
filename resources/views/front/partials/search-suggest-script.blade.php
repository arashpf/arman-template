{{-- Vanilla-JS live search suggestions (v8): every [data-suggest] input,
     debounced, abortable, locale-aware endpoint, screen-reader count. --}}
<script>
(function () {
    'use strict';
    if (!window.fetch) return;
    var isEn = document.documentElement.lang === 'en';
    var endpoint = (isEn ? '/en' : '') + '/search/suggest';
    // The /en mirror is optional; fall back to the fa endpoint on 404.
    document.querySelectorAll('[data-suggest]').forEach(function (input) {
        var listId = input.getAttribute('list');
        var list = listId ? document.getElementById(listId) : null;
        if (!list) return;
        var timer = null, last = '', controller = null;
        input.addEventListener('input', function () {
            var q = input.value.trim();
            if (q.length < 2 || q === last) return;
            clearTimeout(timer);
            timer = setTimeout(function () {
                last = q;
                if (controller) controller.abort();
                controller = window.AbortController ? new AbortController() : null;
                var options = { headers: { 'Accept': 'application/json' } };
                if (controller) options.signal = controller.signal;
                fetch(endpoint + '?q=' + encodeURIComponent(q), options)
                    .then(function (r) {
                        if (r.status === 404 && endpoint !== '/search/suggest') {
                            endpoint = '/search/suggest';
                            return fetch(endpoint + '?q=' + encodeURIComponent(q), options);
                        }
                        return r;
                    })
                    .then(function (r) { return r.ok ? r.json() : { results: [] }; })
                    .then(function (data) {
                        list.innerHTML = '';
                        var results = data.results || [];
                        results.forEach(function (item) {
                            var option = document.createElement('option');
                            option.value = item.title;
                            option.label = item.type;
                            list.appendChild(option);
                        });
                        if (window.ArmanA11y && results.length) {
                            window.ArmanA11y.announce(isEn
                                ? results.length + ' suggestions available'
                                : results.length + ' پیشنهاد جستجو موجود است');
                        }
                    })
                    .catch(function () { /* suggestions are best-effort */ });
            }, 250);
        });
    });
})();
</script>
