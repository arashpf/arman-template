<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light">
<title>{{ $siteName ?: config('app.name') }}</title>
</head>
@php
    // رنگ برند از تنظیمات سایت اگر سرویس ایمیل آن را پاس داده باشد؛ وگرنه پیش‌فرض قالب فعال.
    $brand = (isset($settings) && preg_match('/^#[0-9a-fA-F]{6}$/', $settings['primary_color'] ?? ''))
        ? $settings['primary_color']
        : (config('themes.' . \App\Support\Theme::active() . '.primary') ?? '#2563eb');
@endphp
<body style="margin:0;padding:24px 12px;background:#f8fafc;font-family:Tahoma,Arial,sans-serif;line-height:1.9;color:#1f2937;direction:rtl;text-align:right;">
    <div style="max-width:640px;margin:0 auto;background:#ffffff;border:1px solid #e5e7eb;border-radius:16px;overflow:hidden;">
        <div style="background:{{ $brand }};color:#ffffff;padding:20px 24px;font-size:18px;font-weight:bold;">
            {{ $siteName ?: config('app.name') }}
        </div>
        <div style="padding:24px;">
            @if(!empty($bodyHtml))
                {{-- Sanitized server-side by CampaignService::renderHtml (allowlist). --}}
                <div>{!! $bodyHtml !!}</div>
            @else
                <div>{!! nl2br(e($bodyText)) !!}</div>
            @endif
        </div>
        <div style="border-top:1px solid #e5e7eb;padding:16px 24px;font-size:12px;color:#6b7280;">
            این ایمیل از طرف {{ $siteName ?: config('app.name') }} ارسال شده است.
            @if($unsubscribeUrl)
                <br>اگر نمی‌خواهید ایمیل‌های بعدی را دریافت کنید،
                <a href="{{ $unsubscribeUrl }}" style="color:{{ $brand }};">لغو اشتراک</a> کنید.
            @endif
        </div>
    </div>
    @if(!empty($openPixelUrl))<img src="{{ $openPixelUrl }}" width="1" height="1" alt="" style="display:none">@endif
</body>
</html>
