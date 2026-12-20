<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>برچسب ارسال {{ $tracking_code }}</title>
    <style>
        body { font-family: Tahoma, sans-serif; margin: 16px; color: #111; }
        .label { border: 2px solid #111; border-radius: 8px; padding: 16px; max-width: 640px; margin: auto; }
        .row { display: flex; justify-content: space-between; gap: 16px; border-bottom: 1px dashed #999; padding: 8px 0; }
        .tracking { font-size: 28px; font-weight: bold; letter-spacing: 2px; text-align: center; padding: 12px 0; }
        .muted { color: #555; font-size: 13px; }
        @media print { .no-print { display: none; } body { margin: 0; } }
    </style>
</head>
<body>
<div class="label">
    <div class="row">
        <strong>{{ $carrier_label }}</strong>
        <span>سفارش {{ $order?->number }}</span>
    </div>
    <div class="tracking" dir="ltr">{{ $tracking_code ?: '—' }}</div>
    <div class="row">
        <div>
            <div class="muted">فرستنده</div>
            <strong>{{ $sender['name'] ?? '' }}</strong>
            <div>{{ $sender['address'] ?? '' }}</div>
            <div dir="ltr">{{ $sender['phone'] ?? '' }}</div>
        </div>
        <div>
            <div class="muted">گیرنده</div>
            <strong>{{ $receiver['name'] ?? '' }}</strong>
            <div>{{ $receiver['city'] ?? '' }} — {{ $receiver['address'] ?? '' }}</div>
            <div>کد پستی: {{ $receiver['postal_code'] ?? '' }}</div>
            <div dir="ltr">{{ $receiver['phone'] ?? '' }}</div>
        </div>
    </div>
    <div class="row">
        <span>اقلام: {{ collect($items)->sum('quantity') }} عدد</span>
        @if(!empty($cod_amount))
            <strong>پرداخت در محل: {{ \App\Support\Persian::price($cod_amount) }}</strong>
        @endif
    </div>
    @if(!empty($tracking_url))
        <p class="muted">پیگیری: <span dir="ltr">{{ $tracking_url }}</span></p>
    @endif
    <button class="no-print" onclick="window.print()">چاپ برچسب</button>
</div>
</body>
</html>
