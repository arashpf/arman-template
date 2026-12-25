<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}" class="{{ ($settings['color_mode'] ?? 'light') === 'dark' ? 'dark' : '' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('front.partials.builder-zoom-lock')
    @php
        $siteName = $settings['site_name'] ?? config('app.name');
        $pageTitle = trim($__env->yieldContent('title')) ?: ($settings['meta_title'] ?? $siteName);
        $pageDescription = trim($__env->yieldContent('meta_description')) ?: ($settings['meta_description'] ?? '');
        $canonical = trim($__env->yieldContent('canonical')) ?: url()->current();
        $ogImage = trim($__env->yieldContent('og_image')) ?: (($ogImageMedia ?? null)?->url ?: ($logo?->url ?? ''));
        $headerLayout = $settings['header_layout'] ?? 'default';
        $footerLayout = $settings['footer_layout'] ?? 'columns';
        $whatsappDigits = preg_replace('/\D+/', '', $settings['whatsapp'] ?? '');
        $darkMode = ($settings['color_mode'] ?? 'light') === 'dark';
        $headerDark = in_array($headerLayout, ['industrial','shop','transparent'], true) || $darkMode;
        $activeLogo = $headerDark && !empty($logoDark) ? $logoDark : $logo;
        $showSearch = filter_var($settings['header_show_search'] ?? '1', FILTER_VALIDATE_BOOLEAN);
        $showPhone = filter_var($settings['header_show_phone'] ?? '0', FILTER_VALIDATE_BOOLEAN);
        $showCart = filter_var($settings['header_show_cart'] ?? '1', FILTER_VALIDATE_BOOLEAN);
        // V4: cart/quote/booking are independent capabilities, not one mode.
        $canBuy = \App\Support\Commerce::canBuy();
        $canQuote = \App\Support\Commerce::canQuote();
        $canBook = method_exists(\App\Support\Commerce::class, 'canBook')
            ? \App\Support\Commerce::canBook()
            : filter_var($settings['commerce_booking_enabled'] ?? '0', FILTER_VALIDATE_BOOLEAN);
        $miniCart = $canBuy && (method_exists(\App\Support\Commerce::class, 'miniCartEnabled')
            ? \App\Support\Commerce::miniCartEnabled()
            : filter_var($settings['commerce_mini_cart_enabled'] ?? '1', FILTER_VALIDATE_BOOLEAN));
        $cartAccent = preg_match('/^#[0-9a-fA-F]{6}$/', $settings['commerce_cart_accent_color'] ?? '')
            ? $settings['commerce_cart_accent_color'] : null;
        $showAccount = $canBuy || $canQuote || $canBook;
        $footerColumns = \App\Support\Design::footerColumns($settings);
    @endphp
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $pageDescription }}">
    <link rel="canonical" href="{{ $canonical }}">
    {!! \App\Support\LocalizedUrl::hreflangTags(url()->current()) !!}
    @include('front.partials.a11y-head')
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:locale" content="{{ app()->getLocale() === 'en' ? 'en_US' : 'fa_IR' }}">
    <meta property="og:locale:alternate" content="{{ app()->getLocale() === 'en' ? 'fa_IR' : 'en_US' }}">
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $pageDescription }}">
    <meta property="og:url" content="{{ $canonical }}">
    @if($ogImage)<meta property="og:image" content="{{ $ogImage }}">@endif
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $pageTitle }}">
    <meta name="twitter:description" content="{{ $pageDescription }}">
    @if($ogImage)<meta name="twitter:image" content="{{ $ogImage }}">@endif
    <meta name="theme-color" content="{{ preg_match('/^#[0-9a-fA-F]{6}$/', $settings['primary_color'] ?? '') ? $settings['primary_color'] : (\App\Support\Theme::meta()['primary'] ?? '#2563eb') }}">
    <meta name="robots" content="@yield('robots', 'index, follow')">
    @yield('json_ld')
    @yield('head_extra')
    @if($favicon)<link rel="icon" href="{{ $favicon->url }}">@else<link rel="icon" href="{{ asset('favicon.ico') }}">@endif
    @if(($settings['font_family'] ?? 'vazirmatn') !== 'system')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/rastikerdar/vazirmatn@v33.003/Vazirmatn-font-face.css">
    @endif
    <style>
        :root{ {!! \App\Support\Design::cssVariables($settings) !!} }
        html{font-size:var(--font-scale)} body{background:var(--background);color:var(--text)}
        .btn-primary{background:var(--primary);border-radius:var(--radius)}
        .btn-outline{border:2px solid var(--primary);color:var(--primary);border-radius:var(--radius);background:transparent}
        .text-primary{color:var(--primary)} .hover-primary:hover{color:var(--primary)}
        .bg-secondary{background:var(--secondary)} .bg-surface{background:var(--surface)}
        .container{max-width:var(--content-width)} .arman-card{background:var(--surface);border-radius:var(--radius)}
        .card-shadow{box-shadow:0 10px 30px rgb(0 0 0 / .08)} .card-bordered{border:1px solid rgb(0 0 0 / .12)}
        .card-soft{box-shadow:0 4px 18px rgb(0 0 0 / .05)} .card-flat{box-shadow:none}
        .btn-sharp{border-radius:.25rem!important}.btn-rounded{border-radius:.75rem!important}.btn-pill{border-radius:999px!important}
        .section-space{padding-top:var(--section-space);padding-bottom:var(--section-space)}
        .btn-cart{background:{{ $cartAccent ?? 'var(--primary)' }};border-radius:var(--radius)}
        a:focus-visible,button:focus-visible,input:focus-visible,select:focus-visible,textarea:focus-visible{outline:3px solid var(--primary);outline-offset:2px}
        /* skip-link styling lives in front.partials.a11y-head (logical properties, RTL+LTR) */
        @media (prefers-color-scheme: dark){ html.auto-dark body{background:#030712;color:#e5e7eb} }
        {!! \App\Support\CssSanitizer::clean($settings['custom_css'] ?? '') !!}
    </style>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @if(!empty($settings['analytics_id']) && preg_match('/^G-[A-Z0-9-]{4,30}$/', $settings['analytics_id']))
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ $settings['analytics_id'] }}"></script>
    <script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag('js',new Date());gtag('config','{{ $settings['analytics_id'] }}');</script>
    @endif
    @if(!empty($settings['gtm_id']) && preg_match('/^GTM-[A-Z0-9-]{4,30}$/', $settings['gtm_id']))
    <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s);j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i;f.parentNode.insertBefore(j,f)})(window,document,'script','dataLayer','{{ $settings['gtm_id'] }}');</script>
    @endif
    {{-- Admin-only custom scripts: intentionally raw, see docs/security. --}}
    {!! \App\Support\CustomCode::render($settings['head_scripts'] ?? '') !!}
    @if(filled(trim((string) ($settings['global_custom_css'] ?? ''))))<style>{!! \App\Support\CustomCode::render($settings['global_custom_css']) !!}</style>@endif
    {!! \App\Support\CustomCode::render($settings['head_custom_code'] ?? '') !!}
    @if(\App\Support\Pwa::enabled())
    <link rel="manifest" href="/manifest.webmanifest">
    <meta name="theme-color" content="{{ \App\Support\Pwa::manifest()['theme_color'] }}">
    <script src="/pwa-register.js" defer></script>
    @endif
