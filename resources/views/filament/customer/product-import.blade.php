<x-filament-panels::page>
    <div style="background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.09);border-radius:16px;padding:20px;line-height:2">
        <p style="margin-top:0">فایل CSV محصولات را انتخاب کنید تا محصولات سایت شما به‌صورت دسته‌ای ساخته یا به‌روز شوند.
            ستون‌های لازم: <code>title, slug, price, stock, sku, excerpt, status</code></p>
        <form wire:submit="import" style="display:flex;gap:12px;flex-wrap:wrap;align-items:center">
            <input type="file" wire:model="file" accept=".csv,.txt">
            <button type="submit" style="background:#ea580c;color:#fff;border:0;border-radius:10px;padding:9px 22px;font-weight:800;cursor:pointer">ورود محصولات</button>
        </form>
        @error('file') <p style="color:#f87171">{{ $message }}</p> @enderror
        @if($lastResult)
            <p>نتیجه: {{ $lastResult['created'] }} ساخته، {{ $lastResult['updated'] }} به‌روز، {{ $lastResult['skipped'] }} ردشده.</p>
            @foreach($lastResult['errors'] ?? [] as $error)
                <p style="color:#fbbf24;margin:2px 0">{{ $error }}</p>
            @endforeach
        @endif
    </div>
</x-filament-panels::page>
