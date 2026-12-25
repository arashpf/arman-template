{{-- fix98: diagnostic badge + front-captured normalized baseline. fix97: design zoom lock for ALL Chrome zoom levels (25%-500%).
     html zoom = lock% * baselineDPR / nowDPR, applied with !important
     and re-applied every 100ms + on resize/DPR/storage change, so no
     later custom code or missed event can leave part of the page (e.g.
     the custom header) uncompensated. Baseline captured at lock click
     in builder panel; front captures+saves it if missing (same key,
     same origin). No width, no transform, no badge. Local/LAN only. --}}
@if(\App\Support\LocalPreview::isBuilderPreview())
<script>
(function () {
    var KEY = 'arman_design_zoom_lock';
    var state = { percent: 100, locked: false, baselineDpr: null };
    function clamp(v) { v = parseInt(v, 10); if (isNaN(v)) v = 100; return Math.min(125, Math.max(50, v)); }
    function cleanup() {
        var root = document.documentElement;
        root.style.removeProperty('--arman-zl-comp');
        root.removeAttribute('data-arman-zl');
        root.style.removeProperty('overflow-x');
        if (document.body) {
            ['transform','transform-origin','width','margin-left','margin-right','height','overflow-x'].forEach(function (p) {
                document.body.style.removeProperty(p);
            });
        }
        document.querySelectorAll('[data-arman-zl-compensate]').forEach(function (section) {
            section.removeAttribute('data-arman-zl-compensate');
            section.style.removeProperty('display');
        });
    }
    function load() {
        try {
            var raw = JSON.parse(localStorage.getItem(KEY) || '{}');
            state = { percent: clamp(raw.percent), locked: !!raw.locked,
                baselineDpr: (typeof raw.baselineDpr === 'number' && raw.baselineDpr > 0) ? raw.baselineDpr : null };
        } catch (e) {}
    }
    function badge(text) {
        if (!document.body) return;
        var el = document.getElementById('arman-zl-badge');
        if (!el) { el = document.createElement('div'); el.id='arman-zl-badge';
            el.style.cssText='position:fixed;left:8px;bottom:8px;z-index:2147483647;background:#0f172a;color:#fff;font:12px monospace;padding:4px 8px;border-radius:6px;direction:ltr;opacity:.92';
            document.body.appendChild(el); }
        el.textContent = text;
    }
    var cleaned = false;
    function apply() {
        if (!cleaned) { cleanup(); cleaned = true; }
        load();
        if (!state.locked) { document.documentElement.style.removeProperty('zoom'); badge('ZL off | nowDPR '+(window.devicePixelRatio||1)+' | innerWidth '+window.innerWidth); return; }
        var nowDpr = window.devicePixelRatio || 1;
        if (!state.baselineDpr) {
            state.baselineDpr = nowDpr;
            try { localStorage.setItem(KEY, JSON.stringify(state)); } catch (e) {}
        }
        var zoom = (state.percent / 100) * (state.baselineDpr / nowDpr);
        if (isFinite(zoom) && zoom > 0) {
            document.documentElement.style.setProperty('zoom', String(zoom), 'important');
        }
        badge('ZL lock '+state.percent+'% | baseDPR '+state.baselineDpr+' | nowDPR '+nowDpr+' | zoom '+zoom.toFixed(3)+' | innerWidth '+window.innerWidth);
    }
    setInterval(apply, 100);
    window.addEventListener('storage', function (e) { if (e.key === KEY) { load(); apply(); } });
    window.addEventListener('resize', apply);
    if (window.visualViewport) window.visualViewport.addEventListener('resize', apply);
    (function watchDpr() {
        try {
            var mq = window.matchMedia('(resolution: ' + (window.devicePixelRatio || 1) + 'dppx)');
            var onChange = function () { apply(); watchDpr(); };
            if (mq.addEventListener) mq.addEventListener('change', onChange, { once: true });
            else if (mq.addListener) mq.addListener(onChange);
        } catch (e) {}
    })();
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { cleaned = false; apply(); });
    load(); apply();
})();
</script>
@endif
