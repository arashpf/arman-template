{{-- fix37: copy button as a real Blade view column. The previous
     TextColumn->html() markup was sanitized by Filament (button/input
     stripped), so the button never appeared in the card. --}}
@php $record = $getRecord(); @endphp
<div style="min-width:0;max-width:100%">
    <button type="button"
        onclick="event.preventDefault();event.stopPropagation();window.armanCopy&&armanCopy(@js($record->url),this)"
        style="display:block;width:100%;padding:12px;border:0;border-radius:14px;background:linear-gradient(135deg,#6366f1,#f97316);color:#fff;font-weight:800;font-size:14px;cursor:pointer;box-shadow:0 8px 20px rgba(99,102,241,.35)">📋 کپی لینک مستقیم</button>
    <input readonly dir="ltr" value="{{ $record->url }}" onclick="this.select()"
        style="display:block;width:100%;margin-top:8px;padding:8px 10px;border-radius:10px;border:1px solid rgba(127,127,127,.35);background:rgba(127,127,127,.08);font-size:11px;text-align:left;box-sizing:border-box">
</div>
