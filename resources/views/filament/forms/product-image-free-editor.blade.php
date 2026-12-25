{{-- fix62/63/64: visual free-placement editor. Drag the cover on the
     page canvas; the canvas is the SAME 3-column grid as the front
     page [X% | size% | right%] with no padding, so proportions match
     exactly: drag to the right edge (X+size=100) and the image is
     flush with the canvas edge, exactly as on the site. Text sits in
     the wider remaining column, never over the image. X/Y percent
     fields and the size slider stay in sync both ways. Binding is
     DIRECT wire:model and $wire.set on drag end (fix57 lesson). --}}
@php
    $record = $getRecord();
    $initSize = $record?->resolvedImageSizePercent() ?? 40;
    $initX = $record?->resolvedImageXPercent() ?? max(0, 100 - $initSize);
    $initY = $record?->resolvedImageYPercent() ?? 0;
    $coverUrl = $record?->cover?->url;
@endphp
<div
    x-data="{
        x: {{ (int) $initX }}, y: {{ (int) $initY }}, size: {{ (int) $initSize }},
        dragging: false, startX: 0, startY: 0, origX: 0, origY: 0,
        get right() { return Math.max(0, 100 - this.x - this.size); },
        get textCol() { return this.x >= this.right ? 1 : 3; },
        get yPx() { return Math.min(120, Math.round(this.y * 1.5)); },
        clamp() {
            this.size = Math.max(10, Math.min(100, parseInt(this.size) || 40));
            this.x = Math.max(0, Math.min(100 - this.size, Math.round(this.x)));
            this.y = Math.max(0, Math.min(90, Math.round(this.y)));
        },
        down(e) {
            this.dragging = true;
            this.startX = e.clientX; this.startY = e.clientY;
            this.origX = this.x; this.origY = this.y;
            e.currentTarget.setPointerCapture(e.pointerId);
            e.preventDefault();
        },
        move(e) {
            if (!this.dragging) return;
            const r = this.$refs.canvas.getBoundingClientRect();
            this.x = this.origX + (e.clientX - this.startX) / r.width * 100;
            this.y = this.origY + (e.clientY - this.startY) / 3;
            this.clamp();
        },
        up() {
            if (!this.dragging) return;
            this.dragging = false; this.clamp();
            $wire.set('data.image_x_percent', this.x);
            $wire.set('data.image_y_percent', this.y);
        }
    }"
    style="display:flex;flex-direction:column;gap:10px"
>
    {{-- fix64: canvas = same exact grid as the front page, no padding. --}}
    <div x-ref="canvas" dir="ltr"
         x-bind:style="`display:grid;align-items:start;gap:0;width:100%;min-height:240px;box-sizing:border-box;padding:0;border:2px dashed rgba(234,88,12,.6);border-radius:14px;background:linear-gradient(180deg,#f8fafc,#eef2f7);touch-action:none;grid-template-columns:${x}% ${size}% ${right}%`">
        <div
            x-on:pointerdown="down($event)" x-on:pointermove="move($event)"
            x-on:pointerup="up()" x-on:pointercancel="up()"
            x-bind:style="`grid-column:2;grid-row:1;width:100%;box-sizing:border-box;margin:0;margin-top:${yPx}px;cursor:grab;touch-action:none;user-select:none;` + (dragging ? 'cursor:grabbing;outline:3px solid #ea580c;' : 'outline:2px solid rgba(234,88,12,.45);') + 'border-radius:12px;overflow:hidden;background:#fff;box-shadow:0 10px 30px rgba(15,23,42,.25)'"
            role="slider" aria-label="جای آزاد عکس محصول" tabindex="0"
            x-on:keydown.arrow-left.prevent="x--; clamp(); $wire.set('data.image_x_percent', x)"
            x-on:keydown.arrow-right.prevent="x++; clamp(); $wire.set('data.image_x_percent', x)"
            x-on:keydown.arrow-up.prevent="y--; clamp(); $wire.set('data.image_y_percent', y)"
            x-on:keydown.arrow-down.prevent="y++; clamp(); $wire.set('data.image_y_percent', y)"
        >
            @if($coverUrl)
                <img src="{{ $coverUrl }}" alt="" draggable="false" style="width:100%;height:auto;display:block;pointer-events:none">
            @else
                <div style="aspect-ratio:4/3;display:flex;align-items:center;justify-content:center;color:#64748b;font-size:14px;pointer-events:none">عکس محصول</div>
            @endif
        </div>
        {{-- text placeholder: wider remaining column, like the front --}}
        <div dir="rtl" x-bind:style="`grid-column:${textCol};grid-row:1;min-width:0;box-sizing:border-box;pointer-events:none;padding:16px`">
            <div style="height:22px;border-radius:6px;background:#cbd5e1;width:75%"></div>
            <div style="height:12px;border-radius:6px;background:#e2e8f0;margin-top:12px"></div>
            <div style="height:12px;border-radius:6px;background:#e2e8f0;margin-top:8px;width:85%"></div>
            <div style="height:12px;border-radius:6px;background:#e2e8f0;margin-top:8px;width:60%"></div>
            <div style="height:34px;border-radius:10px;background:#ea580c;margin-top:16px;width:42%"></div>
            <div style="font-size:12px;color:#64748b;margin-top:14px">متن محصول همیشه کنار عکس می‌نشیند، نه روی آن</div>
        </div>
    </div>
    <div style="display:flex;flex-wrap:wrap;gap:14px;align-items:center">
        <label style="display:inline-flex;align-items:center;gap:6px">از چپ صفحه (X)
            <input type="number" min="0" max="100" step="1" wire:model="data.image_x_percent"
                   x-bind:value="x" x-on:input="x = parseInt($event.target.value) || 0; clamp()"
                   style="color:#0f172a;border-radius:8px;padding:6px 8px;width:80px;text-align:center">٪
        </label>
        <label style="display:inline-flex;align-items:center;gap:6px">از بالای صفحه (Y)
            <input type="number" min="0" max="100" step="1" wire:model="data.image_y_percent"
                   x-bind:value="y" x-on:input="y = parseInt($event.target.value) || 0; clamp()"
                   style="color:#0f172a;border-radius:8px;padding:6px 8px;width:80px;text-align:center">٪
        </label>
        <label style="display:inline-flex;align-items:center;gap:8px;flex:1;min-width:220px">اندازه عکس
            <input type="range" min="10" max="100" step="1" wire:model="data.image_size_percent"
                   x-bind:value="size" x-on:input="size = parseInt($event.target.value) || 40; clamp()" style="flex:1">
            <strong x-text="size + '٪'" style="min-width:48px;text-align:center"></strong>
        </label>
    </div>
    <p style="margin:0;font-size:12px;opacity:.75">عکس را با موس یا انگشت به چپ یا راست بکش؛ متن خودکار سمت مقابلش می‌نشیند و فضای خالی نمی‌ماند. بعد «ذخیره» را بزن تا روی صفحه محصول اعمال شود.</p>
</div>
