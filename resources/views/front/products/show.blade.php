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
@php
    $canBuy = method_exists($product, 'canBuy') ? $product->canBuy() : \App\Support\Commerce::canBuy();
    $canQuote = method_exists($product, 'canQuote')
        ? $product->canQuote()
        : (\App\Support\Commerce::canQuote() && $product->quote_enabled);
    // fix79: per-product/site delete-or-customize for default sections.
    $showPriceNote = \App\Support\ProductSectionsSettings::enabled($product, 'price_note');
    $showRfq = $canQuote && \App\Support\ProductSectionsSettings::enabled($product, 'rfq');
    $showRelated = \App\Support\ProductSectionsSettings::enabled($product, 'related');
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
@php
    // fix80: ONE whole-page code slot. Filled = page body is this code
    // (header/footer remain); empty = default page + section slots.
    $wholePageCode = \App\Support\ProductPageCode::codeFor($product);
    // fix85: «حفظ بالای صفحه و کد بقیه صفحه» — default top untouched,
    // user code only below it (no breadcrumb/image/title in the code).
    $restPageCode = \App\Support\ProductPageCode::restCodeFor($product);
    $keepTop = $restPageCode !== null;
@endphp
@if($wholePageCode)
    @php
        $pageCrumbs = array_values(array_filter([
            ['name' => 'خانه', 'url' => url('/')],
            ['name' => \App\Support\Commerce::productsLabel(), 'url' => route('products.index')],
            $product->category ? ['name' => $product->category->name, 'url' => route('products.index', ['category' => $product->category->slug])] : null,
            ['name' => $product->title],
        ]));
        $pageCta = $showRfq
            ? '<a href="#quote" class="btn-primary arman-product-cta text-white px-7 py-3.5 font-bold" style="display:inline-block">' . e($quoteText) . '</a>'
            : ($canBuy && $inStock ? '<a href="#buy" class="btn-cart text-white px-6 py-3 font-bold" style="display:inline-block">' . e($buyText) . '</a>' : '');
        $pagePriceNote = $showsPrice ? \App\Support\Persian::price($price)
            : (!$showPriceNote ? ''
            : (!empty($product->price_label) ? $product->price_label
            : ($canQuote ? 'قیمت این محصول با استعلام اعلام می‌شود.' : '')));
        // fix84: {{image}} = exact default cover (size percent/fit/position/
        // free X-Y geometry), {{title_section}} = exact default title block
        // incl. title_custom_code. Whole-page code must not change them.
        $imageSize = $product->resolvedImageSize();
        $imageFit = $product->resolvedImageFit();
        $imagePercent = $product->resolvedImageSizePercent();
        $imagePosition = $product->resolvedImagePosition();
        if ($imagePosition === 'full-width') $imagePercent = 100;
        $imageX = $product->resolvedImageXPercent();
        $imageY = $product->resolvedImageYPercent();
        $freeImageSide = $product->freeImageSide();
        $freeRightPercent = $product->freeImageRightPercent();
        $freeYOffsetRem = $product->freeImageYOffsetRem();
        $keySpecs = collect(is_array($product->specs ?? null) ? $product->specs : [])->take(4);
        $productCrumbs = $pageCrumbs;
        $pageImage = '';
        if ($product->cover) {
            $coverHtml = view('front.products.cover', compact('product','imageSize','imageFit','imagePercent','imagePosition','imageX','imageY','freeImageSide','freeYOffsetRem'))->render();
            $pageImage = view('front.products.top-styles')->render()
                . ($imagePosition === 'free'
                    ? '<div class="arman-product-top arman-product-top--free" data-product-image-position="free" style="grid-template-columns:' . $imageX . '% ' . $imagePercent . '% ' . $freeRightPercent . '%">' . $coverHtml . '</div>'
                    : $coverHtml);
        }
        $pageTitleSection = view('front.products.top-styles')->render()
            . view('front.products.title-section', compact('product','productCrumbs','showRfq','quoteText','canBuy','canQuote','buyText','inStock','showsPrice','price','showPriceNote','typeLabel','keySpecs'))->render();
    @endphp
    {!! \App\Support\ProductPageCode::render($wholePageCode, [
        'breadcrumb' => view('front.partials.breadcrumb', ['crumbs' => $pageCrumbs, 'breadcrumbRecord' => $product])->render(),
        'image' => $pageImage,
        'title' => $product->title,
        'category' => $product->category?->name ?? '',
        'sku' => $product->sku ?? '',
        'excerpt' => $product->excerpt ?? '',
        'description' => \App\Support\HtmlSanitizer::clean($product->description),
        'specs' => \App\Support\DescriptionSectionSettings::specsHtml($product->specs),
        'cta' => $pageCta,
        'price_note' => $pagePriceNote,
        'rfq_form' => $showRfq ? view('front.products.rfq-form', ['product' => $product, 'settings' => $settings ?? [], 'quoteText' => $quoteText, 'variants' => $variants])->render() : '',
        'related' => ($showRelated && $related->isNotEmpty()) ? view('front.products.related', ['product' => $product, 'related' => $related, 'settings' => $settings ?? []])->render() : '',
        'comments' => \App\Support\Modules::enabled('comments')
            ? view('front.partials.comments', ['comments' => $product->comments, 'commentType' => 'product', 'commentSlug' => $product->slug, 'commentRecord' => $product, 'commentTitle' => $product->title])->render()
            : '',
        'comments_list' => \App\Support\Modules::enabled('comments')
            ? view('front.partials.comments-list', ['comments' => $product->comments])->render()
            : '',
        'title_section' => $pageTitleSection,
        'comment_form' => \App\Support\Modules::enabled('comments')
            ? view('front.partials.comment-form', ['commentType' => 'product', 'commentSlug' => $product->slug])->render()
            : '',
    ]) !!}
