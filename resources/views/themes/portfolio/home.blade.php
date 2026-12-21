@extends(\App\Support\Theme::layout())
@section('content')
@if(!empty($homePage) && !empty($homePage->blocks))
    @include('front.partials.blocks', ['blocks' => $homePage->blocks])
@endif
<section class="theme-hero theme-hero--portfolio">
    <div class="container mx-auto px-4 grid gap-10 md:grid-cols-2 items-center">
        <div>
            <p class="theme-eyebrow">سلام، من اینجا کارهایم را نشان می‌دهم</p>
            <h1 class="text-3xl md:text-5xl font-extrabold leading-tight mb-4">{{ $settings['site_name'] ?? config('app.name') }}</h1>
            <p class="opacity-80 leading-8 mb-8">{{ $settings['site_tagline'] ?? $settings['meta_description'] ?? '' }}</p>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('contact.create') }}" class="btn-primary text-white px-6 py-3 font-bold">شروع همکاری</a>
                <a href="{{ route('pages.show', 'about') }}" class="btn-outline px-6 py-3 font-bold">نمونه‌کارها</a>
            </div>
            @if(!empty($settings['phone']))
                <p class="mt-6 text-sm opacity-80">تماس: <a class="font-bold" href="tel:{{ preg_replace('/[^0-9+]/', '', $settings['phone']) }}">{{ \App\Support\Persian::digits($settings['phone']) }}</a></p>
            @endif
        </div>
        <ul class="grid gap-4" aria-label="ویژگی‌ها">
                <li class="arman-card card-soft p-5">
                    <h2 class="font-bold mb-1">طراحی و اجرا</h2>
                    <p class="opacity-70 text-sm leading-7">از ایده تا تحویل، یکدست و دقیق</p>
                </li>
                <li class="arman-card card-soft p-5">
                    <h2 class="font-bold mb-1">پروژه‌های واقعی</h2>
                    <p class="opacity-70 text-sm leading-7">نمونه‌کارهای اجراشده برای مشتری‌های مختلف</p>
                </li>
                <li class="arman-card card-soft p-5">
                    <h2 class="font-bold mb-1">پاسخ‌گویی سریع</h2>
                    <p class="opacity-70 text-sm leading-7">ارتباط مستقیم، بدون واسطه</p>
                </li>
        </ul>
    </div>
</section>

@if(!empty($latestArticles) && $latestArticles->isNotEmpty() && \App\Support\Modules::enabled('blog'))
<section class="section-space"><div class="container mx-auto px-4">
    <div class="flex items-center justify-between mb-8">
        <h2 class="text-2xl font-bold">آخرین نوشته‌ها</h2>
        <a href="{{ route('articles.index') }}" class="text-primary text-sm">همه مقالات ←</a>
    </div>
    <div class="grid gap-6 md:grid-cols-3">@foreach($latestArticles as $article)@include('front.partials.article-card')@endforeach</div>
</div></section>
@endif
<section class="section-space bg-surface"><div class="container mx-auto px-4 max-w-3xl text-center">
    <h2 class="text-2xl font-bold mb-4">پروژه‌ای در ذهن دارید؟</h2>
    <p class="opacity-80 leading-8 mb-8">پیام بدهید تا درباره‌اش صحبت کنیم.</p>
    <a href="{{ route('contact.create') }}" class="btn-primary text-white px-6 py-3 font-bold inline-block">شروع همکاری</a>
</div></section>
@endsection
