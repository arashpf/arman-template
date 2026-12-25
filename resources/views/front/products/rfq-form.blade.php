{{-- fix80: RFQ form, shared by default page and {{rfq_form}}. --}}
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
