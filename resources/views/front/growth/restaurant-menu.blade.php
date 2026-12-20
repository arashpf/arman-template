@extends(\App\Support\Theme::layout())
@php $ft = \App\Services\Industries\FrontText::class; @endphp
@section('title', $ft::t('منوی رستوران', 'Restaurant menu').' | '.($settings['site_name'] ?? ''))
@section('meta_description', $ft::t('منوی رستوران با قیمت‌ها؛ سفارش سر میز یا آنلاین ثبت کنید.', 'Restaurant menu with prices; order at your table or online.'))
@section('canonical', url($ft::prefix().'/restaurant'))
@section('json_ld')
{!! \App\Support\SchemaMarkup::script([
    '@context' => 'https://schema.org', '@type' => 'Restaurant',
    'name' => $settings['site_name'] ?? config('app.name'),
    'url' => url($ft::prefix().'/restaurant'),
    'hasMenu' => ['@type' => 'Menu', 'hasMenuSection' => collect($grouped)->map(fn ($items, $category) => [
        '@type' => 'MenuSection', 'name' => $category,
        'hasMenuItem' => $items->map(fn ($item) => array_filter([
            '@type' => 'MenuItem', 'name' => $item->title,
            'description' => $item->description,
            'offers' => ['@type' => 'Offer', 'priceCurrency' => 'IRR', 'price' => (int) $item->price * 10],
        ], fn ($v) => filled($v)))->all(),
    ])->values()->all()],
]) !!}
@endsection
@section('content')
<section class="section-space"><div class="container mx-auto px-4 max-w-3xl">
    @include('industries.partials.form-errors')
    <h1 class="text-3xl font-bold mb-2">{{ $ft::t('منوی رستوران', 'Restaurant menu') }}</h1>
    @if($table)<p class="opacity-80 mb-8">سفارش سر میز: <b>{{ $table->name }}</b> (کد {{ $table->code }})</p>@else<p class="opacity-70 mb-8">تعداد هر قلم را انتخاب و سفارش را ثبت کنید.</p>@endif
    <form action="{{ route('restaurant.order') }}" method="post" class="grid gap-8">
        @csrf
        @include('industries.partials.honeypot')
        @if($table)<input type="hidden" name="table_code" value="{{ $table->code }}">@endif
        @forelse($grouped as $category => $items)
            <div>
                <h2 class="font-bold text-xl mb-4">{{ $category }}</h2>
                <div class="grid gap-3">
                    @foreach($items as $item)
                        <div class="arman-card p-4 flex items-center justify-between gap-4">
                            <div>
                                <p class="font-bold">{{ $item->title }}@if($item->is_featured) <span class="text-xs text-amber-600">پیشنهاد سرآشپز</span>@endif</p>
                                @if($item->description)<p class="text-sm opacity-80 leading-6">{{ $item->description }}</p>@endif
                                <p class="text-sm mt-1 font-bold">{{ $ft::money((int) $item->price) }}</p>
                            </div>
                            <label class="text-sm shrink-0" for="qty-{{ $item->id }}">{{ $ft::t('تعداد', 'Qty') }}
                                <input id="qty-{{ $item->id }}" type="number" name="qty[{{ $item->id }}]" min="0" max="50" value="{{ old('qty.'.$item->id, 0) }}" inputmode="numeric"
                                       aria-label="{{ $ft::t('تعداد', 'Quantity of') }} {{ $item->title }}"
                                       class="border rounded-lg px-2 py-2 w-20 text-center text-gray-800">
                            </label>
                        </div>
                    @endforeach
                </div>
            </div>
        @empty
            @include('industries.partials.empty-state', [
                'title' => $ft::t('منو هنوز آماده نیست', 'The menu is not ready yet'),
                'text' => $ft::t('به‌زودی غذاهای ما اینجا قرار می‌گیرند؛ برای سفارش تلفنی تماس بگیرید.', 'Our dishes will appear here soon; call us to order.'),
                'actionUrl' => url($ft::prefix().'/contact'),
                'actionLabel' => $ft::t('تماس با ما', 'Contact us'),
            ])
        @endforelse
        @if($grouped->isNotEmpty())
        <div class="arman-card p-6 grid md:grid-cols-2 gap-4">
            <label class="text-sm" for="order-name">{{ $ft::t('نام', 'Name') }}<input id="order-name" name="name" value="{{ old('name') }}" autocomplete="name" class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800"></label>
            <label class="text-sm" for="order-phone">{{ $ft::t('شماره تماس', 'Phone') }}<input id="order-phone" name="phone" value="{{ old('phone') }}" autocomplete="tel" inputmode="tel" dir="ltr" class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800 text-left"></label>
            <label class="text-sm md:col-span-2" for="order-note">{{ $ft::t('توضیح سفارش', 'Order note') }}<textarea id="order-note" name="note" rows="2" maxlength="500" class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800">{{ old('note') }}</textarea></label>
            <label class="text-sm md:col-span-2">روش پرداخت
                <select name="payment_method" class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800">
                    <option value="cash">پرداخت نقدی سر میز</option>
                    <option value="zibal">پرداخت آنلاین (درگاه)</option>
                    <option value="offline">واریز و ارسال رسید</option>
                </select>
            </label>
            <button type="submit" class="btn-primary text-white px-6 py-3 font-bold md:col-span-2">{{ $ft::t('ثبت سفارش', 'Place order') }}</button>
        </div>
        @endif
    </form>
</div></section>
@endsection
