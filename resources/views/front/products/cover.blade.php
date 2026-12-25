{{-- fix56: product cover. Width percent is of the PAGE content container
     (100% = full page width, 50% = half page width), inline style so it
     always applies.
     fix59: in corner + contain mode the frame takes the image's natural
     aspect ratio (from media dimensions) so the img fills the frame width
     edge to edge with no empty side gaps and sits flush in the corner. --}}
@if($product->cover)
    @php
        $cornerNaturalAspect = (str_starts_with($imagePosition, 'corner-') || $imagePosition === 'free')
            && $imageFit !== 'cover'
            && $product->cover->width && $product->cover->height;
        // fix64: free placement — the figure fills its grid column
        // (column 2 = exactly size% of the full page width, starting at
        // exactly X%), so width:100% here, zero side margins: nothing
        // can shift it off the page edge. Y = capped top offset only.
        $coverStyle = 'width:'.$imagePercent.'%';
        if ($imagePosition === 'free') {
            $coverStyle = 'width:100%;margin:0;margin-top:'.($freeYOffsetRem ?? 0).'rem';
        }
        if ($cornerNaturalAspect) $coverStyle .= ';aspect-ratio:'.(int) $product->cover->width.'/'.(int) $product->cover->height;
    @endphp
    <figure class="arman-product-media arman-product-media--{{ $imagePosition }}@if($imagePosition === 'free') arman-product-media--free-{{ $freeImageSide ?? 'right' }}@endif"
        data-product-image-size="{{ $imageSize }}"
        data-product-image-percent="{{ $imagePercent }}"
        data-product-image-fit="{{ $imageFit }}"
        data-product-image-position="{{ $imagePosition }}"
        @if($imagePosition === 'free')data-product-image-x="{{ $imageX ?? 0 }}" data-product-image-y="{{ $imageY ?? 0 }}"@endif
        style="{{ $coverStyle }}">
        <img src="{{ $product->cover->url }}" alt="{{ $product->cover->alt ?: $product->title }}" loading="eager"
            @if($product->cover->width && $product->cover->height)width="{{ (int) $product->cover->width }}" height="{{ (int) $product->cover->height }}"@endif>
    </figure>
@endif
