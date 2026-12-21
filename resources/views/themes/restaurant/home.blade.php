@extends(\App\Support\Theme::layout())
@section('content')
@if(!empty($homePage) && !empty($homePage->blocks))
    @include('front.partials.blocks', ['blocks' => $homePage->blocks])
@endif
<section class="theme-hero theme-hero--restaurant">
    <div class="container mx-auto px-4 grid gap-10 md:grid-cols-2 items-center">
        <div>
            <p class="theme-eyebrow">طعم اصیل، هر روز تازه</p>
            <h1 class="text-3xl md:text-5xl font-extrabold leading-tight mb-4">{{ $settings['site_name'] ?? config('app.name') }}</h1>
            <p class="opacity-80 leading-8 mb-8">{{ $settings['site_tagline'] ?? $settings['meta_description'] ?? '' }}</p>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('contact.create') }}" class="btn-primary text-white px-6 py-3 font-bold">رزرو میز / سفارش</a>
                <a href="{{ route('products.index') }}" class="btn-outline px-6 py-3 font-bold">دیدن منو</a>
            </div>
            @if(!empty($settings['phone']))
                <p class="mt-6 text-sm opacity-80">تماس: <a class="font-bold" href="tel:{{ preg_replace('/[^0-9+]/', '', $settings['phone']) }}">{{ \App\Support\Persian::digits($settings['phone']) }}</a></p>
            @endif
        </div>
        <ul class="grid gap-4" aria-label="ویژگی‌ها">
                <li class="arman-card card-soft p-5">
                    <h2 class="font-bold mb-1">منوی روز</h2>
                    <p class="opacity-70 text-sm leading-7">غذاهای تازه با مواد اولیه روزانه</p>
                </li>
                <li class="arman-card card-soft p-5">
                    <h2 class="font-bold mb-1">رزرو میز</h2>
                    <p class="opacity-70 text-sm leading-7">برای مهمانی و دورهمی، از قبل جا بگیرید</p>
                </li>
                <li class="arman-card card-soft p-5">
                    <h2 class="font-bold mb-1">سفارش بیرون‌بر</h2>
                    <p class="opacity-70 text-sm leading-7">تماس بگیرید، آماده تحویل می‌شود</p>
                </li>
        </ul>
    </div>
</section>

@if(!empty($latestProducts) && $latestProducts->isNotEmpty())
<section class="section-space"><div class="container mx-auto px-4">
    <div class="flex items-center justify-between mb-8">
        <h2 class="text-2xl font-bold">منتخب منو</h2>
        <a href="{{ route('products.index') }}" class="text-primary text-sm">همه موارد ←</a>
    </div>
    <div class="grid gap-6 md:grid-cols-3">@foreach($latestProducts as $product)@include('front.partials.product-card')@endforeach</div>
</div></section>
@endif
<section class="section-space bg-surface"><div class="container mx-auto px-4 max-w-3xl text-center">
    <h2 class="text-2xl font-bold mb-4">امشب مهمان ما باشید</h2>
    <p class="opacity-80 leading-8 mb-8">برای رزرو میز یا سفارش، همین حالا تماس بگیرید یا فرم تماس را پر کنید.</p>
    <a href="{{ route('contact.create') }}" class="btn-primary text-white px-6 py-3 font-bold inline-block">رزرو میز / سفارش</a>
</div></section>
@endsection
