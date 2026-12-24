@extends(\App\Support\Theme::layout())
@section('title', $product->meta_title ?: $product->title.' | '.($settings['site_name'] ?? ''))
@section('meta_description', $product->meta_description ?: \Illuminate\Support\Str::limit(strip_tags($product->excerpt ?? $product->description ?? ''), 160))
@section('canonical', route('products.show', $product->slug))
@section('og_type', 'product')
@if($product->cover)@section('og_image', $product->cover->url)@endif
@section('json_ld')
{!! \App\Support\SchemaMarkup::scripts(
    \App\Support\SchemaMarkup::product($product, route('products.show', $product->slug)),
    \App\Support\SchemaMarkup::breadcrumb([
        ['name' => 'خانه', 'url' => url('/')],
        ['name' => \App\Support\Commerce::productsLabel(), 'url' => route('products.index')],
        ['name' => $product->title],
    ]),
) !!}
@endsection
@section('content')
@if(filled(trim((string) ($product->custom_code ?? ''))) && ($product->custom_code_mode ?? 'inject') === 'replace')
{!! \App\Support\CustomCode::render($product->custom_code) !!}
@else
@php
    $canBuy = method_exists($product, 'canBuy') ? $product->canBuy() : \App\Support\Commerce::canBuy();
    $canQuote = method_exists($product, 'canQuote')
        ? $product->canQuote()
        : (\App\Support\Commerce::canQuote() && $product->quote_enabled);
    $canBook = method_exists(\App\Support\Commerce::class, 'canBook')
        ? \App\Support\Commerce::canBook()
        : filter_var($settings['commerce_booking_enabled'] ?? '0', FILTER_VALIDATE_BOOLEAN);
    $productType = method_exists($product, 'productType') ? $product->productType() : ($product->product_type ?? 'physical');
    $typeLabel = ['digital' => 'محصول دانلودی', 'course' => 'دوره آموزشی', 'subscription' => 'اشتراکی',
        'service' => 'خدماتی', 'variable' => 'دارای گزینه‌های مختلف', 'quote' => 'استعلامی'][$productType] ?? null;
    $variants = collect();
    try {
        $variants = collect($product->variants ?? [])
            ->filter(fn ($v) => $v->is_active ?? true)
            ->sortBy(fn ($v) => $v->sort_order ?? 0)->values();
    } catch (\Throwable) {
    }
    $priceFor = function ($variant = null, $quantity = 1) use ($product) {
        try {
            return method_exists($product, 'effectivePriceFor')
                ? $product->effectivePriceFor($quantity, auth()->user(), $variant)
                : $product->effectivePrice();
        } catch (\Throwable) {
            return $product->effectivePrice();
        }
    };
    $price = $priceFor($variants->first());
    $showsPrice = \App\Support\Commerce::showsPrice() && $price !== null;
    $saleActive = method_exists($product, 'saleActive')
        ? $product->saleActive()
        : ($product->sale_price && $product->price && $product->sale_price < $product->price);
    $buyText = method_exists(\App\Support\Commerce::class, 'buyButtonText')
        ? \App\Support\Commerce::buyButtonText()
        : (filled($settings['commerce_buy_button_text'] ?? null) ? $settings['commerce_buy_button_text'] : 'افزودن به سبد خرید');
    $quoteText = method_exists(\App\Support\Commerce::class, 'quoteButtonText')
        ? \App\Support\Commerce::quoteButtonText()
        : (filled($settings['commerce_quote_button_text'] ?? null) ? $settings['commerce_quote_button_text']
            : (filled($settings['quote_button_text'] ?? null) ? $settings['quote_button_text'] : 'درخواست استعلام قیمت'));
    $bookingText = filled($settings['commerce_booking_button_text'] ?? null) ? $settings['commerce_booking_button_text'] : 'رزرو / درخواست نوبت';
    $tiers = collect(is_array($product->tier_prices ?? null) ? $product->tier_prices : [])
        ->map(function ($tier, $key) {
            return is_array($tier)
                ? ['min' => (int) ($tier['min_quantity'] ?? $tier['quantity'] ?? $tier['min'] ?? 0), 'price' => $tier['price'] ?? null]
                : ['min' => (int) $key, 'price' => $tier];
        })
        ->filter(fn ($tier) => $tier['min'] > 0 && $tier['price'] !== null)
        ->sortBy('min')->values();
    $related = collect($relatedProducts ?? []);
    if ($related->isEmpty() && method_exists($product, 'relatedProducts')) {
        try { $related = $product->relatedProducts(); } catch (\Throwable) { $related = collect(); }
    }
    if ($related->isEmpty() && $product->category_id) {
        try {
            $related = \App\Models\Product::published()->with(['cover', 'category'])
                ->where('category_id', $product->category_id)->where('id', '!=', $product->id)
                ->limit(3)->get();
        } catch (\Throwable) {
            $related = collect();
        }
    }
    $inStock = $variants->isNotEmpty()
        ? $variants->contains(fn ($v) => !($v->manage_stock ?? false) || (int) ($v->stock ?? 0) > 0)
        : $product->inStock();
