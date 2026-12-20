@extends(\App\Support\Theme::layout())
@section('title', ($quoteButtonText ?? 'استعلام قیمت').' | '.$product->title)
@section('content')
@php
    $quoteVariants = collect($variants ?? []);
    if ($quoteVariants->isEmpty()) {
        try { $quoteVariants = collect($product->variants ?? [])->filter(fn ($v) => $v->is_active ?? true); } catch (\Throwable) {}
    }
@endphp
<section class="py-16"><div class="container mx-auto px-4 max-w-3xl">
    <a href="{{ route('products.show', $product->slug) }}" class="text-sm text-primary">→ بازگشت به محصول</a>
    <h1 class="text-3xl font-bold mt-4 mb-2">{{ $quoteButtonText ?? 'درخواست استعلام قیمت' }}</h1>
    <p class="opacity-70 mb-8">
        برای «{{ $product->title }}» مشخصات و تعداد موردنیاز را بفرستید تا پیش‌فاکتور آماده شود.
        @if(!empty($canBuy)) این محصول خرید آنلاین هم دارد؛
            <a href="{{ route('products.show', $product->slug) }}" class="text-primary underline">مشاهده و خرید</a>.
        @endif
    </p>
    <div class="bg-white rounded-xl shadow-sm p-6 flex gap-4 items-center mb-6">
        @if($product->cover)
            <img src="{{ $product->cover->url }}" alt="{{ $product->cover->alt ?: $product->title }}"
                 class="w-20 h-20 object-cover rounded-lg" loading="lazy">
        @endif
        <div>
            <strong>{{ $product->title }}</strong>
            @if($product->category)<p class="text-sm opacity-60">{{ $product->category->name }}</p>@endif
            @if($product->sku)<p class="text-sm opacity-60">کد کالا: {{ $product->sku }}</p>@endif
        </div>
    </div>
    <form action="{{ route('products.quote', $product->slug) }}" method="post"
          class="bg-white rounded-xl shadow-sm p-6 grid md:grid-cols-2 gap-4">
        @csrf
        <input type="text" name="website" class="hidden" tabindex="-1" autocomplete="off" aria-hidden="true">
        <label class="text-sm" for="quote-page-name">نام و نام خانوادگی *
            <input id="quote-page-name" name="name" required autocomplete="name"
                   value="{{ old('name', auth()->user()?->name) }}"
                   class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800">
        </label>
        <label class="text-sm" for="quote-page-company">نام شرکت
            <input id="quote-page-company" name="company" autocomplete="organization" value="{{ old('company') }}"
                   class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800">
        </label>
        <label class="text-sm" for="quote-page-phone">شماره تماس *
            <input id="quote-page-phone" name="phone" required autocomplete="tel" inputmode="tel"
                   value="{{ old('phone', auth()->user()?->phone) }}"
                   class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800">
        </label>
        <label class="text-sm" for="quote-page-email">ایمیل
            <input id="quote-page-email" type="email" name="email" autocomplete="email"
                   value="{{ old('email', auth()->user()?->email) }}"
                   class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800">
        </label>
        <label class="text-sm" for="quote-page-quantity">تعداد موردنیاز
            <input id="quote-page-quantity" type="number" name="quantity" min="1" value="{{ old('quantity') }}"
                   class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800">
        </label>
        @if($quoteVariants->isNotEmpty())
            <label class="text-sm" for="quote-page-variant">گزینه موردنظر
                <select id="quote-page-variant" name="variant_id"
                        class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800">
                    <option value="">بدون ترجیح</option>
                    @foreach($quoteVariants as $variant)
                        <option value="{{ $variant->id }}" @selected(old('variant_id') == $variant->id)>
                            {{ method_exists($variant, 'label') ? $variant->label() : ($variant->name ?? $variant->title) }}
                        </option>
                    @endforeach
                </select>
            </label>
        @endif
        <label class="text-sm md:col-span-2" for="quote-page-message">توضیحات فنی
            <textarea id="quote-page-message" name="message" rows="4"
                      class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800">{{ old('message') }}</textarea>
        </label>
        @if($errors->any())
            <p class="text-red-600 text-sm md:col-span-2" role="alert">{{ $errors->first() }}</p>
        @endif
        <button class="btn-primary text-white px-6 py-3 font-bold md:col-span-2">ثبت درخواست استعلام</button>
    </form>
</div></section>
@endsection