@else
@php
    // fix52: contained product image — fixed aspect box, per-site size/fit
    // from Customizer «قالب و رنگ‌ها» (defaults: medium + full image visible).
    // fix53: per-product override wins, else site customizer setting.
    $imageSize = $product->resolvedImageSize();
    $imageFit = $product->resolvedImageFit();
    // fix54: real percent width (inline style, no dynamic utility classes).
    $imagePercent = $product->resolvedImageSizePercent();
    // fix55: per-product image placement (right default / left / center-top).
    $imagePosition = $product->resolvedImagePosition();
    // fix56: full-width placement always spans the whole page container.
    if ($imagePosition === 'full-width') $imagePercent = 100;
    $imageAtTop = in_array($imagePosition, ['top-right', 'top-left', 'top-center', 'full-width', 'corner-top-right', 'corner-top-left', 'free'], true);
    // fix62: free placement — dragged anywhere on the full-width hero.
    $imageIsFree = $imagePosition === 'free';
    $freeLayout = $imageIsFree && $product->cover;
    $imageX = $product->resolvedImageXPercent();
    $imageY = $product->resolvedImageYPercent();
    // fix58: bottom corners anchor to the bottom of the top content area.
    $imageAtBottomCorner = in_array($imagePosition, ['corner-bottom-right', 'corner-bottom-left'], true);
    $imageIsCorner = str_starts_with($imagePosition, 'corner-');
    // fix61: full-bleed corner hero only when there is an image to place.
    $cornerLayout = $imageIsCorner && $product->cover;
    // fix59: reserved corner height follows the image's natural ratio
    // (media width/height) instead of assuming 4/3.
    $cornerRatio = $imageFit === 'cover' ? 0.75
        : (($product->cover && $product->cover->width && $product->cover->height)
            ? round($product->cover->height / $product->cover->width, 4) : 0.75);
    // fix64: exact free geometry — hero is FULL PAGE WIDTH (rendered
    // outside the centered container below) and a 3-column grid
    // [X% | size% | right%]. Image left edge = exactly X% of page
    // width, width = exactly size% (X=71,size=29 => flush right edge).
    // No container padding, no offset cap (fix63 had both, leaving the
    // page edge empty). Text takes the wider remaining column beside
    // the image; hero height auto = max(image, text).
    $freeImageSide = $product->freeImageSide();
    $freeRightPercent = $product->freeImageRightPercent();
    $freeTextColumn = $product->freeTextColumn();
    $freeYOffsetRem = $product->freeImageYOffsetRem();
    $keySpecs = collect(is_array($product->specs ?? null) ? $product->specs : [])->take(4);
