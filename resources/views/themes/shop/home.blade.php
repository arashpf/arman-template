@extends(\App\Support\Theme::layout())
@section('content')
@if(!empty($homePage) && !empty($homePage->blocks))
    @include('front.partials.blocks', ['blocks' => $homePage->blocks])
@endif
<section class="py-14 bg-emerald-700 text-white">
    <div class="container mx-auto px-4 text-center">
        <h1 class="text-3xl md:text-4xl font-bold mb-4">{{ $settings['site_name'] ?? config('app.name') }}</h1>
        <p class="mb-8 opacity-90">{{ $settings['site_tagline'] ?? $settings['meta_description'] ?? '' }}</p>
        <a href="{{ route('products.index') }}" class="bg-white text-emerald-800 px-6 py-3 rounded-lg font-bold">مشاهده و خرید محصولات</a>
    </div>
</section>
@if($latestProducts->isNotEmpty())
<section class="py-16"><div class="container mx-auto px-4">
    <h2 class="text-2xl font-bold mb-8">محصولات فروشگاه</h2>
    <div class="grid gap-6 md:grid-cols-3">@foreach($latestProducts as $product)@include('front.partials.product-card')@endforeach</div>
</div></section>
@endif
@endsection
