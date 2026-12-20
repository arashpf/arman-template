@extends(\App\Support\Theme::layout())
@php
    $ft = \App\Services\Industries\FrontText::class;
    $canonical = url($ft::prefix().'/spare-parts/'.$part->id);
    $crumbs = [
        ['name' => $ft::t('خانه', 'Home'), 'url' => url($ft::prefix().'/')],
        ['name' => $ft::t('قطعات یدکی', 'Spare parts'), 'url' => url($ft::prefix().'/spare-parts')],
        ['name' => $part->name],
    ];
    $specs = collect((array) ($part->product?->specs ?? []))
        ->filter(fn ($row) => is_array($row) && !empty($row['label']));
    $jsonLd = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $part->name,
        'sku' => $part->sku,
        'url' => $canonical,
        'offers' => [
            '@type' => 'Offer', 'url' => $canonical, 'priceCurrency' => 'IRR',
            'price' => $part->sale_price ? (int) $part->sale_price * 10 : null,
            'availability' => $part->quantity > 0
                ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
        ],
    ], fn ($v) => filled($v));
@endphp
@section('title', $part->name.' | '.($settings['site_name'] ?? ''))
@section('meta_description', $ft::t('مشخصات، موجودی و قیمت قطعه', 'Specs, stock and price for').' '.$part->name.($part->sku ? ' ('.$part->sku.')' : ''))
@section('canonical', $canonical)
@section('og_type', 'product')
@section('json_ld')
{!! \App\Support\SchemaMarkup::scripts($jsonLd, \App\Support\SchemaMarkup::breadcrumb($crumbs)) !!}
@endsection
@section('content')
<section class="section-space"><div class="container mx-auto px-4 max-w-4xl">
    @include('industries.partials.breadcrumbs', ['crumbs' => $crumbs])
    <h1 class="text-3xl font-bold leading-tight mb-3">{{ $part->name }}</h1>
    <p class="opacity-80 mb-8">{{ $ft::t('کد کالا', 'SKU') }}: <bdi dir="ltr" class="font-bold">{{ $part->sku }}</bdi></p>

    <dl class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-10 text-center">
        <div class="arman-card p-4"><dt class="text-sm opacity-80">{{ $ft::t('موجودی', 'Stock') }}</dt>
            <dd class="font-bold mt-1">{{ $part->quantity > 0 ? $ft::num($part->quantity).' '.$part->unit : $ft::t('ناموجود', 'Out of stock') }}</dd></div>
        <div class="arman-card p-4"><dt class="text-sm opacity-80">{{ $ft::t('قیمت فروش', 'Sale price') }}</dt>
            <dd class="font-bold mt-1">{{ $part->sale_price ? $ft::money($part->sale_price) : $ft::t('استعلامی', 'On request') }}</dd></div>
        <div class="arman-card p-4"><dt class="text-sm opacity-80">{{ $ft::t('واحد', 'Unit') }}</dt>
            <dd class="font-bold mt-1">{{ $part->unit ?: '—' }}</dd></div>
        <div class="arman-card p-4"><dt class="text-sm opacity-80">{{ $ft::t('انبار', 'Warehouse') }}</dt>
            <dd class="font-bold mt-1">{{ $part->warehouse?->name ?? '—' }}@if($part->warehouse?->city) — {{ $part->warehouse->city }}@endif</dd></div>
    </dl>

    @if($part->product)
        <h2 class="text-2xl font-bold mb-3">{{ $ft::t('محصول مرتبط', 'Related product') }}</h2>
        <p class="mb-8"><a href="{{ url($ft::prefix().'/products/'.$part->product->slug) }}" class="text-primary font-bold">{{ $part->product->title }}</a></p>
    @endif

    @if($specs->isNotEmpty())
        <h2 class="text-2xl font-bold mb-4">{{ $ft::t('مشخصات فنی', 'Technical specifications') }}</h2>
        <div class="overflow-x-auto arman-card mb-10">
            <table class="w-full text-sm">
                <caption class="sr-only">{{ $ft::t('مشخصات فنی قطعه', 'Part specifications') }}</caption>
                <tbody>
                    @foreach($specs as $row)
                        <tr class="border-b last:border-0">
                            <th scope="row" class="p-3 text-start bg-gray-50">{{ $row['label'] }}</th>
                            <td class="p-3">{{ $row['value'] ?? '' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="arman-card card-{{ $settings['card_style'] ?? 'shadow' }} p-6 mb-14">
        <h2 class="font-bold text-lg mb-3">{{ $ft::t('درخواست خرید این قطعه', 'Request this part') }}</h2>
        @include('industries.partials.form-errors')
        <form method="post" action="{{ route('v7.industrial.purchase-requests.store') }}" class="grid gap-3 text-sm">
            @csrf
            @include('industries.partials.honeypot')
            <input type="hidden" name="title" value="{{ $ft::t('درخواست خرید قطعه', 'Purchase request').': '.$part->name.' ('.$part->sku.')' }}">
            <input type="hidden" name="items[0][title]" value="{{ $part->name }} ({{ $part->sku }})">
            <div class="grid sm:grid-cols-2 gap-3">
                <label>{{ $ft::t('تعداد', 'Quantity') }} *
                    <input type="number" name="items[0][quantity]" min="1" max="100000" value="{{ old('items.0.quantity', 1) }}" required
                           class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800">
                </label>
                <label>{{ $ft::t('تاریخ نیاز', 'Needed by') }}
                    <input type="date" name="needed_at" min="{{ now()->toDateString() }}" value="{{ old('needed_at') }}"
                           class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800">
                </label>
            </div>
            <label>{{ $ft::t('توضیحات', 'Notes') }}
                <textarea name="note" rows="2" maxlength="2000" class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800">{{ old('note') }}</textarea>
            </label>
            <button type="submit" class="btn-primary text-white px-5 py-3 font-bold justify-self-start">{{ $ft::t('ثبت درخواست خرید', 'Send purchase request') }}</button>
        </form>
    </div>

    @if($related->isNotEmpty())
        <h2 class="text-2xl font-bold mb-6">{{ $ft::t('قطعات دیگر این انبار', 'More from this warehouse') }}</h2>
        <ul class="grid gap-4 sm:grid-cols-2">
            @foreach($related as $item)
                <li class="arman-card p-4">
                    <a href="{{ url($ft::prefix().'/spare-parts/'.$item->id) }}" class="font-bold hover-primary">{{ $item->name }}</a>
                    <p class="text-sm opacity-80 mt-1"><bdi dir="ltr">{{ $item->sku }}</bdi> ·
                        {{ $item->quantity > 0 ? $ft::t('موجود', 'In stock') : $ft::t('ناموجود', 'Out of stock') }}</p>
                </li>
            @endforeach
        </ul>
    @endif
</div></section>
@endsection
