{{-- fix102: panel back to fix100 exactly (baseline null at lock, front captures/normalizes). fix97: baseline DPR captured at lock click (same key/origin as front). fix55: fix55: design zoom percent ONLY here, in builder panel sidebar tools.
     Numeric input + slider (50-125), lock/unlock, shared DB per-site setting
     arman_design_zoom_lock; the front site applies it silently with NO
     visible widget (fix55). The panel itself is NOT zoomed (stays
     readable). Registered only in AdminPanelProvider; excluded from
     customer zip. --}}
<div id="arman-panel-zoom-lock" dir="rtl" style="margin:12px;padding:12px;border:1px solid rgba(148,163,184,.35);border-radius:14px;font-size:13px">
    <strong style="display:block;margin-bottom:4px">قفل زوم طراحی</strong>
    @php $dzlSite = \App\Support\DesignZoomLock::builderSite(); @endphp
    <div style="opacity:.8;margin-bottom:4px">سایت: {{ $dzlSite?->name ?? 'اصلی' }}</div>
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
    <p style="margin:4px 0 0;opacity:.75;line-height:1.8">درصد را اینجا تعیین و قفل کن؛ برای این سایت ذخیره می‌شود و برای همه بازدیدکننده‌ها در هر مرورگری اعمال می‌شود و زوم مرورگر اندازه سایت را عوض نمی‌کند.</p>
</div>
<script>
(function () {
    
    var range = document.getElementById('arman-panel-zoom-range');
    var input = document.getElementById('arman-panel-zoom-percent');
    var toggle = document.getElementById('arman-panel-zoom-toggle');
    var status = document.getElementById('arman-panel-zoom-status');
    var display = document.getElementById('arman-panel-zoom-display');
    if (!range || !input || !toggle) return;
    @php $dzl = \App\Support\DesignZoomLock::forSite(\App\Support\DesignZoomLock::builderSite()); @endphp
    var state = { percent: {{ (int) $dzl['percent'] }}, locked: {{ $dzl['locked'] ? 'true' : 'false' }} };
    function clamp(v) { v = parseInt(v, 10); if (isNaN(v)) v = 100; return Math.min(125, Math.max(50, v)); }
    /* fix104: slider input fired a POST per tick; out-of-order responses
       overwrote the lock click (locked=false, old percent). Debounce
       percent saves, sequence every request, ignore stale responses,
       toggle supersedes any pending save. */
    var confirmed = { percent: state.percent, locked: state.locked };
    var saveSeq = 0, saveTimer = null;
    function save() {
        var seq = ++saveSeq;
        var payload = { percent: state.percent, locked: state.locked };
        fetch('{{ route('admin.design-zoom-lock') }}', { method:'POST', headers:{'Content-Type':'application/json','X-CSRF-TOKEN':(document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}'),'Accept':'application/json'}, body: JSON.stringify(payload) })
        .then(function(r){ if (!r.ok) throw new Error(r.status); return r.json(); })
        .then(function(d){
            if (seq !== saveSeq) return; /* stale response: ignore */
            if (d && d.percent) { confirmed = { percent: d.percent, locked: !!d.locked }; state.percent = d.percent; state.locked = !!d.locked; apply(); }
        }).catch(function(){
            if (seq !== saveSeq) return;
            state.percent = confirmed.percent; state.locked = confirmed.locked; apply();
            if (status) status.textContent = 'ذخیره نشد؛ دوباره تلاش کن';
        });
    }
    function saveSoon() { clearTimeout(saveTimer); saveTimer = setTimeout(save, 400); }
    function apply() {
        range.value = String(state.percent);
        if (display) display.textContent = state.percent + '٪';
        input.value = String(state.percent);
        range.disabled = state.locked;
        input.disabled = state.locked;
        toggle.textContent = state.locked ? 'باز کن' : 'قفل کن';
        if (status) status.textContent = state.locked ? ('قفل شده روی ' + state.percent + '٪ — روی سایت اعمال می‌شود') : 'قفل نیست';
    }
    function setPercent(v) { state.percent = clamp(v); apply(); saveSoon(); }
    range.addEventListener('input', function () { setPercent(range.value); });
    input.addEventListener('input', function () { setPercent(input.value); });
    toggle.addEventListener('click', function () {
        clearTimeout(saveTimer);
        state.percent = clamp(input.value);
        state.locked = !state.locked;
        /* fix105: a stale/wrong stored device DPR on this origin makes
           the front compensation wrong; re-derive on next front load. */
        try { localStorage.removeItem('arman_design_zoom_device_dpr'); } catch (e) {}
        save(); apply();
    });
    apply();
})();
</script>
