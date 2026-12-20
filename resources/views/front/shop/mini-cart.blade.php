{{-- Mini-cart (header dropdown). Rendered only when the cart capability and
     commerce_mini_cart_enabled are on; otherwise the layout shows a plain
     cart link. Vanilla JS only; every backend call is guarded. --}}
@php
    $miniLines = collect();
    $miniCount = 0;
    $miniTotal = null;
    try {
        $miniLines = \App\Support\Cart::lines();
        $miniCount = \App\Support\Cart::count();
        $miniTotal = method_exists(\App\Support\Cart::class, 'total') ? \App\Support\Cart::total() : $miniLines->sum('total');
    } catch (\Throwable) {
    }
    $cartTitle = filled($settings['cart_title'] ?? null) ? $settings['cart_title'] : 'سبد خرید';
    $cartEmptyText = filled($settings['cart_empty_text'] ?? null) ? $settings['cart_empty_text'] : 'سبد خرید شما خالی است.';
    $abandonedCaptureRoute = \Illuminate\Support\Facades\Route::has('cart.capture')
        ? 'cart.capture'
        : (\Illuminate\Support\Facades\Route::has('abandoned-cart.capture') ? 'abandoned-cart.capture' : null);
    $abandonedEnabled = method_exists(\App\Support\Commerce::class, 'capability')
        ? \App\Support\Commerce::capability('abandoned_cart')
        : filter_var($settings['commerce_abandoned_cart_enabled'] ?? '0', FILTER_VALIDATE_BOOLEAN);
@endphp
<span class="relative inline-block" data-mini-cart>
    <button type="button" class="text-sm hover-primary" data-mini-cart-toggle
            aria-haspopup="true" aria-expanded="false" aria-controls="arman-mini-cart"
            aria-label="{{ $cartTitle }}{{ $miniCount ? '، '.\App\Support\Persian::digits($miniCount).' قلم' : '' }}">
        {{ $cartTitle }}
        @if($miniCount)
            <span class="btn-cart text-white rounded-full px-2 py-0.5 text-xs" aria-hidden="true">{{ \App\Support\Persian::digits($miniCount) }}</span>
        @endif
    </button>
    <span id="arman-mini-cart" data-mini-cart-panel hidden
          class="absolute left-0 top-full mt-2 w-80 max-w-[90vw] bg-surface text-gray-800 shadow-xl rounded-xl p-4 z-50 text-right">
        @if($miniLines->isEmpty())
            <span class="block text-sm opacity-70">{{ $cartEmptyText }}</span>
            <a href="{{ route('products.index') }}" class="btn-cart text-white px-4 py-2 inline-block mt-3 text-sm">
                مشاهده {{ \App\Support\Commerce::productsLabel() }}
            </a>
        @else
            <span class="block space-y-3 max-h-72 overflow-auto">
                @foreach($miniLines as $line)
                    @php
                        $lineProduct = $line['product'];
                        $lineVariant = $line['variant'] ?? null;
                        $lineKey = $line['key'] ?? $lineProduct->id;
                        $variantLabel = $lineVariant
                            ? (method_exists($lineVariant, 'label') ? $lineVariant->label() : ($lineVariant->name ?? $lineVariant->title ?? ''))
                            : '';
                    @endphp
                    <span class="flex items-center gap-3 border-b pb-3 last:border-0">
                        @if($lineProduct->cover)
                            <img src="{{ $lineProduct->cover->url }}" alt="{{ $lineProduct->cover->alt ?: $lineProduct->title }}"
                                 class="w-12 h-12 object-cover rounded-lg" loading="lazy">
                        @endif
                        <span class="flex-1 min-w-0">
                            <a href="{{ route('products.show', $lineProduct->slug) }}" class="block font-bold text-sm hover-primary truncate">{{ $lineProduct->title }}</a>
                            @if($variantLabel)<span class="block text-xs opacity-70">{{ $variantLabel }}</span>@endif
                            <span class="block text-xs opacity-70">
                                {{ \App\Support\Persian::digits($line['quantity']) }} ×
                                {{ \App\Support\Persian::price($line['unit_price'] ?? $lineProduct->effectivePrice()) }}
                            </span>
                        </span>
                        <strong class="text-sm whitespace-nowrap">{{ \App\Support\Persian::price($line['total']) }}</strong>
                        <form action="{{ route('cart.remove', $lineKey) }}" method="post" class="inline">
                            @csrf
                            <button type="submit" class="text-red-600 text-xs hover:underline"
                                    aria-label="حذف {{ $lineProduct->title }} از سبد">حذف</button>
                        </form>
                    </span>
                @endforeach
            </span>
            <span class="flex justify-between font-bold text-sm border-t pt-3 mt-1">
                <span>جمع سبد</span><span>{{ \App\Support\Persian::price($miniTotal) }}</span>
            </span>
            <span class="flex gap-2 mt-3">
                <a href="{{ route('cart.index') }}" class="btn-outline px-4 py-2 text-sm flex-1 text-center">مشاهده سبد</a>
                <a href="{{ route('checkout.create') }}" class="btn-cart text-white px-4 py-2 text-sm flex-1 text-center">
                    {{ filled($settings['checkout_title'] ?? null) ? $settings['checkout_title'] : 'تسویه حساب' }}
                </a>
            </span>
            @if($abandonedEnabled && $abandonedCaptureRoute && !auth()->check())
                <form action="{{ route($abandonedCaptureRoute) }}" method="post" class="mt-4 border-t pt-3">
                    @csrf
                    <span class="block text-xs opacity-80 mb-1">
                        ایمیل یا موبایلتان را بگذارید تا اگر خرید را نیمه‌کاره رها کردید، یادآوری کنیم.
                    </span>
                    <label class="sr-only" for="mini-cart-email">ایمیل</label>
                    <input id="mini-cart-email" name="email" type="email" autocomplete="email"
                           class="border rounded-lg px-3 py-2 text-sm w-full mb-2" placeholder="ایمیل">
                    <span class="flex gap-2">
                        <label class="sr-only" for="mini-cart-phone">شماره موبایل</label>
                        <input id="mini-cart-phone" name="phone" type="tel" autocomplete="tel" inputmode="tel"
                               class="border rounded-lg px-3 py-2 text-sm flex-1 min-w-0" placeholder="شماره موبایل">
                        <button type="submit" class="bg-gray-800 text-white px-3 py-2 rounded-lg text-sm">ثبت</button>
                    </span>
                </form>
            @endif
        @endif
    </span>
</span>
<script>
(function () {
    document.querySelectorAll('[data-mini-cart]').forEach(function (root) {
        var toggle = root.querySelector('[data-mini-cart-toggle]');
        var panel = root.querySelector('[data-mini-cart-panel]');
        if (!toggle || !panel) return;
        function close() { panel.hidden = true; toggle.setAttribute('aria-expanded', 'false'); }
        toggle.addEventListener('click', function () {
            var open = panel.hidden;
            panel.hidden = !open;
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (open) { var first = panel.querySelector('a, button, input'); if (first) first.focus(); }
        });
        root.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !panel.hidden) { close(); toggle.focus(); }
        });
        document.addEventListener('click', function (event) {
            if (!panel.hidden && !root.contains(event.target)) close();
        });
    });
})();
</script>
