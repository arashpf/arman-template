{{-- fix97: baseline DPR captured at lock click (same key/origin as front). fix55: fix55: design zoom percent ONLY here, in builder panel sidebar tools.
     Numeric input + slider (50-125), lock/unlock, shared localStorage key
     arman_design_zoom_lock; the front site applies it silently with NO
     visible widget (fix55). The panel itself is NOT zoomed (stays
     readable). Registered only in AdminPanelProvider; excluded from
     customer zip. --}}
<div id="arman-panel-zoom-lock" dir="rtl" style="margin:12px;padding:12px;border:1px solid rgba(148,163,184,.35);border-radius:14px;font-size:13px">
    <strong style="display:block;margin-bottom:4px">قفل زوم طراحی</strong>
    {{-- fix56: big, unmissable percent number, synced with slider+input --}}
    <div id="arman-panel-zoom-display" dir="ltr" style="font-size:34px;font-weight:800;line-height:1.2;text-align:center;margin:4px 0 8px">100٪</div>
    <div style="display:flex;align-items:center;gap:8px">
        <input type="range" id="arman-panel-zoom-range" min="50" max="125" step="1" value="100" aria-label="درصد زوم طراحی" style="flex:1;min-width:60px">
        <span style="display:inline-flex;align-items:center;gap:2px">
            <input type="number" id="arman-panel-zoom-percent" min="50" max="125" step="1" value="100" aria-label="درصد زوم طراحی" style="color:#0f172a;border-radius:8px;padding:4px 6px;width:64px;text-align:center">
            <span>٪</span>
        </span>
        <button type="button" id="arman-panel-zoom-toggle" style="background:#ea580c;color:#fff;border:0;border-radius:8px;padding:5px 12px;font-weight:700;cursor:pointer">قفل کن</button>
    </div>
    <p id="arman-panel-zoom-status" style="margin:8px 0 0;opacity:.85;line-height:1.8">قفل نیست</p>
    <p style="margin:4px 0 0;opacity:.75;line-height:1.8">درصد را فقط اینجا تعیین و قفل کن؛ روی سایت در حال طراحی ثابت می‌ماند و روی خود سایت هیچ دکمه‌ای دیده نمی‌شود. قبل از قفل، زوم مرورگر را روی ۱۰۰٪ بگذار (Reset).</p>
</div>
<script>
(function () {
    var KEY = 'arman_design_zoom_lock';
    var range = document.getElementById('arman-panel-zoom-range');
    var input = document.getElementById('arman-panel-zoom-percent');
    var toggle = document.getElementById('arman-panel-zoom-toggle');
    var status = document.getElementById('arman-panel-zoom-status');
    var display = document.getElementById('arman-panel-zoom-display');
    if (!range || !input || !toggle) return;
    var state = { percent: 100, locked: false, baselineDpr: null };
    function clamp(v) { v = parseInt(v, 10); if (isNaN(v)) v = 100; return Math.min(125, Math.max(50, v)); }
    function load() {
        try { var raw = JSON.parse(localStorage.getItem(KEY) || '{}'); state = { percent: raw.percent, locked: !!raw.locked, baselineDpr: (typeof raw.baselineDpr === 'number' && raw.baselineDpr > 0) ? raw.baselineDpr : null }; } catch (e) {}
        state.percent = clamp(state.percent);
    }
    function save() { try { localStorage.setItem(KEY, JSON.stringify(state)); } catch (e) {} }
    function apply() {
        range.value = String(state.percent);
        if (display) display.textContent = state.percent + '٪';
        input.value = String(state.percent);
        range.disabled = state.locked;
        input.disabled = state.locked;
        toggle.textContent = state.locked ? 'باز کن' : 'قفل کن';
        if (status) status.textContent = state.locked ? ('قفل شده روی ' + state.percent + '٪ — روی سایت اعمال می‌شود') : 'قفل نیست';
    }
    function setPercent(v) { state.percent = clamp(v); save(); apply(); }
    range.addEventListener('input', function () { setPercent(range.value); });
    input.addEventListener('input', function () { setPercent(input.value); });
    input.addEventListener('change', function () { setPercent(input.value); });
    toggle.addEventListener('click', function () {
        state.percent = clamp(input.value);
        state.locked = !state.locked;
        state.baselineDpr = null; /* fix98: front captures baseline; panel tab zoom may differ */
        save(); apply();
    });
    window.addEventListener('storage', function (e) { if (e.key === KEY) { load(); apply(); } });
    load(); apply();
})();
</script>
