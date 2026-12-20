{{--
    Accessible Persian 404 (v5). Standalone on purpose: it must render
    even if the theme/layout/settings are broken. Landmarks, skip link,
    labelled search, visible focus, sufficient contrast, no JS required.
--}}
<!DOCTYPE html>
<html lang="{{ \App\Support\I18n::current() }}" dir="{{ \App\Support\I18n::dir() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, follow">
    <title>برگه پیدا نشد (۴۰۴) — {{ config('app.name') }}</title>
    @include('front.partials.a11y-head')
    <style>
        body{font-family:Tahoma,system-ui,sans-serif;background:#f8fafc;color:#111827;margin:0;line-height:1.9}
        .wrap{max-width:44rem;margin:0 auto;padding:3rem 1.25rem}
        .code{font-size:4rem;font-weight:800;line-height:1;color:#92400e}
        h1{font-size:1.6rem;margin:.5rem 0}
        .card{background:#fff;border:1px solid #e5e7eb;border-radius:1rem;padding:1.5rem;margin-top:1.5rem}
        .links{display:flex;flex-wrap:wrap;gap:.75rem;margin-top:1rem}
        .links a{background:#92400e;color:#fff;padding:.55rem 1.1rem;border-radius:.6rem;text-decoration:none;font-weight:700}
        .links a.secondary{background:#fff;color:#92400e;border:2px solid #92400e}
        form{display:flex;gap:.5rem;margin-top:1rem;flex-wrap:wrap}
        input[type="search"]{flex:1;min-width:12rem;padding:.6rem .9rem;border:1px solid #9ca3af;border-radius:.6rem;font:inherit}
        button{padding:.6rem 1.2rem;border:0;border-radius:.6rem;background:#111827;color:#fff;font:inherit;font-weight:700;cursor:pointer}
        ul{padding-inline-start:1.25rem}
        @media (prefers-color-scheme:dark){
            body{background:#030712;color:#f3f4f6}.card{background:#111827;border-color:#374151}
            .code{color:#fbbf24}.links a{background:#f59e0b;color:#111827}
            .links a.secondary{background:transparent;color:#fbbf24;border-color:#f59e0b}
        }
    </style>
</head>
<body>
    @include('front.partials.skip-link')
    <main id="main-content" tabindex="-1" class="wrap">
        <p class="code" aria-hidden="true">۴۰۴</p>
        <h1>این برگه پیدا نشد</h1>
        <p>نشانی <bdi dir="ltr">{{ $path ?? '' }}</bdi> وجود ندارد یا جابه‌جا شده است.
           از جستجو استفاده کنید یا از پیوندهای زیر به بخش‌های اصلی سایت بروید.</p>

        <div class="card">
            <h2>جستجو در سایت</h2>
            <form action="{{ $searchUrl ?? url('/search') }}" method="get" role="search">
                <label class="sr-only" for="not-found-q">عبارت جستجو</label>
                <input id="not-found-q" type="search" name="q" autocomplete="off"
                       placeholder="مثلاً نام محصول یا مقاله…">
                <button type="submit">جستجو</button>
            </form>

            <nav class="links" aria-label="پیوندهای اصلی">
                <a href="{{ $homeUrl ?? url('/') }}">صفحه اصلی</a>
                @if(!empty($productsUrl))<a class="secondary" href="{{ $productsUrl }}">محصولات</a>@endif
                @if(!empty($articlesUrl))<a class="secondary" href="{{ $articlesUrl }}">مقالات</a>@endif
            </nav>

            @if(!empty($suggestions))
                <h2>شاید دنبال این‌ها بودید</h2>
                <ul>
                    @foreach($suggestions as $suggestion)
                        <li><a href="{{ $suggestion['url'] }}">{{ $suggestion['title'] }}</a></li>
                    @endforeach
                </ul>
            @endif
        </div>
    </main>
</body>
</html>