@endphp
@include('front.products.top-styles')
<section class="section-space" style="padding-top:1.6rem">
    {{-- fix71: professional top section. Breadcrumb default flush with
         the content-container edge; free place renders full-bleed so
         X=100 is flush with the PAGE right edge (was trapped inside
         the centered container, leaving the corner empty). --}}
    @php
    $productCrumbs = array_values(array_filter([
        ['name' => 'خانه', 'url' => url('/')],
        ['name' => \App\Support\Commerce::productsLabel(), 'url' => route('products.index')],
        $product->category ? ['name' => $product->category->name, 'url' => route('products.index', ['category' => $product->category->slug])] : null,
        ['name' => $product->title],
    ]));
    $breadcrumbFree = \App\Support\BreadcrumbSettings::resolve($product)['free'];
    @endphp
    @if($breadcrumbFree)
        @include('front.partials.breadcrumb', ['crumbs' => $productCrumbs, 'breadcrumbRecord' => $product])
    @else
        <div class="container mx-auto px-4 max-w-6xl">
            @include('front.partials.breadcrumb', ['crumbs' => $productCrumbs, 'breadcrumbRecord' => $product])
        </div>
    @endif
    <div class="container mx-auto px-4 max-w-6xl" style="margin-top:1.1rem">
    {{-- fix61: corner hero breaks out of the centered container so the
         image anchors to the page edge; rest of the page stays contained. --}}
    @if($cornerLayout || $freeLayout)</div>@endif
    <div class="arman-product-top arman-product-top--{{ $imagePosition }} @if($cornerLayout)arman-product-top--corner @endif @if($freeLayout)arman-product-top--free-image-{{ $freeImageSide }} @endif" data-product-image-position="{{ $imagePosition }}" @if($cornerLayout)style="--arman-corner-percent:{{ $imagePercent }};--arman-corner-ratio:{{ $cornerRatio }}"@endif @if($freeLayout)style="grid-template-columns:{{ $imageX }}% {{ $imagePercent }}% {{ $freeRightPercent }}%"@endif>
        @if($imageAtTop)
            @include('front.products.cover')
        @endif
        @include('front.products.title-section')
        @if($imageAtBottomCorner)
            @include('front.products.cover')
        @endif
    </div>
    @if($cornerLayout || $freeLayout)<div class="container mx-auto px-4 max-w-6xl">@endif

    @if($imagePosition === 'middle')
        @include('front.products.cover')
    @endif

    @if($keepTop)
        {{-- fix85: top above is the exact default top (breadcrumb +
             image free placement + title section with their own saved
             code/settings). Below-default sections are NOT rendered;
             only the user rest code renders, outside the container.
             breadcrumb/image/title_section placeholders are emptied
             so they can never duplicate or reapply the top. --}}
        @if($imagePosition === 'bottom')
            @include('front.products.cover')
        @endif
