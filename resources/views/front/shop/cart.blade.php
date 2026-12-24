@extends(\App\Support\Theme::layout())
@php
    $cartTitle = filled($settings['cart_title'] ?? null) ? $settings['cart_title'] : 'سبد خرید';
    $cartEmptyText = filled($settings['cart_empty_text'] ?? null) ? $settings['cart_empty_text'] : 'سبد خرید شما خالی است.';
    $tax = $tax ?? null;
    if ($tax === null && method_exists(\App\Support\Cart::class, 'tax')) {
        try { $tax = \App\Support\Cart::tax(); } catch (\Throwable) { $tax = 0; }
    }
    $taxIncluded = method_exists(\App\Support\Commerce::class, 'taxIncluded')
        ? \App\Support\Commerce::taxIncluded()
        : filter_var($settings['commerce_tax_included'] ?? '0', FILTER_VALIDATE_BOOLEAN);
    $taxLabel = filled($settings['commerce_tax_label'] ?? null) ? $settings['commerce_tax_label'] : 'مالیات بر ارزش افزوده';
    $minOrder = method_exists(\App\Support\Commerce::class, 'minOrderTotal')
        ? \App\Support\Commerce::minOrderTotal()
        : (int) ($settings['commerce_min_order_total'] ?? 0);
    $belowMinimum = $minOrder > 0 && $total < $minOrder;
    if (!isset($needsShipping)) {
        $needsShipping = true;
        if (method_exists(\App\Support\Cart::class, 'needsShipping')) {
            try { $needsShipping = \App\Support\Cart::needsShipping(); } catch (\Throwable) {}
        }
    }
