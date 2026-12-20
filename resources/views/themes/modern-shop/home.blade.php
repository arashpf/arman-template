@extends(\App\Support\Theme::layout())
@section('content')
@if(!empty($homePage) && !empty($homePage->blocks))
    @include('front.partials.blocks', ['blocks' => $homePage->blocks])
@endif
<section class="theme-hero theme-hero--modern-shop">
    <div class="container mx-auto px-4 text-center">
        <p class="theme-eyebrow">خرید آنلاین، ارسال سریع</p>
        <h1 class="text-3xl md:text-5xl font-extrabold leading-tight mb-4">{{ $settings['site_name'] ?? config('app.name') }}</h1>
        <p class="opacity-90 leading-8 mb-8 max-w-2xl mx-auto">{{ $settings['site_tagline'] ?? $settings['meta_description'] ?? '' }}</p>
        <form action="{{ route('search') }}" method="get" role="search" class="flex max-w-xl mx-auto gap-2">
            <label class="sr-only" for="modern-shop-search">جستجوی محصول</label>
            <input id="modern-shop-search" type="search" name="q" placeholder="دنبال چه محصولی هستید؟"
                   class="flex-1 border-0 px-4 py-3 text-gray-800" style="border-radius:var(--radius)">
            <button class="bg-white text-gray-900 px-5 py-3 font-bold" style="border-radius:var(--radius)">جستجو</button>
        </form>
        <ul class="flex flex-wrap justify-center gap-6 mt-8 text-sm" aria-label="مزیت‌های خرید">
            <li>ضمانت اصالت کالا</li><li>ارسال سریع</li><li>پرداخت امن</li><li>پشتیبانی پاسخ‌گو</li>
        </ul>
    </div>
</section>
@if(!empty($latestProducts) && $latestProducts->isNotEmpty())
<section class="section-space"><div class="container mx-auto px-4">
    <div class="flex items-center justify-between mb-8">
        <h2 class="text-2xl font-bold">تازه‌ترین محصولات</h2>
        <a href="{{ route('products.index') }}" class="text-primary text-sm">مشاهده همه ←</a>
    </div>
    <div class="grid gap-6 sm:grid-cols-2 md:grid-cols-3">@foreach($latestProducts as $product)@include('front.partials.product-card')@endforeach</div>
</div></section>
@endif
@if(!empty($latestArticles) && $latestArticles->isNotEmpty() && \App\Support\Modules::enabled('blog'))
<section class="section-space bg-surface"><div class="container mx-auto px-4">
    <h2 class="text-2xl font-bold mb-8">راهنمای خرید و مجله</h2>
    <div class="grid gap-6 md:grid-cols-3">@foreach($latestArticles as $article)@include('front.partials.article-card')@endforeach</div>
</div></section>
@endif
@endsection
