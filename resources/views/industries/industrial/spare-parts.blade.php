@extends(\App\Support\Theme::layout())
@php
    $ft = \App\Services\Industries\FrontText::class;
    $canonical = url($ft::prefix().'/spare-parts');
    $crumbs = [
        ['name' => $ft::t('خانه', 'Home'), 'url' => url($ft::prefix().'/')],
        ['name' => $ft::t('قطعات یدکی', 'Spare parts')],
    ];
@endphp
@section('title', $ft::t('قطعات یدکی و درخواست خرید', 'Spare parts & purchase requests').' | '.($settings['site_name'] ?? ''))
@section('meta_description', $ft::t('کاتالوگ قطعات یدکی با موجودی و قیمت فروش؛ درخواست خرید یا استعلام ثبت کنید.', 'Spare-parts catalog with stock and sale prices; send a purchase request or RFQ.'))
@section('canonical', $canonical)
@section('json_ld')
{!! \App\Support\SchemaMarkup::scripts(
    ['@context' => 'https://schema.org', '@type' => 'CollectionPage',
     'name' => $ft::t('قطعات یدکی', 'Spare parts'), 'url' => $canonical],
    \App\Support\SchemaMarkup::breadcrumb($crumbs),
) !!}
@endsection
@section('content')
<section class="section-space"><div class="container mx-auto px-4">
    @include('industries.partials.breadcrumbs', ['crumbs' => $crumbs])
    <h1 class="text-3xl font-bold mb-2">{{ $ft::t('قطعات یدکی', 'Spare parts') }}</h1>
    <p class="opacity-80 mb-8">{{ $ft::t('قطعه را با نام یا کد کالا پیدا کنید؛ برای خرید سازمانی درخواست ثبت کنید.', 'Find a part by name or SKU; send a purchase request for B2B orders.') }}</p>

    <form method="get" action="{{ $canonical }}" class="arman-card p-4 mb-8 grid md:grid-cols-4 gap-3 text-sm" role="search" aria-label="{{ $ft::t('فیلتر قطعات', 'Part filters') }}">
        <label>{{ $ft::t('جستجو (نام یا کد)', 'Search (name or SKU)') }}
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800" autocomplete="off">
        </label>
        <label>{{ $ft::t('انبار', 'Warehouse') }}
            <select name="warehouse_id" class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800">
                <option value="">{{ $ft::t('همه انبارها', 'All warehouses') }}</option>
                @foreach($warehouses as $warehouse)
                    <option value="{{ $warehouse->id }}" @selected((string) ($filters['warehouse_id'] ?? '') === (string) $warehouse->id)>
                        {{ $warehouse->name }}@if($warehouse->city) — {{ $warehouse->city }}@endif
                    </option>
                @endforeach
            </select>
        </label>
        <label class="flex items-center gap-2 pt-7">
            <input type="checkbox" name="in_stock" value="1" @checked(!empty($filters['in_stock']))>
            {{ $ft::t('فقط موجودها', 'In stock only') }}
        </label>
        <div class="flex items-end gap-3">
            <button type="submit" class="btn-primary text-white px-5 py-2 font-bold">{{ $ft::t('جستجو', 'Search') }}</button>
            <a href="{{ $canonical }}" class="btn-outline px-5 py-2">{{ $ft::t('حذف فیلترها', 'Clear') }}</a>
        </div>
    </form>

    <p class="text-sm opacity-80 mb-6" role="status">{{ $ft::num($parts->total()) }} {{ $ft::t('قطعه', 'parts') }}</p>
    @if($parts->isEmpty())
        @include('industries.partials.empty-state', [
            'title' => $ft::t('قطعه‌ای پیدا نشد', 'No parts found'),
            'text' => $ft::t('کد یا نام دیگری امتحان کنید، یا درخواست خرید ثبت کنید تا تأمین کنیم.', 'Try another name or SKU, or send a purchase request and we will source it.'),
            'actionUrl' => '#purchase-request',
            'actionLabel' => $ft::t('ثبت درخواست خرید', 'Send purchase request'),
        ])
    @else
        <div class="overflow-x-auto arman-card mb-4">
            <table class="w-full text-sm">
                <caption class="sr-only">{{ $ft::t('فهرست قطعات یدکی', 'Spare parts list') }}</caption>
                <thead>
                    <tr class="border-b text-start">
                        <th scope="col" class="p-3 text-start">{{ $ft::t('قطعه', 'Part') }}</th>
                        <th scope="col" class="p-3 text-start">{{ $ft::t('کد کالا', 'SKU') }}</th>
                        <th scope="col" class="p-3 text-start">{{ $ft::t('موجودی', 'Stock') }}</th>
                        <th scope="col" class="p-3 text-start">{{ $ft::t('قیمت فروش', 'Sale price') }}</th>
                        <th scope="col" class="p-3 text-start">{{ $ft::t('انبار', 'Warehouse') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($parts as $part)
                        <tr class="border-b last:border-0">
                            <th scope="row" class="p-3 text-start font-bold">
                                <a href="{{ url($ft::prefix().'/spare-parts/'.$part->id) }}" class="hover-primary">{{ $part->name }}</a>
                            </th>
                            <td class="p-3"><bdi dir="ltr">{{ $part->sku }}</bdi></td>
                            <td class="p-3">
                                @if($part->quantity > 0)
                                    {{ $ft::num($part->quantity) }} {{ $part->unit }}
                                @else
                                    <span class="text-red-700 font-bold">{{ $ft::t('ناموجود', 'Out of stock') }}</span>
                                @endif
                            </td>
                            <td class="p-3">{{ $part->sale_price ? $ft::money($part->sale_price) : $ft::t('استعلامی', 'On request') }}</td>
                            <td class="p-3">{{ $part->warehouse?->name ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <nav class="mb-14" aria-label="{{ $ft::t('صفحه‌بندی', 'Pagination') }}">{{ $parts->links() }}</nav>
    @endif

    <div class="grid gap-10 lg:grid-cols-2 mt-14">
        <div>
            <h2 class="text-2xl font-bold mb-3">{{ $ft::t('خرید سازمانی و استعلام', 'B2B purchase & RFQ') }}</h2>
            <p class="opacity-80 leading-8">{{ $ft::t('مشخصات قطعه و تعداد موردنیاز را بفرستید؛ کارشناسان فروش پیش‌فاکتور و زمان تحویل را اعلام می‌کنند.', 'Send the part details and quantity; sales will reply with a proforma and lead time.') }}</p>
        </div>
        <div class="arman-card card-{{ $settings['card_style'] ?? 'shadow' }} p-6" id="purchase-request">
            <h2 class="font-bold text-lg mb-3">{{ $ft::t('درخواست خرید', 'Purchase request') }}</h2>
            @include('industries.partials.form-errors')
            <form method="post" action="{{ route('v7.industrial.purchase-requests.store') }}" class="grid gap-3 text-sm">
                @csrf
                @include('industries.partials.honeypot')
                <label>{{ $ft::t('عنوان درخواست', 'Request title') }} *
                    <input name="title" required maxlength="190" value="{{ old('title') }}"
                           placeholder="{{ $ft::t('مثلاً: خرید قطعه برای خط تولید', 'e.g. Parts for production line') }}"
                           class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800">
                </label>
                <div class="grid sm:grid-cols-2 gap-3">
                    <label>{{ $ft::t('نام قطعه', 'Part name') }}
                        <input name="items[0][title]" maxlength="190" value="{{ old('items.0.title') }}"
                               class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800">
                    </label>
                    <label>{{ $ft::t('تعداد', 'Quantity') }}
                        <input type="number" name="items[0][quantity]" min="1" max="100000" value="{{ old('items.0.quantity', 1) }}"
                               class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800">
                    </label>
                </div>
                <label>{{ $ft::t('تاریخ نیاز', 'Needed by') }}
                    <input type="date" name="needed_at" min="{{ now()->toDateString() }}" value="{{ old('needed_at') }}"
                           class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800">
                </label>
                <label>{{ $ft::t('توضیحات فنی', 'Technical notes') }}
                    <textarea name="note" rows="3" maxlength="2000" class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800">{{ old('note') }}</textarea>
                </label>
                <button type="submit" class="btn-primary text-white px-5 py-3 font-bold">{{ $ft::t('ثبت درخواست خرید', 'Send purchase request') }}</button>
            </form>
        </div>
    </div>
</div></section>
@endsection
