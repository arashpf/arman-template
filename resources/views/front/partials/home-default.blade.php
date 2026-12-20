<section class="bg-gradient-to-b from-blue-50 to-white py-20">
    <div class="container mx-auto px-4 text-center">
        <h1 class="text-3xl md:text-4xl font-bold mb-4">{{ $settings['site_name'] ?? config('app.name') }}</h1>
        <p class="text-gray-600 mb-8">{{ $settings['site_tagline'] ?? $settings['meta_description'] ?? '' }}</p>
        <div class="flex justify-center gap-3">
            <a href="{{ route('contact.create') }}" class="btn-primary text-white px-6 py-3 rounded-lg">تماس با ما</a>
            <a href="{{ route('products.index') }}" class="bg-white border px-6 py-3 rounded-lg">مشاهده {{ \App\Support\Commerce::productsLabel() }}</a>
        </div>
    </div>
</section>
@if($latestProducts->isNotEmpty())
<section class="py-16"><div class="container mx-auto px-4">
    <div class="flex items-center justify-between mb-8"><h2 class="text-2xl font-bold">{{ \App\Support\Commerce::productsLabel() }}</h2><a href="{{ route('products.index') }}" class="text-primary text-sm">همه ←</a></div>
    <div class="grid gap-6 md:grid-cols-3">@foreach($latestProducts as $product)@include('front.partials.product-card')@endforeach</div>
</div></section>
@endif
@if(\App\Support\Modules::enabled('blog') && $latestArticles->isNotEmpty())
<section class="py-16 bg-white"><div class="container mx-auto px-4">
    <div class="flex items-center justify-between mb-8"><h2 class="text-2xl font-bold">آخرین مقالات</h2><a href="{{ route('articles.index') }}" class="text-primary text-sm">همه مقالات ←</a></div>
    <div class="grid gap-6 md:grid-cols-3">@foreach($latestArticles as $article)@include('front.partials.article-card')@endforeach</div>
</div></section>
@endif
<section id="about" class="py-16"><div class="container mx-auto px-4 max-w-3xl">
    <h2 class="text-2xl font-bold mb-4">درباره ما</h2>
    <p class="text-gray-600 leading-8">{{ $settings['about_text'] ?? '' }}</p>
    <a href="{{ route('pages.show','about') }}" class="text-primary text-sm">بیشتر بدانید ←</a>
</div></section>
<section id="contact" class="py-16 bg-white"><div class="container mx-auto px-4">
    <h2 class="text-2xl font-bold mb-6 text-center">تماس با ما</h2>
    <div class="grid md:grid-cols-2 gap-8">
        <div class="space-y-3 text-sm">
            @if(!empty($settings['phone']))<p>تلفن: {{ \App\Support\Persian::digits($settings['phone']) }}</p>@endif
            @if(!empty($settings['whatsapp']))<p>واتساپ: {{ \App\Support\Persian::digits($settings['whatsapp']) }}</p>@endif
            @if(!empty($settings['email']))<p>ایمیل: {{ $settings['email'] }}</p>@endif
            @if(!empty($settings['address']))<p>آدرس: {{ $settings['address'] }}</p>@endif
            <a href="{{ route('contact.create') }}" class="inline-block btn-primary text-white px-5 py-2 rounded-lg mt-2">ارسال پیام</a>
        </div>
        <div class="h-72 rounded-lg overflow-hidden bg-gray-100">
            @php $lat = is_numeric($settings['map_lat'] ?? null) ? (float)$settings['map_lat'] : null; $lng = is_numeric($settings['map_lng'] ?? null) ? (float)$settings['map_lng'] : null; $zoom = is_numeric($settings['map_zoom'] ?? null) ? (int)$settings['map_zoom'] : 15; @endphp
            @if($lat !== null && $lng !== null)
                <iframe class="w-full h-full" title="نقشه موقعیت" loading="lazy" referrerpolicy="no-referrer-when-downgrade" src="https://maps.google.com/maps?q={{ $lat }},{{ $lng }}&z={{ $zoom }}&output=embed" allowfullscreen></iframe>
            @endif
        </div>
    </div>
</div></section>
