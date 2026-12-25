{{-- fix57: slider + number bound DIRECTLY with wire:model to the form
     state path. fix56 used Alpine $wire.entangle inside x-data, which
     did not reliably push the changed percent to Livewire on save in
     the browser, so the size looked unchanged after saving. --}}
@php $statePath = $getStatePath(); $current = $getState(); @endphp
<div x-data="{ shown: {{ is_numeric($current) ? (int) $current : 'null' }} }" style="display:flex;align-items:center;gap:12px">
    <input type="range" min="10" max="100" step="1"
        wire:model="{{ $statePath }}"
        x-on:input="shown = parseInt($event.target.value)"
        aria-label="اندازه عکس این محصول (درصد از عرض صفحه)"
        style="flex:1;min-width:120px">
    <span style="display:inline-flex;align-items:center;gap:4px">
        <input type="number" min="10" max="100" step="1"
            wire:model="{{ $statePath }}"
            x-on:input="shown = $event.target.value === '' ? null : parseInt($event.target.value)"
            placeholder="پیش‌فرض سایت"
            aria-label="درصد اندازه عکس محصول"
            style="color:#0f172a;border-radius:8px;padding:6px 8px;width:90px;text-align:center">
        <span>٪</span>
    </span>
    <strong x-text="(shown ?? '—') + '٪'" style="min-width:52px;text-align:center"></strong>
</div>
