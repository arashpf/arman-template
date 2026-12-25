        {{-- fix75: per-product/site custom code for title/excerpt/CTA. --}}
        @php
            $titleSectionCode = \App\Support\TitleSectionSettings::codeFor($product);
            $titleCtaHtml = $showRfq
                ? '<a href="#quote" class="btn-primary arman-product-cta text-white px-7 py-3.5 font-bold" style="display:inline-block">' . e($quoteText) . '</a>'
                : ($canBuy && $inStock ? '<a href="#buy" class="btn-cart text-white px-6 py-3 font-bold" style="display:inline-block">' . e(($buyText ?? 'افزودن به سبد خرید')) . '</a>' : '');
            $titlePriceNote = $showsPrice ? \App\Support\Persian::price($price)
                : (!$showPriceNote ? ''
                : (!empty($product->price_label) ? $product->price_label
                : ($canQuote ? 'قیمت این محصول با استعلام اعلام می‌شود.' : '')));
        @endphp
        <div class="arman-product-info" @if($freeLayout ?? false)style="grid-column:{{ $freeTextColumn ?? 1 }}"@endif>
            @if($titleSectionCode)
                {!! \App\Support\TitleSectionSettings::render($titleSectionCode, [
                    'title' => $product->title,
                    'category' => $product->category?->name ?? '',
                    'sku' => $product->sku ?? '',
                    'excerpt' => $product->excerpt ?? '',
                    'cta' => $titleCtaHtml,
                    'price_note' => $titlePriceNote,
                ]) !!}
                @include('front.partials.breadcrumb', ['crumbs' => $productCrumbs, 'breadcrumbSlot' => 'under-title', 'breadcrumbRecord' => $product])
            @else
            <p class="arman-product-meta flex flex-wrap gap-2 items-center">
                @if($product->category)
                    <a href="{{ route('products.index', ['category' => $product->category->slug]) }}" class="text-primary text-sm font-bold">{{ $product->category->name }}</a>
                @endif
                @if($typeLabel)<span class="text-xs bg-gray-100 text-gray-700 rounded-full px-2 py-0.5">{{ $typeLabel }}</span>@endif
                @if(!empty($product->duration_days))
                    <span class="text-xs bg-gray-100 text-gray-700 rounded-full px-2 py-0.5">
                        مدت دسترسی: {{ \App\Support\Persian::digits($product->duration_days) }} روز
                    </span>
                @endif
                @if($product->sku)<span class="text-xs opacity-80">کد کالا: {{ $product->sku }}</span>@endif
            </p>
            <h1>{{ $product->title }}</h1>
            {{-- fix67: under-title breadcrumb slot. --}}
            @include('front.partials.breadcrumb', ['crumbs' => $productCrumbs, 'breadcrumbSlot' => 'under-title', 'breadcrumbRecord' => $product])
            @if(filled($product->excerpt))
                <p class="arman-product-excerpt">{{ $product->excerpt }}</p>
            @endif
            @if($keySpecs->isNotEmpty())
                <dl class="arman-product-keys">
                    @foreach($keySpecs as $spec)
                        <div><dt>{{ $spec['label'] ?? '' }}</dt><dd>{{ $spec['value'] ?? '' }}</dd></div>
                    @endforeach
                </dl>
            @endif
            @if($showRfq)
                <p style="margin:0"><a href="#quote" class="btn-primary arman-product-cta text-white px-7 py-3.5 font-bold">{{ $quoteText }}</a></p>
            @endif
            @endif
        </div>
