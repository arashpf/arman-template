{{-- fix119: NO drawer/toggle/details at all (drawer kept failing for the user).
     Small compact always-visible card: title, percent, slider, lock button.
     Lock functionality (DB per-site percent, POST save, front apply)
     unchanged. Registered only in AdminPanelProvider; excluded from
     customer zip. --}}
<style>
    #arman-panel-zoom-lock{margin:8px 10px;padding:9px 11px;border:1px solid rgba(148,163,184,.28);border-radius:13px;
        background:rgba(255,255,255,.035);font-size:12.5px}
    #arman-panel-zoom-lock .wf-zoom-head{display:flex;align-items:center;gap:8px;font-weight:800;line-height:1.5}
    #arman-panel-zoom-lock .wf-zoom-title{flex:1;white-space:nowrap}
    #arman-panel-zoom-display{font-size:15px;font-weight:900;color:#fb923c;direction:ltr}
    #arman-panel-zoom-lock .wf-zoom-site{opacity:.72;margin:2px 0 7px;font-size:11.5px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    #arman-panel-zoom-lock .wf-zoom-controls{display:flex;align-items:center;gap:7px}
    #arman-panel-zoom-range{flex:1;min-width:52px;accent-color:#ea580c}
    #arman-panel-zoom-percent{color:#0f172a;border:0;border-radius:8px;padding:4px 5px;width:54px;text-align:center;font-weight:800}
    #arman-panel-zoom-toggle{background:linear-gradient(135deg,#f97316,#ea580c);color:#fff;border:0;border-radius:8px;
        padding:5px 11px;font-weight:800;cursor:pointer;white-space:nowrap}
    #arman-panel-zoom-status{margin:6px 0 0;opacity:.85;line-height:1.6;font-size:11.5px}
</style>
<div id="arman-panel-zoom-lock" dir="rtl">
    <div class="wf-zoom-head">
        <span class="wf-zoom-title">قفل زوم طراحی</span>
        <span id="arman-panel-zoom-display">100٪</span>
    </div>
    @php $dzlSite = \App\Support\DesignZoomLock::builderSite(); @endphp
    <div class="wf-zoom-site">سایت: {{ $dzlSite?->name ?? 'اصلی' }}</div>
    <div class="wf-zoom-controls">
        <input type="range" id="arman-panel-zoom-range" min="50" max="125" step="1" value="100" aria-label="درصد زوم طراحی">
        <span style="display:inline-flex;align-items:center;gap:2px">
            <input type="number" id="arman-panel-zoom-percent" min="50" max="125" step="1" value="100" aria-label="درصد زوم طراحی">
            <span>٪</span>
        </span>
        <button type="button" id="arman-panel-zoom-toggle">قفل کن</button>
    </div>
    <p id="arman-panel-zoom-status">قفل نیست</p>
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
            document.querySelectorAll('#arman-panel-zoom-status').forEach(function(el){el.textContent='ذخیره نشد؛ دوباره تلاش کن';});
        });
    }
    function saveSoon() { clearTimeout(saveTimer); saveTimer = setTimeout(save, 400); }
    function apply() {
        /* sync EVERY sidebar copy (desktop/mobile duplicates) */
        document.querySelectorAll('#arman-panel-zoom-range').forEach(function(el){el.value=String(state.percent);el.disabled=state.locked;});
        document.querySelectorAll('#arman-panel-zoom-display').forEach(function(el){el.textContent=state.percent+'٪';});
        document.querySelectorAll('#arman-panel-zoom-percent').forEach(function(el){el.value=String(state.percent);el.disabled=state.locked;});
        document.querySelectorAll('#arman-panel-zoom-toggle').forEach(function(el){el.textContent=state.locked?'باز کن':'قفل کن';});
        document.querySelectorAll('#arman-panel-zoom-status').forEach(function(el){el.textContent=state.locked?('قفل شده روی '+state.percent+'٪ — روی سایت اعمال می‌شود'):'قفل نیست';});
    }
    function setPercent(v) { state.percent = clamp(v); apply(); saveSoon(); }
    /* delegated listeners survive Livewire navigate DOM swaps */
    window.__wfZoomOnInput = function (v) { setPercent(v); };
    window.__wfZoomOnToggle = function () {
        clearTimeout(saveTimer);
        state.percent = clamp(input.value);
        state.locked = !state.locked;
        /* fix105: a stale/wrong stored device DPR on this origin makes
           the front compensation wrong; re-derive on next front load. */
        try { localStorage.removeItem('arman_design_zoom_device_dpr'); } catch (e) {}
        save(); apply();
    };
    if (!window.__wfZoomControls) { window.__wfZoomControls = true;
        document.addEventListener('input', function (e) {
            if ((e.target.id === 'arman-panel-zoom-range' || e.target.id === 'arman-panel-zoom-percent') && window.__wfZoomOnInput) window.__wfZoomOnInput(e.target.value);
        });
        document.addEventListener('click', function (e) {
            if (e.target.closest && e.target.closest('#arman-panel-zoom-toggle') && window.__wfZoomOnToggle) window.__wfZoomOnToggle();
        });
    }
    apply();
})();
</script>