@endphp
@section('title', $cartTitle.' | '.($settings['site_name'] ?? ''))
@section('content')
<section class="py-16"><div class="container mx-auto px-4 max-w-4xl">
    <h1 class="text-3xl font-bold mb-8">{{ $cartTitle }}</h1>
    @if($lines->isEmpty())
        <p class="text-gray-500">{{ $cartEmptyText }}</p>
        <a href="{{ route('products.index') }}" class="btn-cart text-white px-6 py-3 rounded-lg inline-block mt-6">
            مشاهده {{ \App\Support\Commerce::productsLabel() }}
        </a>
    @else
        <form action="{{ route('cart.update') }}" method="post" class="bg-white rounded-xl shadow-sm p-6 space-y-4">
            @csrf
            @foreach($lines as $line)
                @php
                    $lineProduct = $line['product'];
                    $lineVariant = $line['variant'] ?? null;
                    $lineKey = $line['key'] ?? $lineProduct->id;
                    $variantLabel = $lineVariant
                        ? (method_exists($lineVariant, 'label') ? $lineVariant->label() : ($lineVariant->name ?? $lineVariant->title ?? ''))
                        : '';
                @endphp
                <div class="flex flex-wrap items-center gap-4 border-b pb-4">
                    @if($lineProduct->cover)
                        <img src="{{ $lineProduct->cover->url }}" alt="{{ $lineProduct->cover->alt ?: $lineProduct->title }}"
                             class="w-20 h-20 object-cover rounded-lg" loading="lazy">
                    @endif
                    <div class="flex-1 min-w-40">
                        <a href="{{ route('products.show', $lineProduct->slug) }}" class="font-bold hover-primary">{{ $lineProduct->title }}</a>
                        @if($variantLabel)<p class="text-sm opacity-70">{{ $variantLabel }}</p>@endif
                        <p class="text-sm text-gray-500">
                            قیمت واحد: {{ \App\Support\Persian::price($line['unit_price'] ?? $lineProduct->effectivePrice()) }}
                            @if(!empty($line['dynamic_rule_name']) && ($line['dynamic_adjustment'] ?? 0) < 0)
                                <span class="line-through opacity-60">{{ \App\Support\Persian::price($line['base_price']) }}</span>
                                <span class="text-green-700">قیمت پویا: {{ $line['dynamic_rule_name'] }}</span>
                            @endif
                        </p>
                        <button type="submit" formaction="{{ route('cart.remove', $lineKey) }}" formmethod="post"
                                class="text-red-600 text-xs hover:underline mt-1"
                                aria-label="حذف {{ $lineProduct->title }} از سبد">حذف از سبد</button>
                    </div>
                    <label class="text-sm" for="qty-{{ $loop->index }}">تعداد
                        <input id="qty-{{ $loop->index }}" type="number" name="quantities[{{ $lineKey }}]"
                               value="{{ $line['quantity'] }}" min="0" max="99"
                               aria-label="تعداد {{ $lineProduct->title }}"
                               class="border rounded-lg px-3 py-2 w-20 text-gray-800">
                    </label>
                    <strong>{{ \App\Support\Persian::price($line['total']) }}</strong>
                </div>
            @endforeach
            <div class="flex flex-wrap items-end gap-4">
                @if($needsShipping && !empty($shippingMethods) && count($shippingMethods))
                    <label class="block text-sm" for="shipping-method">روش ارسال
                        <select id="shipping-method" name="shipping_method_id" class="mt-1 border rounded-lg px-3 py-2 text-gray-800">
                            @foreach($shippingMethods as $method)
                                <option value="{{ $method->id }}" @selected(($shippingMethod?->id ?? null) === $method->id)>
                                    {{ $method->title }} — {{ $method->cost ? \App\Support\Persian::price($method->cost) : 'رایگان' }}
                                    @if(!empty($method->delivery_days)) ({{ \App\Support\Persian::digits($method->delivery_days) }} روز کاری) @endif
                                    @if(!empty($method->is_pickup)) (تحویل حضوری) @endif
                                </option>
                            @endforeach
                        </select>
                    </label>
                @elseif(!$needsShipping)
                    <p class="text-sm opacity-70">این سبد نیاز به ارسال فیزیکی ندارد.</p>
                @endif
                <button class="bg-gray-800 text-white px-5 py-2 rounded-lg">به‌روزرسانی سبد</button>
            </div>
            @if($needsShipping && ($shippingMethod ?? null) && !empty($shippingMethod->free_over) && ($subtotal - $discount) < $shippingMethod->free_over)
                <p class="text-sm text-green-700">
                    با {{ \App\Support\Persian::price($shippingMethod->free_over - ($subtotal - $discount)) }} خرید بیشتر، ارسال رایگان می‌شود.
                </p>
            @endif
        </form>

        <form action="{{ route('cart.coupon') }}" method="post" class="flex gap-2 mt-6">
            @csrf
            <label class="sr-only" for="coupon-code">کد تخفیف</label>
            <input id="coupon-code" name="code" value="{{ $coupon?->code }}" placeholder="کد تخفیف"
                   class="border rounded-lg px-3 py-2 flex-1 text-gray-800" autocomplete="off">
            <button class="bg-gray-800 text-white px-5 py-2 rounded-lg">اعمال تخفیف</button>
        </form>
        @if($coupon)
            <p class="text-sm text-green-700 mt-2">کد تخفیف «{{ $coupon->code }}» اعمال شده است.</p>
        @endif

        <div class="bg-white rounded-xl shadow-sm p-6 mt-6 space-y-2 text-sm" aria-label="خلاصه سبد">
            <p class="flex justify-between"><span>جمع جزء</span><span>{{ \App\Support\Persian::price($subtotal) }}</span></p>
            @if($discount)
                <p class="flex justify-between text-green-700"><span>تخفیف</span><span>-{{ \App\Support\Persian::price($discount) }}</span></p>
            @endif
            @if($tax)
                <p class="flex justify-between">
                    <span>{{ $taxLabel }}{{ $taxIncluded ? ' (داخل قیمت‌ها)' : '' }}</span>
                    <span>{{ $taxIncluded ? '' : '+' }}{{ \App\Support\Persian::price($tax) }}</span>
                </p>
            @endif
            @if($needsShipping)
                <p class="flex justify-between"><span>هزینه ارسال</span>
                    <span>{{ $shipping ? \App\Support\Persian::price($shipping) : 'رایگان' }}</span></p>
            @endif
            <p class="flex justify-between font-bold text-base border-t pt-3">
                <span>مبلغ قابل پرداخت</span><span>{{ \App\Support\Persian::price($total) }}</span>
            </p>
        </div>

        @if($belowMinimum)
            <p class="bg-amber-50 border border-amber-200 text-amber-800 rounded-lg px-4 py-3 text-sm mt-6" role="alert">
                حداقل مبلغ سفارش {{ \App\Support\Persian::price($minOrder) }} است؛
                {{ \App\Support\Persian::price($minOrder - $total) }} دیگر به سبد اضافه کنید.
            </p>
        @endif

        <div class="flex flex-wrap gap-3 mt-6">
            @if($belowMinimum)
                <span class="btn-cart text-white px-6 py-3 rounded-lg inline-block opacity-50" aria-disabled="true">
                    {{ filled($settings['checkout_title'] ?? null) ? $settings['checkout_title'] : 'ادامه و تسویه' }}
                </span>
            @else
                <a href="{{ route('checkout.create') }}" class="btn-cart text-white px-6 py-3 rounded-lg inline-block">
                    {{ filled($settings['checkout_title'] ?? null) ? $settings['checkout_title'] : 'ادامه و تسویه' }}
                </a>
            @endif
            <a href="{{ route('products.index') }}" class="btn-outline px-6 py-3 rounded-lg inline-block">ادامه خرید</a>
        </div>
    @endif
</div></section>
{!! \App\Support\CustomCode::render(\App\Models\Setting::get('cart_custom_code', '')) !!}
@endsection
