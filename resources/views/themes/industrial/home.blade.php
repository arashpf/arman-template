@extends(\App\Support\Theme::layout())
@section('content')
@if(!empty($homePage) && !empty($homePage->blocks))
    @include('front.partials.blocks', ['blocks' => $homePage->blocks])
@endif
<section class="theme-hero theme-hero--industrial">
    <div class="container mx-auto px-4 grid gap-10 md:grid-cols-2 items-center">
        <div>
            <p class="theme-eyebrow">تولید و تأمین صنعتی</p>
            <h1 class="text-3xl md:text-5xl font-extrabold leading-tight mb-4">{{ $settings['site_name'] ?? config('app.name') }}</h1>
            <p class="opacity-80 leading-8 mb-8">{{ $settings['site_tagline'] ?? $settings['meta_description'] ?? '' }}</p>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('products.index') }}" class="btn-primary text-white px-6 py-3 font-bold">مشاهده کاتالوگ محصولات</a>
                <a href="{{ route('contact.create') }}" class="btn-outline px-6 py-3 font-bold">درخواست استعلام قیمت</a>
            </div>
            @if(!empty($settings['phone']))
                <p class="mt-6 text-sm opacity-80">پشتیبانی فروش: <a class="font-bold" href="tel:{{ preg_replace('/[^0-9+]/', '', $settings['phone']) }}">{{ \App\Support\Persian::digits($settings['phone']) }}</a></p>
            @endif
        </div>
        <ul class="grid grid-cols-2 gap-4 text-center" aria-label="توانمندی‌ها">
            @foreach(['تولید سفارشی','کنترل کیفیت','تحویل به‌موقع','پشتیبانی فنی'] as $capability)
                <li class="arman-card card-bordered p-5 font-bold">{{ $capability }}</li>
            @endforeach
        </ul>
    </div>
</section>
@if(!empty($latestProducts) && $latestProducts->isNotEmpty())
<section class="section-space"><div class="container mx-auto px-4">
    <div class="flex items-center justify-between mb-8">
        <h2 class="text-2xl font-bold">{{ \App\Support\Commerce::productsLabel() }}</h2>
        <a href="{{ route('products.index') }}" class="text-primary text-sm">همه محصولات ←</a>
    </div>
    <div class="grid gap-6 md:grid-cols-3">@foreach($latestProducts as $product)@include('front.partials.product-card')@endforeach</div>
</div></section>
@endif
<section class="section-space bg-surface"><div class="container mx-auto px-4">
    <h2 class="text-2xl font-bold mb-8 text-center">مراحل همکاری</h2>
    <ol class="grid gap-6 md:grid-cols-4">
        @foreach([['استعلام','ارسال مشخصات فنی و تعداد'],['پیش‌فاکتور','قیمت، زمان تحویل و شرایط پرداخت'],['تولید','ساخت و کنترل کیفیت مرحله‌ای'],['تحویل','بسته‌بندی، ارسال و پشتیبانی']] as $i => $step)
            <li class="arman-card card-bordered p-6">
                <span class="btn-primary text-white rounded-full px-3 py-1 text-sm">{{ \App\Support\Persian::digits($i + 1) }}</span>
                <h3 class="font-bold mt-3 mb-2">{{ $step[0] }}</h3>
                <p class="opacity-70 text-sm leading-7">{{ $step[1] }}</p>
            </li>
        @endforeach
    </ol>
    <p class="text-center mt-10"><a href="{{ route('contact.create') }}" class="btn-primary text-white px-6 py-3 font-bold inline-block">شروع استعلام</a></p>
</div></section>
@endsection
