{{-- fix105: fixed layout width (innerWidth*z/percent) + zoom compensation;
     isolated-page measured constant physical geometry at Chrome zoom 25-500%.
     fix103: per-site stored design zoom lock, applied for ALL visitors
     in any browser (not localStorage/local preview). Percent+locked come
     from DB (DesignZoomLock); html zoom compensation vs browser zoom
     25-500% + mq/vw freeze from fix99/100. No badge on front. --}}
@php $dzl = \App\Support\DesignZoomLock::current(); @endphp
@if($dzl['locked'])
<script>
(function () {
    var DEV_KEY = 'arman_design_zoom_device_dpr';
    /* fix101: nowDPR = deviceDPR (at 100% browser zoom) x Chrome zoom
       level. A baseline captured raw at e.g. 67% browser zoom (0.667)
       makes the site 0.88*0.667=0.593 at 100% and freezes layout at
       baseW 2040 instead of 1360, so image/title move. Derive the
       device DPR by snapping nowDPR to (device candidate x Chrome
       level), preferring the level closest to 100%; store it once and
       keep it while nowDPR/stored is still a valid Chrome level. */
    var CHROME_LEVELS = [0.25, 1/3, 0.5, 2/3, 0.75, 0.8, 0.9, 1, 1.1, 1.25, 1.5, 1.75, 2, 2.5, 3, 4, 5];
    var DEVICE_CANDIDATES = [1, 1.25, 1.5, 1.75, 2, 2.25, 2.5, 2.75, 3, 3.5, 4];
    function isChromeLevel(ratio) {
        return CHROME_LEVELS.some(function (l) { return Math.abs(l - ratio) / ratio < 0.02; });
    }
    function deriveDeviceDpr(nowDpr) {
        var best = null;
        DEVICE_CANDIDATES.forEach(function (cand) {
            CHROME_LEVELS.forEach(function (level) {
                var err = Math.abs(cand * level - nowDpr) / nowDpr;
                var score = Math.round(err * 1e6) * 1000 + Math.abs(Math.log(level));
                if (best === null || score < best.score) best = { score: score, cand: cand };
            });
        });
        return best.cand;
    }
    function deviceDpr(nowDpr) {
        var stored = null;
        try { stored = parseFloat(localStorage.getItem(DEV_KEY)); } catch (e) {}
        if (stored > 0 && isChromeLevel(nowDpr / stored)) return stored;
        var dev = deriveDeviceDpr(nowDpr);
        try { localStorage.setItem(DEV_KEY, String(dev)); } catch (e) {}
        return dev;
    }
    var state = { percent: {{ (int) $dzl['percent'] }}, locked: true, baselineDpr: null, baselineWidth: null };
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
    function load() { /* fix103: state is server-side per-site; nothing to load */ }
    function badge(text) { /* fix103: no badge on front */ }

    /* fix99: browser zoom shrinks the CSS-pixel viewport, so above 100%
       responsive breakpoints fire (mobile layout) and elements resize or
       disappear even though html zoom keeps physical size constant; CSS
       zoom does NOT change the viewport media queries see. Freeze the
       breakpoints: scale every width/height length in every @media
       condition by ratio = baselineDpr/nowDpr. Then a query matches
       exactly as it did at the baseline width, at any Chrome zoom
       25%-500%. Originals kept in a WeakMap and restored on unlock. */
    var mqOriginals = new WeakMap();
    var mqCount = 0, lastRatio = null, applyTicks = 0;
    function scaleCondition(text, ratio) {
        return text.replace(/(\d*\.?\d+)(px|rem|em)\b/g, function (m, n, unit) {
            return (parseFloat(n) * ratio).toFixed(4).replace(/\.?0+$/, '') + unit;
        });
    }
    function walkRules(rules, ratio) {
        for (var i = 0; i < rules.length; i++) {
            var rule = rules[i];
            try {
                if (rule.type === 4 && rule.media) { /* CSSMediaRule */
                    if (!mqOriginals.has(rule)) { mqOriginals.set(rule, rule.media.mediaText); mqCount++; }
                    var orig = mqOriginals.get(rule);
                    var next = (ratio === null || Math.abs(ratio - 1) < 0.0005) ? orig : scaleCondition(orig, ratio);
                    if (rule.media.mediaText !== next) rule.media.mediaText = next;
                }
                if (rule.cssRules) walkRules(rule.cssRules, ratio);
            } catch (e) {}
        }
    }
    function freezeBreakpoints(ratio, force) {
        if (!force && lastRatio !== null && Math.abs(ratio - lastRatio) < 0.0005) return;
        lastRatio = ratio;
        for (var i = 0; i < document.styleSheets.length; i++) {
            try { walkRules(document.styleSheets[i].cssRules, ratio); } catch (e) { /* cross-origin sheet: skip */ }
        }
    }

    /* fix100: at >100% browser zoom the CSS viewport shrinks, so vw/vh
       lengths (comments box max-width:24vw, title clamp(...,3.2vw,...))
       and % offsets of absolutely-positioned custom-code boxes shrink in
       CSS px and the boxes move, even though html zoom + frozen
       breakpoints keep everything else put. Freeze them: multiply every
       viewport/container unit value by unitRatio = nowDpr/baselineDpr
       (the inverse of the media-query ratio: the viewport got smaller by
       baseline/now, so the unit value must grow by now/baseline to keep
       the same CSS-px length), and scale % lengths in positioning/size
       properties of position:absolute/fixed rules the same way (their
       containing block shrank with the viewport). transform % is NOT
       scaled (relative to the element itself). Originals are kept and
       restored on unlock. Inline style attributes are handled too. */
    var unitOriginals = new WeakMap();
    var unitRules = [], unitInlines = [], unitCount = 0, lastUnitRatio = null;
    var UNIT_RE = /(-?\d*\.?\d+)(svw|svh|lvw|lvh|dvw|dvh|cqw|cqh|cqi|cqb|cqmin|cqmax|vmin|vmax|vw|vh|vi|vb)\b/gi;
    function fmt(n) { return n.toFixed(4).replace(/\.?0+$/, ''); }
    function scaleUnitsIn(text, ratio) {
        /* skip strings and url(...) so content/font names are untouched */
        return text.split(/(url\([^)]*\)|"[^"]*"|'[^']*')/gi).map(function (part, i) {
            if (i % 2 === 1) return part;
            return part.replace(UNIT_RE, function (m, n, unit) { return fmt(parseFloat(n) * ratio) + unit; });
        }).join('');
    }
    function transformDecls(text, ratio) {
        if (ratio === null || Math.abs(ratio - 1) < 0.0005) return text;
        /* fix105: layout width is fixed, so % lengths are already constant;
           only viewport units still depend on the shrunken viewport. */
        return scaleUnitsIn(text, ratio);
    }
    function hasFreezable(text) {
        UNIT_RE.lastIndex = 0;
        var hit = UNIT_RE.test(text);
        UNIT_RE.lastIndex = 0;
        return hit;
    }
    function walkUnitRules(rules, ratio) {
        for (var i = 0; i < rules.length; i++) {
            var rule = rules[i];
            try {
                if (rule.style && rule.selectorText !== undefined) {
                    if (!unitOriginals.has(rule)) {
                        var orig0 = rule.style.cssText;
                        if (hasFreezable(orig0)) { unitOriginals.set(rule, orig0); unitRules.push(rule); unitCount++; }
                    }
                    if (unitOriginals.has(rule)) {
                        var next = transformDecls(unitOriginals.get(rule), ratio);
                        if (rule.style.cssText !== next) rule.style.cssText = next;
                    }
                }
                if (rule.cssRules) walkUnitRules(rule.cssRules, ratio);
            } catch (e) {}
        }
    }
    function freezeUnits(ratio, force) {
        if (!force && ratio !== null && lastUnitRatio !== null && Math.abs(ratio - lastUnitRatio) < 0.0005) return;
        lastUnitRatio = ratio;
        for (var i = 0; i < document.styleSheets.length; i++) {
            try { walkUnitRules(document.styleSheets[i].cssRules, ratio); } catch (e) { /* cross-origin: skip */ }
        }
        /* inline style attributes (custom code / free-placement grid) */
        if (document.querySelectorAll) {
            document.querySelectorAll('[style]').forEach(function (el) {
                try {
                    var cur = el.getAttribute('style') || '';
                    var rec = unitOriginals.get(el);
                    if (!rec) {
                        if (!hasFreezable(cur)) return;
                        rec = { orig: cur, applied: cur };
                        unitOriginals.set(el, rec); unitInlines.push(el); unitCount++;
                    } else if (cur !== rec.applied && cur !== rec.orig) {
                        rec.orig = cur; /* app changed it: new original */
                    }
                    var next = transformDecls(rec.orig, ratio);
                    if (cur !== next) el.setAttribute('style', next);
                    rec.applied = next;
                } catch (e) {}
            });
        }
        if (ratio === null) { /* unlock: everything restored above */
            unitRules = []; unitInlines = []; unitCount = 0;
        }
    }
    var cleaned = false;
    function apply() {
        if (!cleaned) { cleanup(); cleaned = true; }
        load();
        if (!state.locked) { document.documentElement.style.removeProperty('zoom'); freezeBreakpoints(null, true); freezeUnits(null, true); return; }
        var nowDpr = window.devicePixelRatio || 1;
        var devDpr = deviceDpr(nowDpr);
        if (state.baselineDpr !== devDpr) {
            /* fix101 self-heal: baseline was captured at the wrong
               browser zoom (or missing): normalize to device DPR and
               recompute the 100%-zoom layout width. */
            state.baselineDpr = devDpr;
            state.baselineWidth = Math.round(window.innerWidth * nowDpr / devDpr);
            
        } else if (!state.baselineWidth) {
            state.baselineWidth = Math.round(window.innerWidth * nowDpr / state.baselineDpr);
            
        }
        var zoom = (state.percent / 100) * (state.baselineDpr / nowDpr);
        if (isFinite(zoom) && zoom > 0) {
            document.documentElement.style.setProperty('zoom', String(zoom), 'important');
        }
        /* fix105: html zoom alone does not scale fluid (%/vw) layout --
           header/image stayed full size at 86% (measured on isolated
           page). Fix the layout width to the 100%-zoom viewport width
           divided by percent, so the whole layout, image and title
           included, renders at exactly percent and browser zoom
           25-500% changes nothing physical. */
        if (document.body) {
            var layoutWidth = Math.round(window.innerWidth * (nowDpr / state.baselineDpr) / (state.percent / 100));
            document.body.style.setProperty('width', layoutWidth + 'px', 'important');
            document.body.style.setProperty('margin-left', 'auto', 'important');
            document.body.style.setProperty('margin-right', 'auto', 'important');
            document.documentElement.style.setProperty('overflow-x', 'clip', 'important');
            document.documentElement.setAttribute('data-arman-zl', state.percent + '%');
            if (/[?&]arman_zoom_debug=1/.test(location.search)) {
                var badge = document.getElementById('arman-zl-debug');
                if (!badge) {
                    badge = document.createElement('div');
                    badge.id = 'arman-zl-debug';
                    badge.style.cssText = 'position:fixed;left:8px;bottom:8px;z-index:99999;background:#111;color:#fff;padding:6px 10px;border-radius:8px;font:12px monospace;direction:ltr';
                    document.body.appendChild(badge);
                }
                badge.textContent = 'ZL {{ addslashes($dzl['site'] ?? '') }} lock ' + state.percent + '% devDPR ' + state.baselineDpr + ' nowDPR ' + nowDpr.toFixed(3) + ' zoom ' + zoom.toFixed(3) + ' layoutW ' + layoutWidth + ' innerW ' + window.innerWidth;
            }
        }
        var ratio = state.baselineDpr / nowDpr;
        applyTicks++;
        freezeBreakpoints(ratio, applyTicks % 20 === 0);
        freezeUnits(nowDpr / state.baselineDpr, applyTicks % 20 === 0);
        }
    setInterval(apply, 100);
    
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
