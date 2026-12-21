@extends(\App\Support\Theme::layout())
@section('content')
@if(!empty($homePage) && !empty($homePage->blocks))
    @include('front.partials.blocks', ['blocks' => $homePage->blocks])
@endif
<section class="theme-hero theme-hero--education">
    <div class="container mx-auto px-4 grid gap-10 md:grid-cols-2 items-center">
        <div>
            <p class="theme-eyebrow">یادگیری، قدم‌به‌قدم تا مهارت</p>
            <h1 class="text-3xl md:text-5xl font-extrabold leading-tight mb-4">{{ $settings['site_name'] ?? config('app.name') }}</h1>
            <p class="opacity-80 leading-8 mb-8">{{ $settings['site_tagline'] ?? $settings['meta_description'] ?? '' }}</p>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('contact.create') }}" class="btn-primary text-white px-6 py-3 font-bold">ثبت‌نام و مشاوره</a>
                <a href="{{ route('products.index') }}" class="btn-outline px-6 py-3 font-bold">دوره‌ها</a>
            </div>
            @if(!empty($settings['phone']))
                <p class="mt-6 text-sm opacity-80">تماس: <a class="font-bold" href="tel:{{ preg_replace('/[^0-9+]/', '', $settings['phone']) }}">{{ \App\Support\Persian::digits($settings['phone']) }}</a></p>
            @endif
        </div>
        <ul class="grid gap-4" aria-label="ویژگی‌ها">
                <li class="arman-card card-soft p-5">
                    <h2 class="font-bold mb-1">دوره‌های تخصصی</h2>
                    <p class="opacity-70 text-sm leading-7">سرفصل کاربردی با پروژه عملی</p>
                </li>
                <li class="arman-card card-soft p-5">
                    <h2 class="font-bold mb-1">مدرس‌های باتجربه</h2>
                    <p class="opacity-70 text-sm leading-7">آموزش از متخصص‌های بازار کار</p>
                </li>
                <li class="arman-card card-soft p-5">
                    <h2 class="font-bold mb-1">پشتیبانی و مدرک</h2>
                    <p class="opacity-70 text-sm leading-7">همراهی تا پایان دوره و گواهی پایان دوره</p>
                </li>
        </ul>
    </div>
</section>

@if(!empty($latestProducts) && $latestProducts->isNotEmpty())
<section class="section-space"><div class="container mx-auto px-4">
    <div class="flex items-center justify-between mb-8">
        <h2 class="text-2xl font-bold">دوره‌های جدید</h2>
        <a href="{{ route('products.index') }}" class="text-primary text-sm">همه موارد ←</a>
    </div>
    <div class="grid gap-6 md:grid-cols-3">@foreach($latestProducts as $product)@include('front.partials.product-card')@endforeach</div>
</div></section>
@endif
@if(!empty($latestArticles) && $latestArticles->isNotEmpty() && \App\Support\Modules::enabled('blog'))
<section class="section-space"><div class="container mx-auto px-4">
    <div class="flex items-center justify-between mb-8">
        <h2 class="text-2xl font-bold">آخرین مقالات</h2>
        <a href="{{ route('articles.index') }}" class="text-primary text-sm">همه مقالات ←</a>
    </div>
    <div class="grid gap-6 md:grid-cols-3">@foreach($latestArticles as $article)@include('front.partials.article-card')@endforeach</div>
</div></section>
@endif
<section class="section-space bg-surface"><div class="container mx-auto px-4 max-w-3xl text-center">
    <h2 class="text-2xl font-bold mb-4">از همین ترم شروع کنید</h2>
    <p class="opacity-80 leading-8 mb-8">برای انتخاب دوره مناسب، درخواست مشاوره رایگان ثبت کنید.</p>
    <a href="{{ route('contact.create') }}" class="btn-primary text-white px-6 py-3 font-bold inline-block">ثبت‌نام و مشاوره</a>
</div></section>
@endsection
