@extends(\App\Support\Theme::layout())
@php
    $checkoutTitle = filled($settings['checkout_title'] ?? null) ? $settings['checkout_title'] : 'تسویه حساب';
    $submitText = filled($settings['commerce_checkout_button_text'] ?? null)
        ? $settings['commerce_checkout_button_text'] : 'ثبت سفارش و پرداخت';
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
    $guestCheckout = method_exists(\App\Support\Commerce::class, 'guestCheckout')
        ? \App\Support\Commerce::guestCheckout()
        : filter_var($settings['commerce_guest_checkout'] ?? '1', FILTER_VALIDATE_BOOLEAN);
    $mustLogin = !auth()->check() && !$guestCheckout;

    // Dynamic checkout fields: normalized definitions from the backend,
    // merged with presentation extras (width/placeholder/help) from raw config.
    $checkoutFields = $checkoutFields ?? [];
    if (!$checkoutFields && method_exists(\App\Support\Commerce::class, 'checkoutFields')) {
        try { $checkoutFields = \App\Support\Commerce::checkoutFields(); } catch (\Throwable) {}
    }
    if (!$checkoutFields) {
        $rawFields = json_decode((string) ($settings['commerce_checkout_fields'] ?? ''), true);
        $checkoutFields = is_array($rawFields) && $rawFields ? $rawFields : [
            ['key' => 'customer_name', 'label' => 'نام و نام خانوادگی', 'type' => 'text', 'required' => true, 'width' => 'half'],
            ['key' => 'customer_phone', 'label' => 'شماره تماس', 'type' => 'tel', 'required' => true, 'width' => 'half'],
            ['key' => 'customer_email', 'label' => 'ایمیل', 'type' => 'email', 'required' => false, 'width' => 'half'],
            ['key' => 'address', 'label' => 'نشانی کامل', 'type' => 'textarea', 'required' => true, 'width' => 'full'],
            ['key' => 'note', 'label' => 'یادداشت سفارش', 'type' => 'textarea', 'required' => false, 'width' => 'full'],
        ];
    }
    $rawExtras = [];
    foreach ((array) json_decode((string) ($settings['commerce_checkout_fields'] ?? ''), true) as $rawField) {
        if (is_array($rawField) && !empty($rawField['key'])) $rawExtras[$rawField['key']] = $rawField;
    }
    $coreKeys = ['customer_name', 'customer_phone', 'customer_email', 'company', 'economic_code',
        'city', 'postal_code', 'address', 'note'];
    $prefill = [
        'customer_name' => auth()->user()?->name,
        'customer_phone' => auth()->user()?->phone,
        'customer_email' => auth()->user()?->email,
    ];
    $autocomplete = ['customer_name' => 'name', 'customer_phone' => 'tel', 'customer_email' => 'email',
        'company' => 'organization', 'city' => 'address-level2', 'postal_code' => 'postal-code',
        'address' => 'street-address'];

    // Payment methods with payable-now amounts and instructions.
    $paymentOptions = $paymentOptions ?? null;
    if (!$paymentOptions && class_exists(\App\Services\PaymentMethodService::class)
        && method_exists(\App\Services\PaymentMethodService::class, 'options')) {
        try { $paymentOptions = \App\Services\PaymentMethodService::options((int) $total); } catch (\Throwable) {}
    }
    if (!$paymentOptions) {
        $labels = ['zibal' => 'پرداخت آنلاین (زیبال)', 'offline' => 'کارت‌به‌کارت / واریز آفلاین',
            'cod' => 'پرداخت در محل', 'deposit' => 'پرداخت بیعانه', 'installments' => 'پرداخت اقساطی'];
        $methods = method_exists(\App\Support\Commerce::class, 'paymentMethods')
            ? \App\Support\Commerce::paymentMethods() : ['zibal'];
        $defaultMethod = method_exists(\App\Support\Commerce::class, 'defaultPaymentMethod')
            ? \App\Support\Commerce::defaultPaymentMethod() : ($methods[0] ?? 'zibal');
        $depositPercent = (int) ($settings['commerce_deposit_percent'] ?? 30);
        $installmentCount = max(1, (int) ($settings['commerce_installment_count'] ?? 4));
        $paymentOptions = collect($methods)->map(fn ($method) => [
            'key' => $method,
            'label' => $labels[$method] ?? $method,
            'payable_now' => match ($method) {
                'cod' => 0,
                'deposit' => (int) ceil($total * $depositPercent / 100),
                'installments' => (int) ceil($total / $installmentCount),
                default => (int) $total,
            },
            'instructions' => match ($method) {
                'cod' => $settings['commerce_cod_instructions'] ?? null,
                'offline', 'deposit', 'installments' => $settings['commerce_offline_payment_instructions']
                    ?? $settings['commerce_offline_instructions'] ?? null,
                default => null,
            },
            'accepts_receipt' => in_array($method, ['offline', 'deposit', 'installments'], true),
            'is_default' => $method === $defaultMethod,
        ])->all();
    }
    $selectedMethod = old('payment_method');
    if (!isset($needsShipping)) {
        $needsShipping = true;
        if (method_exists(\App\Support\Cart::class, 'needsShipping')) {
            try { $needsShipping = \App\Support\Cart::needsShipping(); } catch (\Throwable) {}
        }
    }
    $checkoutShippingMethods = $shippingMethods ?? null;
    if ($checkoutShippingMethods === null && $needsShipping && method_exists(\App\Support\Cart::class, 'shippingMethods')) {
        try { $checkoutShippingMethods = \App\Support\Cart::shippingMethods(); } catch (\Throwable) {}
    }
    $selectedShipping = $shippingMethod ?? null;
    if ($selectedShipping === null && $needsShipping && method_exists(\App\Support\Cart::class, 'shippingMethod')) {
        try { $selectedShipping = \App\Support\Cart::shippingMethod(); } catch (\Throwable) {}
    }
