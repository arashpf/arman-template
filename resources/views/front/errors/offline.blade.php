{{-- PWA offline page (v6): precached by the service worker, standalone. --}}
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, follow">
    <title>آفلاین — {{ $siteName ?? config('app.name') }}</title>
    <style>
        body{font-family:Tahoma,system-ui,sans-serif;background:#f8fafc;color:#111827;margin:0;line-height:1.9}
        .wrap{max-width:40rem;margin:0 auto;padding:3rem 1.25rem}
        .card{background:#fff;border:1px solid #e5e7eb;border-radius:1rem;padding:1.5rem;margin-top:1.5rem}
        button{background:#92400e;color:#fff;border:0;padding:.55rem 1.1rem;border-radius:.6rem;font:inherit;font-weight:700;cursor:pointer}
        button:focus-visible{outline:3px solid #92400e;outline-offset:2px}
        @media (prefers-color-scheme:dark){body{background:#030712;color:#f3f4f6}.card{background:#111827;border-color:#374151}button{background:#f59e0b;color:#111827}}
    </style>
</head>
<body>
    <main class="wrap">
        <h1>اتصال اینترنت قطع است</h1>
        <div class="card">
            <p>در حال حاضر به اینترنت دسترسی ندارید. صفحه‌هایی که قبلاً دیده‌اید ممکن است از حافظه دستگاه باز شوند؛ برای ادامه، اتصال را بررسی و دوباره تلاش کنید.</p>
            <p><button type="button" onclick="window.location.reload()">تلاش دوباره</button></p>
        </div>
    </main>
</body>
</html>