</head>
<body data-theme="{{ \App\Support\Theme::active() }}" data-profile="{{ $settings['site_profile'] ?? '' }}"
      data-commerce-mode="{{ \App\Support\Commerce::mode() }}"
      data-commerce-cart="{{ $canBuy ? '1' : '0' }}" data-commerce-quote="{{ $canQuote ? '1' : '0' }}"
      data-commerce-booking="{{ $canBook ? '1' : '0' }}"
      class="{{ ($settings['color_mode'] ?? 'light') === 'auto' ? 'auto-dark' : '' }}">
    @include('front.partials.skip-link')
    @if(filled(trim((string) ($settings['header_custom_code'] ?? ''))))
        {{-- fix-23: admin custom header code replaces default header entirely; PHP tags stripped, never executed --}}
        {!! \App\Support\CustomCode::renderHeader($settings['header_custom_code']) !!}
    @else
    @if(!empty($settings['header_topbar_text']) || $headerLayout === 'industrial')
    <div class="bg-secondary text-white text-xs">
        <div class="container mx-auto px-4 py-2 flex flex-wrap gap-4 justify-between">
            <span>{{ $settings['header_topbar_text'] ?? ($settings['site_tagline'] ?? '') }}</span>
            <span class="flex gap-4">
                @if(!empty($settings['phone']))<a href="tel:{{ preg_replace('/[^0-9+]/','',$settings['phone']) }}">{{ \App\Support\Persian::digits($settings['phone']) }}</a>@endif
                @if(!empty($settings['email']))<a href="mailto:{{ $settings['email'] }}">{{ $settings['email'] }}</a>@endif
            </span>
        </div>
    </div>
    @endif
    <header class="{{ $headerDark ? 'bg-secondary text-white' : 'bg-surface shadow-sm' }} {{ filter_var($settings['header_sticky'] ?? '1', FILTER_VALIDATE_BOOLEAN) ? 'sticky top-0' : '' }} z-40">
        <div class="container mx-auto px-4 py-4 flex flex-wrap items-center gap-4 {{ $headerLayout === 'centered' ? 'justify-center text-center' : 'justify-between' }}">
            <a href="{{ route('home') }}" class="flex items-center gap-3 text-xl font-bold">
                @if($activeLogo)<img src="{{ $activeLogo->url }}" alt="{{ $activeLogo->alt ?: $siteName }}" style="height:var(--logo-height)" class="w-auto" loading="lazy">@endif
                <span>{{ $siteName }}@if(!empty($settings['site_tagline']))<small class="block text-xs font-normal opacity-80">{{ $settings['site_tagline'] }}</small>@endif</span>
            </a>
            <nav class="flex flex-wrap items-center gap-4 text-sm" aria-label="{{ app()->getLocale() === 'en' ? 'Main menu' : 'منوی اصلی' }}">
                @if($headerMenu && $headerMenu->rootItems->isNotEmpty())
                    @foreach($headerMenu->rootItems as $item)
                        <span class="relative group">
                            <a href="{{ $item->href }}" target="{{ $item->target }}" @if($item->target === '_blank') rel="noopener noreferrer" @endif class="hover-primary">{{ $item->title }}</a>
                            @if($item->children->isNotEmpty())
                                <span class="hidden group-hover:flex group-focus-within:flex flex-col absolute start-0 top-full bg-surface shadow-lg rounded-lg p-3 gap-2 min-w-40 z-50" data-a11y-submenu>
                                    @foreach($item->children as $child)
                                        <a href="{{ $child->href }}" target="{{ $child->target }}" @if($child->target === '_blank') rel="noopener noreferrer" @endif class="hover-primary">{{ $child->title }}</a>
                                    @endforeach
                                </span>
                            @endif
                        </span>
                    @endforeach
                @else
                    <a href="{{ route('home') }}" class="hover-primary">خانه</a>
                    @if(\App\Support\Modules::enabled('blog'))<a href="{{ route('articles.index') }}" class="hover-primary">مقالات</a>@endif
                    <a href="{{ route('products.index') }}" class="hover-primary">{{ \App\Support\Commerce::productsLabel() }}</a>
                    <a href="{{ route('pages.show', 'about') }}" class="hover-primary">درباره ما</a>
                    <a href="{{ route('contact.create') }}" class="hover-primary">تماس با ما</a>
                @endif
            </nav>
            @include('front.partials.language-switcher')
            <button type="button" data-arman-dark-toggle aria-pressed="{{ $darkMode ? 'true' : 'false' }}"
                    aria-label="{{ app()->getLocale() === 'en' ? 'Toggle dark mode' : 'تغییر حالت روشن/تاریک' }}" title="{{ app()->getLocale() === 'en' ? 'Dark mode' : 'حالت روشن/تاریک' }}" class="text-sm hover-primary min-w-9 min-h-9"><span aria-hidden="true">◐</span></button>
            @if($showSearch)
            <form action="{{ route('search') }}" method="get" class="flex items-center gap-2" role="search">
                <label class="sr-only" for="header-search">{{ app()->getLocale() === 'en' ? 'Search' : 'جستجو' }}</label>
                <input id="header-search" type="search" name="q" value="{{ request('q') }}" placeholder="{{ app()->getLocale() === 'en' ? 'Search…' : 'جستجو…' }}" list="header-search-suggestions" autocomplete="off" data-suggest class="border rounded-lg px-3 py-2 text-sm text-gray-800">
                <datalist id="header-search-suggestions"></datalist>
                <button class="btn-primary text-white px-3 py-2 text-sm">{{ app()->getLocale() === 'en' ? 'Search' : 'جستجو' }}</button>
            </form>
            @endif
            @if($showPhone && !empty($settings['phone']))
                <a href="tel:{{ preg_replace('/[^0-9+]/','',$settings['phone']) }}" class="text-sm font-bold">{{ \App\Support\Persian::digits($settings['phone']) }}</a>
            @endif
            @if($canBuy && $showCart)
                @if($miniCart)
                    @include('front.shop.mini-cart')
                @else
                    <a href="{{ route('cart.index') }}" class="text-sm hover-primary"
                       aria-label="{{ filled($settings['cart_title'] ?? null) ? $settings['cart_title'] : 'سبد خرید' }}">{{ filled($settings['cart_title'] ?? null) ? $settings['cart_title'] : 'سبد خرید' }}
                        @if(\App\Support\Cart::count())<span class="btn-cart text-white rounded-full px-2 py-0.5 text-xs">{{ \App\Support\Persian::digits(\App\Support\Cart::count()) }}</span>@endif
                    </a>
                @endif
            @endif
            @auth
                <a href="{{ route('account.orders') }}" class="text-sm hover-primary">حساب من</a>
                <form action="{{ route('account.logout') }}" method="post" class="inline">@csrf<button class="text-sm hover-primary">خروج</button></form>
            @elseif($showAccount)
                <a href="{{ route('account.login') }}" class="text-sm hover-primary">ورود / ثبت‌نام</a>
            @endauth
            @if(!empty($settings['header_cta_text']) && !empty($settings['header_cta_url']))
                <a href="{{ $settings['header_cta_url'] }}" class="btn-primary btn-{{ $settings['button_style'] ?? 'rounded' }} text-white px-4 py-2 text-sm font-bold">{{ $settings['header_cta_text'] }}</a>
            @endif
        </div>
    </header>
    @endif
    @if(\App\Support\Theme::previewing())
        <div class="bg-amber-100 text-amber-900 text-center text-sm py-2 px-4" role="status">
            حالت پیش‌نمایش قالب «{{ \App\Support\Theme::meta()['name'] ?? \App\Support\Theme::active() }}»؛ هنوز روی سایت اعمال نشده و بازدیدکننده‌ها آن را نمی‌بینند.
            <a href="{{ url('/admin/theme-studio') }}" class="font-bold underline">بازگشت به استودیو قالب</a>
            <span aria-hidden="true">·</span>
            <a href="{{ url('/') }}" class="font-bold underline">دیدن سایت فعلی</a>
        </div>
    @endif
    @if(session('success'))<div class="container mx-auto px-4 mt-4"><p class="bg-green-50 border border-green-300 text-green-900 rounded-lg px-4 py-3 text-sm" role="status" aria-live="polite">{{ session('success') }}</p></div>@endif
    @if(session('error'))<div class="container mx-auto px-4 mt-4"><p class="bg-red-50 border border-red-300 text-red-900 rounded-lg px-4 py-3 text-sm" role="alert" aria-live="assertive">{{ session('error') }}</p></div>@endif
    <main id="main-content" tabindex="-1">@yield('content')</main>
    {{-- v13: per-section inject custom codes (admin only, PHP stripped) --}}
    @foreach(['general_custom_code','brand_custom_code','theme_custom_code','commerce_custom_code'] as $codeKey)
        @if(filled(trim((string) ($settings[$codeKey] ?? '')))){!! \App\Support\CustomCode::render($settings[$codeKey]) !!}@endif
    @endforeach
    @if(filled(trim((string) ($settings['footer_custom_code'] ?? ''))))
        {{-- fix-23: admin custom footer code replaces default footer entirely; PHP tags stripped, never executed --}}
        {!! \App\Support\CustomCode::render($settings['footer_custom_code']) !!}
    @else
    <footer class="bg-secondary text-gray-200 mt-16 py-10 text-sm">
        <div class="container mx-auto px-4 grid gap-8 {{ $footerLayout === 'simple' || $footerLayout === 'minimal' ? 'md:grid-cols-1 text-center' : 'md:grid-cols-'.min(4, max(1, count($footerColumns))) }}">
            @foreach($footerColumns as $column)
                <div>
                    @if(!empty($column['title']))<h2 class="font-bold text-white mb-3 text-base">{{ $column['title'] }}</h2>@endif
                    @switch($column['type'] ?? 'text')
                        @case('menu')
                            <nav class="flex flex-col gap-2" aria-label="منوی فوتر">
                                @if($footerMenu && $footerMenu->rootItems->isNotEmpty())
                                    @foreach($footerMenu->rootItems as $item)<a href="{{ $item->href }}" target="{{ $item->target }}" class="hover:text-white">{{ $item->title }}</a>@endforeach
                                @else
                                    <a href="{{ route('products.index') }}">{{ \App\Support\Commerce::productsLabel() }}</a>
                                    <a href="{{ route('contact.create') }}">تماس با ما</a>
                                @endif
                            </nav>
                            @break
                        @case('contact')
                            <div class="space-y-2">
                                @if(!empty($settings['phone']))<p>تلفن: <a href="tel:{{ preg_replace('/[^0-9+]/','',$settings['phone']) }}">{{ \App\Support\Persian::digits($settings['phone']) }}</a></p>@endif
                                @if($whatsappDigits)<p>واتساپ: <a href="https://wa.me/{{ $whatsappDigits }}" target="_blank" rel="noopener noreferrer">{{ \App\Support\Persian::digits($settings['whatsapp']) }}</a></p>@endif
                                @if(!empty($settings['email']))<p>ایمیل: <a href="mailto:{{ $settings['email'] }}">{{ $settings['email'] }}</a></p>@endif
                                @if(!empty($settings['address']))<p>آدرس: {{ $settings['address'] }}</p>@endif
                            </div>
                            @break
                        @case('social')
                            <p class="flex flex-wrap gap-3">
                                @foreach(['instagram'=>'اینستاگرام','telegram'=>'تلگرام','linkedin'=>'لینکدین','aparat'=>'آپارات/یوتیوب'] as $key => $label)
                                    @if(!empty($settings[$key]))<a href="{{ $settings[$key] }}" target="_blank" rel="noopener noreferrer">{{ $label }}</a>@endif
                                @endforeach
                            </p>
                            @break
                        @case('newsletter')
                            @if(\App\Support\Modules::enabled('newsletter'))
                            <form action="{{ route('newsletter.subscribe') }}" method="post" class="flex gap-2">
                                @csrf<span class="sr-only" aria-hidden="true"><label>وب‌سایت<input type="text" name="website" tabindex="-1" autocomplete="off"></label></span>
                                <label class="sr-only" for="footer-newsletter-email">ایمیل خبرنامه</label>
                                <input id="footer-newsletter-email" type="email" name="email" required placeholder="ایمیل برای خبرنامه" autocomplete="email" class="border rounded-lg px-3 py-2 text-sm text-gray-800 flex-1">
                                <button class="btn-primary text-white px-3 py-2 text-sm">عضویت</button>
                            </form>
                            @endif
                            @break
                        @case('badges')
                            @if(!empty($settings['enamad_link']))
                                <a href="{{ $settings['enamad_link'] }}" target="_blank" rel="noopener noreferrer" class="underline">نماد اعتماد الکترونیکی</a>
                            @endif
                            @break
                        @default
                            <p class="leading-7">{{ $column['text'] ?? $settings['footer_text'] ?? $settings['meta_description'] ?? '' }}</p>
                    @endswitch
                </div>
            @endforeach
        </div>
        <div class="container mx-auto px-4 mt-8 pt-4 border-t border-white/10 flex flex-wrap gap-3 justify-between">
            <span>{{ $settings['copyright_text'] ?? ('© '.$siteName) }}</span>
            @if(filter_var($settings['footer_show_social'] ?? '1', FILTER_VALIDATE_BOOLEAN))
            <span class="flex gap-3">
                @foreach(['instagram'=>'اینستاگرام','telegram'=>'تلگرام','linkedin'=>'لینکدین'] as $key => $label)
                    @if(!empty($settings[$key]))<a href="{{ $settings[$key] }}" target="_blank" rel="noopener noreferrer">{{ $label }}</a>@endif
                @endforeach
            </span>
            @endif
        </div>
    </footer>
    @endif
    @if($whatsappDigits)
        <a href="https://wa.me/{{ $whatsappDigits }}" target="_blank" rel="noopener noreferrer" class="fixed bottom-5 start-5 btn-primary text-white px-4 py-3 rounded-full shadow-lg text-sm z-40" aria-label="گفتگو در واتساپ (در پنجره جدید باز می‌شود)">واتساپ</a>
    @endif
    @if(filter_var($settings['cookie_consent_enabled'] ?? '0', FILTER_VALIDATE_BOOLEAN))
    <div id="arman-cookie" role="region" aria-label="اطلاع‌رسانی کوکی" class="fixed bottom-5 end-5 z-50 max-w-sm rounded-xl bg-surface shadow-xl p-4 text-sm" hidden>
        <p>{{ $settings['cookie_consent_text'] ?? 'برای بهبود تجربه کاربری از کوکی استفاده می‌کنیم.' }}</p>
        <button id="arman-cookie-accept" class="btn-primary text-white px-4 py-2 mt-3">پذیرفتن</button>
    </div>
    <script>
        (function(){var box=document.getElementById('arman-cookie');if(!box)return;
        if(!localStorage.getItem('arman_cookie_consent'))box.hidden=false;
        document.getElementById('arman-cookie-accept').addEventListener('click',function(){
            localStorage.setItem('arman_cookie_consent','1');box.hidden=true;});})();
    </script>
    @endif
    {!! \App\Support\CustomCode::render($settings['footer_scripts'] ?? '') !!}
    @if(filled(trim((string) ($settings['global_custom_js'] ?? ''))))<script>{!! \App\Support\CustomCode::render($settings['global_custom_js']) !!}</script>@endif
    {!! \App\Support\CustomCode::render($settings['body_end_custom_code'] ?? '') !!}
    @include('front.partials.search-suggest-script')
    @include('front.partials.a11y-scripts')
</body>
</html>