@endphp
@section('title', $checkoutTitle.' | '.($settings['site_name'] ?? ''))
@section('content')
<section class="py-16"><div class="container mx-auto px-4 max-w-3xl">
    <h1 class="text-3xl font-bold mb-8">{{ $checkoutTitle }}</h1>

    <div class="bg-white rounded-xl shadow-sm p-6 mb-6 space-y-2 text-sm" aria-label="خلاصه سفارش">
        @if(!empty($priceChanges))
            <div class="rounded-lg bg-amber-50 border border-amber-300 p-3 text-sm text-amber-900" role="alert">
                قیمت بعضی اقلام از زمان افزودن به سبد تغییر کرده است:
                @foreach($priceChanges as $change)
                    <span class="block">«{{ $change['title'] }}»: {{ \App\Support\Persian::price($change['was']) }} ← {{ \App\Support\Persian::price($change['now']) }}</span>
                @endforeach
                <label class="flex items-center gap-2 mt-2">
                    <input type="checkbox" name="confirm_price_change" value="1" form="checkout-form">
                    قیمت‌های جدید را تأیید می‌کنم
                </label>
            </div>
        @endif
        @foreach($lines as $line)
            @php
                $lineVariant = $line['variant'] ?? null;
                $variantLabel = $lineVariant
                    ? (method_exists($lineVariant, 'label') ? $lineVariant->label() : ($lineVariant->name ?? $lineVariant->title ?? ''))
                    : '';
            @endphp
            <p class="flex justify-between gap-3">
                <span>{{ $line['product']->title }}@if($variantLabel) — {{ $variantLabel }}@endif
                    × {{ \App\Support\Persian::digits($line['quantity']) }}
                    @if(!empty($line['dynamic_rule_name']) && ($line['dynamic_adjustment'] ?? 0) < 0)
                        <small class="block text-green-700">قیمت پویا ({{ $line['dynamic_rule_name'] }}): واحد {{ \App\Support\Persian::price($line['unit_price']) }} به‌جای {{ \App\Support\Persian::price($line['base_price']) }}</small>
                    @endif
                </span>
                <span>{{ \App\Support\Persian::price($line['total']) }}</span>
            </p>
        @endforeach
        <p class="flex justify-between border-t pt-2"><span>جمع جزء</span><span>{{ \App\Support\Persian::price($subtotal ?? $lines->sum('total')) }}</span></p>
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
            <p class="flex justify-between"><span>ارسال</span>
                <span>{{ $shipping ? \App\Support\Persian::price($shipping) : 'رایگان' }}</span></p>
        @endif
        <p class="flex justify-between font-bold border-t pt-3">
            <span>مبلغ نهایی</span><span>{{ \App\Support\Persian::price($total) }}</span>
        </p>
    </div>

    @if($belowMinimum)
        <p class="bg-amber-50 border border-amber-200 text-amber-800 rounded-lg px-4 py-3 text-sm mb-6" role="alert">
            حداقل مبلغ سفارش {{ \App\Support\Persian::price($minOrder) }} است.
            <a href="{{ route('cart.index') }}" class="underline font-bold">بازگشت به سبد</a>
        </p>
    @endif

    @if($mustLogin)
        <div class="bg-white rounded-xl shadow-sm p-6 text-center">
            <p class="mb-4">برای ثبت سفارش ابتدا وارد حساب کاربری شوید یا ثبت‌نام کنید.</p>
            <a href="{{ route('account.login') }}" class="btn-cart text-white px-6 py-3 rounded-lg inline-block">ورود</a>
            <a href="{{ route('account.register') }}" class="btn-outline px-6 py-3 rounded-lg inline-block">ثبت‌نام</a>
        </div>
    @else
    <form action="{{ route('checkout.store') }}" method="post" enctype="multipart/form-data"
          class="bg-white rounded-xl shadow-sm p-6 space-y-6" id="checkout-form" data-checkout-form>
        @csrf
        <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey ?? '' }}">
        <input type="text" name="website" class="hidden" tabindex="-1" autocomplete="off" aria-hidden="true">

        <fieldset>
            <legend class="font-bold mb-4">مشخصات گیرنده</legend>
            <div class="grid md:grid-cols-2 gap-4">
                @foreach($checkoutFields as $field)
                    @php
                        $key = $field['key'];
                        $extra = $rawExtras[$key] ?? [];
                        $label = $field['label'] ?? $key;
                        $type = $field['type'] ?? 'text';
                        $required = (bool) ($field['required'] ?? false);
                        $width = ($extra['width'] ?? $field['width'] ?? 'half') === 'full' || $type === 'textarea'
                            ? 'md:col-span-2' : '';
                        $inputName = in_array($key, $coreKeys, true) ? $key : 'checkout_fields['.$key.']';
                        $value = old($key, old('checkout_fields.'.$key, $prefill[$key] ?? ($extra['default'] ?? '')));
                        $fieldId = 'checkout-'.$key;
                        $options = $field['options'] ?? $extra['options'] ?? [];
                    @endphp
                    <div class="{{ $width }}">
                        @if($type === 'checkbox')
                            <label class="flex items-center gap-2 text-sm" for="{{ $fieldId }}">
                                <input id="{{ $fieldId }}" type="checkbox" name="{{ $inputName }}" value="1"
                                       @checked($value) @required($required)>
                                {{ $label }}@if($required) *@endif
                            </label>
                        @else
                            <label class="block text-sm" for="{{ $fieldId }}">{{ $label }}@if($required) *@endif</label>
                            @if($type === 'textarea')
                                <textarea id="{{ $fieldId }}" name="{{ $inputName }}" rows="3" @required($required)
                                          placeholder="{{ $extra['placeholder'] ?? '' }}"
                                          @if(isset($autocomplete[$key])) autocomplete="{{ $autocomplete[$key] }}" @endif
                                          class="mt-1 w-full border rounded-lg px-3 py-2 text-gray-800">{{ $value }}</textarea>
                            @elseif($type === 'select')
                                <select id="{{ $fieldId }}" name="{{ $inputName }}" @required($required)
                                        class="mt-1 w-full border rounded-lg px-3 py-2 text-gray-800">
                                    <option value="">انتخاب کنید</option>
                                    @foreach($options as $option)
                                        @php
                                            $optionValue = is_array($option) ? ($option['value'] ?? $option['label'] ?? '') : $option;
                                            $optionLabel = is_array($option) ? ($option['label'] ?? $option['value'] ?? '') : $option;
                                        @endphp
                                        <option value="{{ $optionValue }}" @selected((string) $value === (string) $optionValue)>{{ $optionLabel }}</option>
                                    @endforeach
                                </select>
                            @else
                                <input id="{{ $fieldId }}" type="{{ in_array($type, ['email', 'tel', 'number', 'date'], true) ? $type : 'text' }}"
                                       name="{{ $inputName }}" value="{{ $value }}" @required($required)
                                       placeholder="{{ $extra['placeholder'] ?? '' }}"
                                       @if(isset($autocomplete[$key])) autocomplete="{{ $autocomplete[$key] }}" @endif
                                       @if($type === 'tel') inputmode="tel" @endif
                                       class="mt-1 w-full border rounded-lg px-3 py-2 text-gray-800">
                            @endif
                        @endif
                        @if(!empty($extra['help']))
                            <p class="text-xs opacity-60 mt-1" id="{{ $fieldId }}-help">{{ $extra['help'] }}</p>
                        @endif
                        @error($key)<p class="text-red-600 text-xs mt-1" role="alert">{{ $message }}</p>@enderror
                        @error('checkout_fields.'.$key)<p class="text-red-600 text-xs mt-1" role="alert">{{ $message }}</p>@enderror
                    </div>
                @endforeach
            </div>
        </fieldset>

        @if($needsShipping && $checkoutShippingMethods && count($checkoutShippingMethods))
            <fieldset>
                <legend class="font-bold mb-3">روش ارسال</legend>
                <label class="sr-only" for="checkout-shipping">روش ارسال</label>
                <select id="checkout-shipping" name="shipping_method_id" class="border rounded-lg px-3 py-2 text-gray-800">
                    @foreach($checkoutShippingMethods as $method)
                        <option value="{{ $method->id }}" @selected(($selectedShipping?->id ?? null) === $method->id)>
                            {{ $method->title }} — {{ $method->cost ? \App\Support\Persian::price($method->cost) : 'رایگان' }}
                            @if(!empty($method->delivery_days)) ({{ \App\Support\Persian::digits($method->delivery_days) }} روز کاری) @endif
                            @if(!empty($method->is_pickup)) (تحویل حضوری) @endif
                        </option>
                    @endforeach
                </select>
                <p class="text-xs opacity-60 mt-1">هزینه ارسال بر اساس روش انتخابی و شهر شما در مبلغ نهایی محاسبه می‌شود.</p>
            </fieldset>
        @endif

        <fieldset>
            <legend class="font-bold mb-3">کیف پول، کارت هدیه و امتیاز</legend>
            <div class="grid md:grid-cols-3 gap-4 text-sm">
                @auth
                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="use_wallet" value="1" @checked(old('use_wallet'))>
                        استفاده از کیف پول (موجودی: {{ \App\Support\Persian::price($walletBalance ?? 0) }})
                    </label>
                    <label>امتیاز وفاداری (موجودی: {{ \App\Support\Persian::digits($loyaltyBalance ?? 0) }}، هر امتیاز {{ \App\Support\Persian::price($loyaltyPointValue ?? 0) }})
                        <input type="number" name="loyalty_points" min="0" max="{{ $loyaltyBalance ?? 0 }}" value="{{ old('loyalty_points', 0) }}" class="mt-1 w-full border rounded-lg px-3 py-2 text-gray-800">
                    </label>
                @endauth
                <label>کد کارت هدیه
                    <input type="text" name="gift_card_code" value="{{ old('gift_card_code') }}" autocomplete="off" class="mt-1 w-full border rounded-lg px-3 py-2 text-gray-800">
                </label>
            </div>
            <p class="text-xs opacity-60 mt-2">مبلغ این بخش‌ها از مبلغ قابل پرداخت با درگاه کم می‌شود و در صورت لغو سفارش به همان‌جا برمی‌گردد.</p>
        </fieldset>

        <fieldset>
            <legend class="font-bold mb-3">روش پرداخت</legend>
            <div class="space-y-3">
                @foreach($paymentOptions as $option)
                    @php
                        $isSelected = $selectedMethod
                            ? $selectedMethod === $option['key']
                            : !empty($option['is_default']);
                    @endphp
                    <div class="border rounded-xl p-4">
                        <label class="flex flex-wrap items-center gap-3 cursor-pointer" for="payment-{{ $option['key'] }}">
                            <input id="payment-{{ $option['key'] }}" type="radio" name="payment_method"
                                   value="{{ $option['key'] }}" required @checked($isSelected)
                                   data-payment-method="{{ $option['key'] }}"
                                   data-payable-label="{{ $option['payable_now'] > 0
                                       ? 'مبلغ قابل پرداخت اکنون: '.\App\Support\Persian::price($option['payable_now'])
                                       : 'اکنون مبلغی پرداخت نمی‌کنید.' }}">
                            <span class="font-bold text-sm">{{ $option['label'] }}</span>
                            <span class="text-sm opacity-70">
                                @if($option['key'] === 'deposit')
                                    بیعانه اکنون: {{ \App\Support\Persian::price($option['payable_now']) }}
                                    از {{ \App\Support\Persian::price($total) }} — مانده بعداً تسویه می‌شود.
                                @elseif($option['key'] === 'installments')
                                    قسط اول اکنون: {{ \App\Support\Persian::price($option['payable_now']) }}
                                    — بقیه در اقساط ماهانه.
                                @elseif($option['key'] === 'cod')
                                    پرداخت هنگام تحویل.
                                @else
                                    {{ \App\Support\Persian::price($option['payable_now']) }}
                                @endif
                            </span>
                        </label>
                        <div data-payment-details="{{ $option['key'] }}" @unless($isSelected) hidden @endunless class="mt-3">
                            @if(!empty($option['instructions']))
                                <p class="text-sm bg-gray-50 border rounded-lg px-4 py-3 whitespace-pre-line">{{ $option['instructions'] }}</p>
                            @endif
                            @if(!empty($option['accepts_receipt']))
                                <label class="block text-sm mt-3" for="receipt-{{ $option['key'] }}">
                                    رسید پرداخت (اختیاری؛ بعداً هم از صفحه سفارش قابل بارگذاری است)
                                    <input id="receipt-{{ $option['key'] }}" type="file" name="receipt"
                                           accept="image/*,.pdf" class="mt-1 block w-full text-sm"
                                           @disabled(!$isSelected) data-receipt-input>
                                </label>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
            @error('payment_method')<p class="text-red-600 text-sm mt-2" role="alert">{{ $message }}</p>@enderror
            @error('receipt')<p class="text-red-600 text-sm mt-2" role="alert">{{ $message }}</p>@enderror
        </fieldset>

        @if($errors->any())
            <div class="text-red-600 text-sm" role="alert">
                @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif

        <p class="font-bold text-sm" data-payable-now aria-live="polite"></p>
        <button type="submit" class="btn-cart text-white px-6 py-3 rounded-lg font-bold" @disabled($belowMinimum)>
            {{ $submitText }}
        </button>
        @guest
            @if($guestCheckout)
                <p class="text-xs opacity-60">خرید به‌صورت مهمان انجام می‌شود؛ لینک فاکتور و پیگیری سفارش پس از ثبت نمایش داده می‌شود.</p>
            @endif
        @endguest
    </form>
    @endif
</div></section>
<script>
(function () {
    // Payment method switcher: instructions, receipt input, payable-now.
    var form = document.querySelector('[data-checkout-form]');
    if (!form) return;
    var payableEl = form.querySelector('[data-payable-now]');
    function sync() {
        form.querySelectorAll('[data-payment-method]').forEach(function (input) {
            var details = form.querySelector('[data-payment-details="' + input.dataset.paymentMethod + '"]');
            if (details) {
                details.hidden = !input.checked;
                details.querySelectorAll('[data-receipt-input]').forEach(function (file) {
                    file.disabled = !input.checked;
                });
            }
            if (input.checked && payableEl) payableEl.textContent = input.dataset.payableLabel || '';
        });
    }
    form.querySelectorAll('[data-payment-method]').forEach(function (input) {
        input.addEventListener('change', sync);
    });
    sync();
})();
</script>
{!! \App\Support\CustomCode::render(\App\Models\Setting::get('checkout_custom_code', '')) !!}
@endsection