</div></section>
        @php
            $restCta = $showRfq
                ? '<a href="#quote" class="btn-primary arman-product-cta text-white px-7 py-3.5 font-bold" style="display:inline-block">' . e($quoteText) . '</a>'
                : ($canBuy && $inStock ? '<a href="#buy" class="btn-cart text-white px-6 py-3 font-bold" style="display:inline-block">' . e($buyText) . '</a>' : '');
            $restPriceNote = $showsPrice ? \App\Support\Persian::price($price)
                : (!$showPriceNote ? ''
                : (!empty($product->price_label) ? $product->price_label
                : ($canQuote ? 'قیمت این محصول با استعلام اعلام می‌شود.' : '')));
        @endphp
        {!! \App\Support\ProductPageCode::render($restPageCode, [
            'breadcrumb' => '',
            'image' => '',
            'title_section' => '',
            'title' => $product->title,
            'category' => $product->category?->name ?? '',
            'sku' => $product->sku ?? '',
            'excerpt' => $product->excerpt ?? '',
            'description' => \App\Support\HtmlSanitizer::clean($product->description),
            'specs' => \App\Support\DescriptionSectionSettings::specsHtml($product->specs),
            'cta' => $restCta,
            'price_note' => $restPriceNote,
            'rfq_form' => $showRfq ? view('front.products.rfq-form', ['product' => $product, 'settings' => $settings ?? [], 'quoteText' => $quoteText, 'variants' => $variants])->render() : '',
            'related' => ($showRelated && $related->isNotEmpty()) ? view('front.products.related', ['product' => $product, 'related' => $related, 'settings' => $settings ?? []])->render() : '',
            'comments' => \App\Support\Modules::enabled('comments')
                ? view('front.partials.comments', ['comments' => $product->comments, 'commentType' => 'product', 'commentSlug' => $product->slug, 'commentRecord' => $product, 'commentTitle' => $product->title])->render()
                : '',
            'comments_list' => \App\Support\Modules::enabled('comments')
                ? view('front.partials.comments-list', ['comments' => $product->comments])->render()
                : '',
            'comment_form' => \App\Support\Modules::enabled('comments')
                ? view('front.partials.comment-form', ['commentType' => 'product', 'commentSlug' => $product->slug])->render()
                : '',
        ], true) !!}
    @else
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
    @elseif(!empty($product->price_label) && $showPriceNote)
        <p class="my-6 text-primary text-xl font-bold">{{ $product->price_label }}</p>
    @elseif($canQuote && $showPriceNote)
        <p class="my-6 opacity-70">قیمت این محصول با استعلام اعلام می‌شود.</p>
    @endif

    @if($canBuy)
        @if($inStock)
            <form id="buy" action="{{ route('cart.add', $product->slug) }}" method="post" class="mb-8" data-buy-form>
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
                    @if($showRfq)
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
            @if($showRfq)<p class="mb-8"><a href="#quote" class="btn-outline px-6 py-3 font-bold inline-block">{{ $quoteText }}</a></p>@endif
        @endif
    @endif

    @if($canBook && in_array($productType, ['service', 'course'], true) && \Illuminate\Support\Facades\Route::has('booking.create'))
        <p class="mb-8">
            <a href="{{ route('booking.create', ['product' => $product->slug]) }}" class="btn-outline px-6 py-3 font-bold inline-block">{{ $bookingText }}</a>
        </p>
    @endif

    {{-- fix77: per-product/site custom description section code. --}}
    @php $descriptionSectionCode = \App\Support\DescriptionSectionSettings::codeFor($product); @endphp
    @if($descriptionSectionCode)
        {!! \App\Support\DescriptionSectionSettings::render($descriptionSectionCode, [
            'title' => $product->title,
            'description' => \App\Support\HtmlSanitizer::clean($product->description),
            'specs' => \App\Support\DescriptionSectionSettings::specsHtml($product->specs),
        ]) !!}
    @else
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
    @endif

    @if($product->catalog)
        <a href="{{ $product->catalog->url }}" download class="btn-outline px-6 py-3 inline-block mt-8 font-bold">دانلود کاتالوگ محصول</a>
    @endif

    @if($imagePosition === 'bottom')
        @include('front.products.cover')
    @endif

    @if($showRfq)
        @php ob_start(); @endphp
        @include('front.products.rfq-form')
        @php
            $rfqHtml = ob_get_clean();
            $rfqSectionCode = \App\Support\ProductSectionsSettings::codeFor($product, 'rfq');
        @endphp
        @if($rfqSectionCode)
            {!! \App\Support\ProductSectionsSettings::render($rfqSectionCode, 'rfq_form', ['title' => $product->title, 'rfq_form' => $rfqHtml]) !!}
        @else
            {!! $rfqHtml !!}
        @endif
    @endif

    @if($showRelated && $related->isNotEmpty())
        @php ob_start(); @endphp
        @include('front.products.related')
        @php
            $relatedHtml = ob_get_clean();
            $relatedSectionCode = \App\Support\ProductSectionsSettings::codeFor($product, 'related');
        @endphp
        @if($relatedSectionCode)
            {!! \App\Support\ProductSectionsSettings::render($relatedSectionCode, 'related', ['title' => $product->title, 'related' => $relatedHtml]) !!}
        @else
            {!! $relatedHtml !!}
        @endif
    @endif

    @if(\App\Support\Modules::enabled('comments'))
        @include('front.partials.comments', ['comments' => $product->comments, 'commentType' => 'product', 'commentSlug' => $product->slug, 'commentRecord' => $product, 'commentTitle' => $product->title])
    @endif
</div></section>
    @endif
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
@if(filled(trim((string) ($product->custom_code ?? ''))) && ($product->custom_code_mode ?? 'inject') === 'inject'){!! \App\Support\CustomCode::render($product->custom_code) !!}@endif
@endsection