@endphp
<section class="section-space"><div class="container mx-auto px-4 max-w-4xl">
    <a href="{{ route('products.index') }}" class="text-sm text-primary">→ بازگشت به {{ \App\Support\Commerce::productsLabel() }}</a>
    <h1 class="text-3xl font-bold mt-4 mb-4">{{ $product->title }}</h1>
    <p class="flex flex-wrap gap-2 items-center mb-4">
        @if($product->category)
            <a href="{{ route('products.index', ['category' => $product->category->slug]) }}" class="text-primary text-sm">{{ $product->category->name }}</a>
        @endif
        @if($typeLabel)<span class="text-xs bg-gray-100 text-gray-700 rounded-full px-2 py-0.5">{{ $typeLabel }}</span>@endif
        @if(!empty($product->duration_days))
            <span class="text-xs bg-gray-100 text-gray-700 rounded-full px-2 py-0.5">
                مدت دسترسی: {{ \App\Support\Persian::digits($product->duration_days) }} روز
            </span>
        @endif
        @if($product->sku)<span class="text-xs opacity-80">کد کالا: {{ $product->sku }}</span>@endif
    </p>
    @if($product->cover)
        <img src="{{ $product->cover->url }}" alt="{{ $product->cover->alt ?: $product->title }}"
             class="w-full" style="border-radius:var(--radius)" loading="lazy">
    @endif

    @if($showsPrice)
        <p class="my-6" aria-live="polite">
            @if($saleActive && $product->price)
                <span class="opacity-50 line-through ml-2">{{ \App\Support\Persian::price($product->price) }}</span>
                <span class="text-xs bg-red-600 text-white rounded-full px-2 py-0.5 ml-2">
                    {{ \App\Support\Persian::digits(round((1 - $price / $product->price) * 100)) }}٪ تخفیف
                </span>
            @endif
            <span class="text-primary text-xl font-bold" data-product-price>{{ \App\Support\Persian::price($price) }}</span>
            @if($saleActive && !empty($product->sale_ends_at))
                <span class="block text-sm text-red-600 mt-1">
                    حراج تا {{ \App\Support\Persian::digits(\Illuminate\Support\Carbon::parse($product->sale_ends_at)->format('Y/m/d H:i')) }}
                </span>
            @endif
            @if(!empty($product->b2b_price))
                <span class="block text-sm opacity-70 mt-1">
                    قیمت سازمانی / خرید عمده: {{ \App\Support\Persian::price($product->b2b_price) }}
                    @guest — برای اعمال قیمت سازمانی وارد حساب سازمانی شوید. @endguest
                </span>
            @endif
        </p>
        @if($tiers->isNotEmpty())
            <div class="arman-card card-{{ $settings['card_style'] ?? 'shadow' }} p-4 mb-6 max-w-md">
                <h2 class="font-bold mb-2 text-sm">قیمت پلکانی بر اساس تعداد</h2>
                <table class="w-full text-sm">
                    <thead><tr class="text-right opacity-70"><th class="py-1">تعداد</th><th class="py-1">قیمت واحد</th></tr></thead>
                    <tbody>
                        @foreach($tiers as $tier)
                            <tr class="border-t">
                                <td class="py-1">از {{ \App\Support\Persian::digits($tier['min']) }} عدد</td>
                                <td class="py-1">{{ \App\Support\Persian::price($tier['price']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    @elseif(!empty($product->price_label))
        <p class="my-6 text-primary text-xl font-bold">{{ $product->price_label }}</p>
    @elseif($canQuote)
        <p class="my-6 opacity-70">قیمت این محصول با استعلام اعلام می‌شود.</p>
    @endif

    @if($canBuy)
        @if($inStock)
            <form action="{{ route('cart.add', $product->slug) }}" method="post" class="mb-8" data-buy-form>
                @csrf
                @if($variants->isNotEmpty())
                    <fieldset class="mb-4">
                        <legend class="font-bold text-sm mb-2">انتخاب گزینه</legend>
                        <div class="flex flex-wrap gap-2">
                            @foreach($variants as $variant)
                                @php
                                    $variantPrice = $priceFor($variant);
                                    $variantInStock = !($variant->manage_stock ?? false) || (int) ($variant->stock ?? 0) > 0;
                                    $variantLabel = method_exists($variant, 'label')
                                        ? $variant->label()
                                        : ($variant->name ?? $variant->title ?? ('گزینه '.$variant->id));
                                @endphp
                                <label class="border rounded-lg px-3 py-2 text-sm cursor-pointer has-[:checked]:border-current {{ $variantInStock ? '' : 'opacity-50' }}">
                                    <input type="radio" name="variant_id" value="{{ $variant->id }}" required
                                           @checked($loop->first && $variantInStock)
                                           @disabled(!$variantInStock)
                                           data-variant-option
                                           data-price-label="{{ $variantPrice !== null ? \App\Support\Persian::price($variantPrice) : '' }}"
                                           data-stock-label="{{ ($variant->manage_stock ?? false) ? 'موجودی: '.\App\Support\Persian::digits($variant->stock) : '' }}"
                                           class="ml-1">
                                    {{ $variantLabel }}
                                    @if($showsPrice && $variantPrice !== null)
                                        <span class="opacity-70">— {{ \App\Support\Persian::price($variantPrice) }}</span>
                                    @endif
                                    @unless($variantInStock)<span class="text-red-600">(ناموجود)</span>@endunless
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @endif
                <div class="flex flex-wrap items-center gap-3">
                    <label class="text-sm" for="product-quantity">تعداد</label>
                    <input id="product-quantity" type="number" name="quantity" value="1" min="1" max="99"
                           class="border rounded-lg px-3 py-2 w-20 text-gray-800">
                    <button type="submit" class="btn-cart text-white px-6 py-3 font-bold">{{ $buyText }}</button>
                    @if($canQuote)
                        <a href="#quote" class="btn-outline px-6 py-3 font-bold">{{ $quoteText }}</a>
                    @endif
                    <span class="text-sm opacity-70" data-stock-label>
                        @if($variants->isEmpty() && $product->manage_stock)
                            موجودی: {{ \App\Support\Persian::digits($product->stock) }}
                        @endif
                    </span>
                </div>
                @if(in_array($productType, ['digital', 'course'], true))
                    <p class="text-sm opacity-70 mt-3">پس از پرداخت، لینک دانلود در حساب کاربری و صفحه سفارش شما قرار می‌گیرد.</p>
                @endif
            </form>
        @else
            <p class="text-red-600 font-bold mb-8">ناموجود</p>
            @if($canQuote)<p class="mb-8"><a href="#quote" class="btn-outline px-6 py-3 font-bold inline-block">{{ $quoteText }}</a></p>@endif
        @endif
    @elseif($canQuote)
        <p class="mb-8"><a href="#quote" class="btn-primary text-white px-6 py-3 font-bold inline-block">{{ $quoteText }}</a></p>
    @endif

    @if($canBook && in_array($productType, ['service', 'course'], true) && \Illuminate\Support\Facades\Route::has('booking.create'))
        <p class="mb-8">
            <a href="{{ route('booking.create', ['product' => $product->slug]) }}" class="btn-outline px-6 py-3 font-bold inline-block">{{ $bookingText }}</a>
        </p>
    @endif

    <div class="leading-8 space-y-4">{!! \App\Support\HtmlSanitizer::clean($product->description) !!}</div>

    @if(!empty($product->specs))
        <h2 class="text-2xl font-bold mt-10 mb-4">مشخصات فنی</h2>
        <table class="w-full arman-card card-{{ $settings['card_style'] ?? 'shadow' }} overflow-hidden">
            @foreach($product->specs as $spec)
                <tr class="border-b last:border-0">
                    <th class="text-right p-3 bg-gray-50">{{ $spec['label'] ?? '' }}</th>
                    <td class="p-3">{{ $spec['value'] ?? '' }}</td>
                </tr>
            @endforeach
        </table>
    @endif

    @if($product->catalog)
        <a href="{{ $product->catalog->url }}" download class="btn-outline px-6 py-3 inline-block mt-8 font-bold">دانلود کاتالوگ محصول</a>
    @endif

    @if($canQuote)
        <div id="quote" class="arman-card card-{{ $settings['card_style'] ?? 'shadow' }} p-6 mt-10">
            <h2 class="text-2xl font-bold mb-2">{{ $quoteText }}</h2>
            <p class="opacity-70 text-sm mb-6">مشخصات و تعداد موردنیاز را بفرستید تا پیش‌فاکتور آماده شود.</p>
            <form action="{{ route('products.quote', $product->slug) }}" method="post" class="grid md:grid-cols-2 gap-4">
                @csrf
                <input type="text" name="website" class="hidden" tabindex="-1" autocomplete="off" aria-hidden="true">
                <label class="text-sm" for="quote-name">نام و نام خانوادگی *
                    <input id="quote-name" name="name" required autocomplete="name" value="{{ old('name', auth()->user()?->name) }}"
                           class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800">
                </label>
                <label class="text-sm" for="quote-company">نام شرکت
                    <input id="quote-company" name="company" autocomplete="organization" value="{{ old('company') }}"
                           class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800">
                </label>
                <label class="text-sm" for="quote-phone">شماره تماس *
                    <input id="quote-phone" name="phone" required autocomplete="tel" inputmode="tel"
                           value="{{ old('phone', auth()->user()?->phone) }}"
                           class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800">
                </label>
                <label class="text-sm" for="quote-email">ایمیل
                    <input id="quote-email" type="email" name="email" autocomplete="email"
                           value="{{ old('email', auth()->user()?->email) }}"
                           class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800">
                </label>
                <label class="text-sm" for="quote-quantity">تعداد موردنیاز
                    <input id="quote-quantity" type="number" name="quantity" min="1" value="{{ old('quantity') }}"
                           class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800">
                </label>
                @if($variants->isNotEmpty())
                    <label class="text-sm" for="quote-variant">گزینه موردنظر
                        <select id="quote-variant" name="variant_id" class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800">
                            <option value="">بدون ترجیح</option>
                            @foreach($variants as $variant)
                                <option value="{{ $variant->id }}" @selected(old('variant_id') == $variant->id)>
                                    {{ method_exists($variant, 'label') ? $variant->label() : ($variant->name ?? $variant->title) }}
                                </option>
                            @endforeach
                        </select>
                    </label>
                @endif
                <label class="text-sm md:col-span-2" for="quote-message">توضیحات فنی
                    <textarea id="quote-message" name="message" rows="4"
                              class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800">{{ old('message') }}</textarea>
                </label>
                @if($errors->any())
                    <p class="text-red-600 text-sm md:col-span-2" role="alert">{{ $errors->first() }}</p>
                @endif
                <button class="btn-primary text-white px-6 py-3 font-bold md:col-span-2">ثبت درخواست استعلام</button>
            </form>
        </div>
    @endif

    @if($related->isNotEmpty())
        <h2 class="text-2xl font-bold mt-12 mb-6">محصولات مرتبط و مکمل</h2>
        <div class="grid gap-6 md:grid-cols-3">
            @php $mainProduct = $product; @endphp
            @foreach($related as $product)
                @include('front.partials.product-card')
            @endforeach
            @php $product = $mainProduct; @endphp
        </div>
    @endif

    @if(\App\Support\Modules::enabled('comments'))
        @include('front.partials.comments', ['comments' => $product->comments, 'commentType' => 'product', 'commentSlug' => $product->slug])
    @endif
</div></section>
<script>
(function () {
    // Variant picker: price/stock follow the chosen option (vanilla JS).
    var form = document.querySelector('[data-buy-form]');
    if (!form) return;
    var priceEl = document.querySelector('[data-product-price]');
    var stockEl = form.querySelector('[data-stock-label]');
    form.querySelectorAll('[data-variant-option]').forEach(function (input) {
        input.addEventListener('change', function () {
            if (priceEl && input.dataset.priceLabel) priceEl.textContent = input.dataset.priceLabel;
            if (stockEl) stockEl.textContent = input.dataset.stockLabel || '';
        });
        if (input.checked && stockEl) stockEl.textContent = input.dataset.stockLabel || '';
    });
})();
</script>
@endif
@if(filled(trim((string) ($product->custom_code ?? ''))) && ($product->custom_code_mode ?? 'inject') !== 'replace'){!! \App\Support\CustomCode::render($product->custom_code) !!}@endif
@endsection
