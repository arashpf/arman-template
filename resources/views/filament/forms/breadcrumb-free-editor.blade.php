{{-- fix71: canvas = front strip, drag to right corner snaps X=100 (page edge), single line. fix69: mini drag canvas for breadcrumb free place + font percent.
     Direct wire:model binding (fix57 lesson), drag writes via $wire.set. --}}
@php
    $record = $getRecord();
    $x = old('breadcrumb_x_percent', $record?->breadcrumb_x_percent);
    $y = old('breadcrumb_y_percent', $record?->breadcrumb_y_percent);
    $fp = old('breadcrumb_font_percent', $record?->breadcrumb_font_percent);
@endphp
<div x-data="{
        x: {{ is_numeric($x) ? (int)$x : 'null' }}, y: {{ is_numeric($y) ? (int)$y : 'null' }},
        fp: {{ is_numeric($fp) ? (int)$fp : 'null' }}, drag:false, grabX:0, grabY:0,
        start(e){ const r=this.$refs.canvas.getBoundingClientRect();
            const px=(e.clientX-r.left)/r.width*100, py=(e.clientY-r.top)/r.height*100;
            this.grabX=px-(this.x ?? 92); this.grabY=py-(this.y ?? 8); this.drag=true; },
        move(e){ const r=this.$refs.canvas.getBoundingClientRect();
            this.x=Math.max(0,Math.min(100,Math.round((e.clientX-r.left)/r.width*100-this.grabX))); if(this.x>=92) this.x=100;
            this.y=Math.max(0,Math.min(100,Math.round((e.clientY-r.top)/r.height*100-this.grabY))); },
        commit(){ $wire.set('data.breadcrumb_x_percent', this.x); $wire.set('data.breadcrumb_y_percent', this.y); },
        commitFont(){ $wire.set('data.breadcrumb_font_percent', this.fp); },
        clearFree(){ this.x=null; this.y=null; this.commit(); }
     }" style="display:grid;gap:10px">
    <div x-ref="canvas" dir="ltr"
         x-on:pointerdown.prevent="start($event); try{$event.currentTarget.setPointerCapture($event.pointerId)}catch(e){}"
         x-on:pointermove="if(drag) move($event)"
         x-on:pointerup="drag=false; commit()" x-on:pointercancel="drag=false; commit()"
         style="position:relative;height:52px;user-select:none;border:1px dashed rgba(148,163,184,.6);border-radius:10px;background:rgba(148,163,184,.08);cursor:move;touch-action:none">
        <span dir="rtl" style="pointer-events:none" x-bind:style="`position:absolute;left:${x ?? 92}%;top:calc((100% - 1.9em) * ${y ?? 8} / 100);transform:translateX(-100%);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;width:max-content;max-width:${Math.max(10,x ?? 92)}%;line-height:1.9;font-size:${14*((fp ?? 100)/100)}px`">
            <span style="display:inline-block;padding:.2rem .8rem;background:#fff7ed;border:1px solid #fed7aa;border-radius:999px;color:#78716c;box-shadow:0 4px 12px rgba(28,25,23,.08)"><span style="color:#ea580c">⌂</span> خانه <span style="color:#ea580c;opacity:.55;display:inline-flex;vertical-align:middle"><svg aria-hidden="true" focusable="false" viewBox="0 0 16 16" width="12" height="12" fill="none"><path d="M10 3 5 8l5 5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></span> محصولات <span style="color:#ea580c;opacity:.55;display:inline-flex;vertical-align:middle"><svg aria-hidden="true" focusable="false" viewBox="0 0 16 16" width="12" height="12" fill="none"><path d="M10 3 5 8l5 5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></span> <strong style="color:#1c1917">این صفحه</strong></span>
        </span>
    </div>
    <div style="display:flex;flex-wrap:wrap;gap:14px;align-items:center">
        <label>از چپ صفحه (X)
            <input type="number" min="0" max="100" x-model.number="x" x-on:change="commit()" placeholder="آزاد نیست" style="color:#0f172a;border-radius:8px;padding:6px 8px;width:90px;text-align:center"> ٪</label>
        <label>از بالای صفحه (Y)
            <input type="number" min="0" max="100" x-model.number="y" x-on:change="commit()" placeholder="آزاد نیست" style="color:#0f172a;border-radius:8px;padding:6px 8px;width:90px;text-align:center"> ٪</label>
        <button type="button" x-on:click="clearFree()" style="text-decoration:underline">حذف جای آزاد (جای آماده)</button>
    </div>
    <div style="display:flex;align-items:center;gap:12px">
        <span>اندازه فونت مسیر صفحه</span>
        <input type="range" min="50" max="200" step="5"
               x-model.number="fp" x-on:change="commitFont()" style="flex:1;min-width:120px" aria-label="اندازه فونت مسیر صفحه (درصد)">
        <input type="number" min="50" max="200" step="5" x-model.number="fp"
               placeholder="پیش‌فرض" x-on:change="commitFont()" style="color:#0f172a;border-radius:8px;padding:6px 8px;width:90px;text-align:center" aria-label="درصد اندازه فونت مسیر صفحه">
        <strong x-text="(fp ?? 100) + '٪'"></strong>
    </div>
    <small>متن مسیر را روی نوار بکش؛ نوار دقیقاً همان نوار بالای صفحه محصول است و متن همیشه یک خط می‌ماند؛ X و Y هم دستی قابل تنظیم‌اند. خالی یعنی جای آماده/پیش‌فرض سایت. اندازه فونت: ۱۰۰٪ یعنی اندازه معمول، ۲۰۰٪ یعنی دو برابر.</small>
</div>
