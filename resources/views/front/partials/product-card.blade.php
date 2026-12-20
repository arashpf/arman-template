@php
    // Buy and quote are independent: both buttons can appear together.
    $cardCanBuy = method_exists($product, 'canBuy') ? $product->canBuy() : \App\Support\Commerce::canBuy();
    $cardCanQuote = method_exists($product, 'canQuote')
        ? $product->canQuote()
        : (\App\Support\Commerce::canQuote() && $product->quote_enabled);
    $cardPrice = null;
    try {
        $cardPrice = method_exists($product, 'effectivePriceFor')
            ? $product->effectivePriceFor(1, auth()->user())
            : $product->effectivePrice();
    } catch (\Throwable) {
        $cardPrice = $product->effectivePrice();
    }
    $cardShowsPrice = \App\Support\Commerce::showsPrice() && $cardPrice !== null;
    $cardSaleActive = method_exists($product, 'saleActive')
        ? $product->saleActive()
        : ($product->sale_price && $product->price && $product->sale_price < $product->price);
    $cardVariants = collect();
    try { $cardVariants = collect($product->variants ?? [])->filter(fn ($v) => $v->is_active ?? true); } catch (\Throwable) {}
    $cardType = method_exists($product, 'productType') ? $product->productType() : ($product->product_type ?? 'physical');
    $cardTypeLabel = ['digital' => 'دانلودی', 'course' => 'دوره آموزشی', 'subscription' => 'اشتراکی',
        'service' => 'خدماتی', 'variable' => 'دارای گزینه', 'quote' => 'استعلامی'][$cardType] ?? null;
    $buyText = method_exists(\App\Support\Commerce::class, 'buyButtonText')
        ? \App\Support\Commerce::buyButtonText()
        : (filled($settings['commerce_buy_button_text'] ?? null) ? $settings['commerce_buy_button_text'] : 'افزودن به سبد خرید');
    $quoteText = method_exists(\App\Support\Commerce::class, 'quoteButtonText')
        ? \App\Support\Commerce::quoteButtonText()
        : (filled($settings['commerce_quote_button_text'] ?? null) ? $settings['commerce_quote_button_text']
            : (filled($settings['quote_button_text'] ?? null) ? $settings['quote_button_text'] : 'درخواست استعلام قیمت'));
    $cardOutOfStock = $product->manage_stock && (int) $product->stock < 1 && $cardVariants->isEmpty();
@endphp
<article class="arman-card card-{{ $settings['card_style'] ?? 'shadow' }} overflow-hidden">
    @if($product->cover)
        <a href="{{ route('products.show', $product->slug) }}">
            <img src="{{ $product->cover->url }}" alt="{{ $product->cover->alt ?: $product->title }}"
                 class="w-full h-48 object-cover" loading="lazy">
        </a>
    @endif
    <div class="p-4">
        <p class="flex flex-wrap gap-2 items-center">
            @if($product->category)
                <a href="{{ route('products.index', ['category' => $product->category->slug]) }}" class="text-xs text-primary">{{ $product->category->name }}</a>
            @endif
            @if($cardTypeLabel)<span class="text-xs bg-gray-100 text-gray-700 rounded-full px-2 py-0.5">{{ $cardTypeLabel }}</span>@endif
            @if($cardSaleActive && $product->price)
                <span class="text-xs bg-red-600 text-white rounded-full px-2 py-0.5">
                    {{ \App\Support\Persian::digits(round((1 - $cardPrice / $product->price) * 100)) }}٪ تخفیف
                </span>
            @endif
        </p>
        <h3 class="font-bold text-lg my-2">
            <a href="{{ route('products.show', $product->slug) }}" class="hover-primary">{{ $product->title }}</a>
        </h3>
        @if($cardShowsPrice)
            <p class="mb-2">
                @if($cardSaleActive)
                    <span class="opacity-50 line-through text-sm ml-1">{{ \App\Support\Persian::price($product->price) }}</span>
                @endif
                <span class="text-primary font-bold">{{ \App\Support\Persian::price($cardPrice) }}</span>
                @if(!empty($product->b2b_price) && (int) $product->b2b_price < $cardPrice)
                    <span class="block text-xs opacity-70">قیمت سازمانی: {{ \App\Support\Persian::price($product->b2b_price) }}</span>
                @endif
                @if(!empty($product->tier_prices))
                    <span class="block text-xs opacity-70">قیمت پلکانی برای خرید تعداد بالا</span>
                @endif
            </p>
        @elseif(!empty($product->price_label))
            <p class="mb-2 text-primary font-bold">{{ $product->price_label }}</p>
        @elseif($cardCanQuote)
            <p class="mb-2 text-sm opacity-70">قیمت با استعلام</p>
        @endif
        <p class="opacity-70 text-sm">{{ \Illuminate\Support\Str::limit($product->excerpt ?? strip_tags($product->description ?? ''), 100) }}</p>
        <div class="flex flex-wrap gap-2 mt-4">
            @if($cardCanBuy && !$cardOutOfStock)
                @if($cardVariants->isNotEmpty())
                    <a href="{{ route('products.show', $product->slug) }}" class="btn-cart text-white px-4 py-2 inline-block text-sm">انتخاب گزینه و خرید</a>
                @else
                    <form action="{{ route('cart.add', $product->slug) }}" method="post" class="inline">
                        @csrf
                        <input type="hidden" name="quantity" value="1">
                        <button type="submit" class="btn-cart text-white px-4 py-2 text-sm"
                                aria-label="{{ $buyText }}: {{ $product->title }}">{{ $buyText }}</button>
                    </form>
                @endif
            @elseif($cardCanBuy && $cardOutOfStock)
                <span class="text-red-600 text-sm font-bold px-2 py-2">ناموجود</span>
            @endif
            @if($cardCanQuote)
                <a href="{{ route('products.show', $product->slug) }}#quote"
                   class="{{ $cardCanBuy ? 'btn-outline' : 'btn-primary text-white' }} px-4 py-2 inline-block text-sm"
                   aria-label="{{ $quoteText }}: {{ $product->title }}">{{ $quoteText }}</a>
            @endif
        </div>
    </div>
</article>
