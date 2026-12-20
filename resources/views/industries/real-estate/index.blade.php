@extends(\App\Support\Theme::layout())
@php
    $ft = \App\Services\Industries\FrontText::class;
    $pageTitle = $ft::t('املاک', 'Properties').' | '.($settings['site_name'] ?? '');
    $crumbs = [
        ['name' => $ft::t('خانه', 'Home'), 'url' => url($ft::prefix().'/')],
        ['name' => $ft::t('املاک', 'Properties')],
    ];
@endphp
@section('title', $pageTitle)
@section('meta_description', $ft::t('فهرست ملک‌های فروش و اجاره با فیلتر شهر، متراژ و قیمت؛ درخواست بازدید آنلاین ثبت کنید.', 'Browse properties for sale and rent, filter by city, area and price, and request a viewing online.'))
@section('canonical', url($ft::prefix().'/properties'))
@section('json_ld')
{!! \App\Support\SchemaMarkup::scripts(
    ['@context' => 'https://schema.org', '@type' => 'CollectionPage', 'name' => $pageTitle, 'url' => url($ft::prefix().'/properties')],
    \App\Support\SchemaMarkup::breadcrumb($crumbs),
) !!}
@endsection
@section('content')
<section class="section-space"><div class="container mx-auto px-4">
    @include('industries.partials.breadcrumbs', ['crumbs' => $crumbs])
    <h1 class="text-3xl font-bold mb-2">{{ $ft::t('املاک', 'Properties') }}</h1>
    <p class="opacity-80 mb-8">{{ $ft::t('ملک مناسب را با فیلتر پیدا کنید و درخواست بازدید ثبت کنید.', 'Filter to find the right property and request a viewing.') }}</p>

    <form method="get" action="{{ url($ft::prefix().'/properties') }}" class="arman-card p-4 mb-8 grid md:grid-cols-4 gap-3 text-sm" role="search" aria-label="{{ $ft::t('فیلتر املاک', 'Property filters') }}">
        <label>{{ $ft::t('جستجو', 'Search') }}
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800" autocomplete="off">
        </label>
        <label>{{ $ft::t('نوع معامله', 'Deal type') }}
            <select name="deal_type" class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800">
                <option value="">{{ $ft::t('همه', 'All') }}</option>
                @foreach(\App\Models\Property::DEAL_TYPES as $key => $label)
                    <option value="{{ $key }}" @selected(($filters['deal_type'] ?? '') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label>{{ $ft::t('نوع ملک', 'Property type') }}
            <select name="property_type" class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800">
                <option value="">{{ $ft::t('همه', 'All') }}</option>
                @foreach(\App\Models\Property::TYPES as $key => $label)
                    <option value="{{ $key }}" @selected(($filters['property_type'] ?? '') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label>{{ $ft::t('شهر', 'City') }}
            <select name="city" class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800">
                <option value="">{{ $ft::t('همه شهرها', 'All cities') }}</option>
                @foreach($cities as $city)
                    <option value="{{ $city }}" @selected(($filters['city'] ?? '') === $city)>{{ $city }}</option>
                @endforeach
            </select>
        </label>
        <label>{{ $ft::t('حداقل متراژ', 'Min area (m²)') }}
            <input type="number" name="min_area" min="0" value="{{ $filters['min_area'] ?? '' }}" class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800">
        </label>
        <label>{{ $ft::t('حداقل خواب', 'Min bedrooms') }}
            <input type="number" name="rooms" min="0" max="20" value="{{ $filters['rooms'] ?? '' }}" class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800">
        </label>
        <label>{{ $ft::t('حداقل قیمت (تومان)', 'Min price (Toman)') }}
            <input type="number" name="min_price" min="0" value="{{ $filters['min_price'] ?? '' }}" class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800">
        </label>
        <label>{{ $ft::t('حداکثر قیمت (تومان)', 'Max price (Toman)') }}
            <input type="number" name="max_price" min="0" value="{{ $filters['max_price'] ?? '' }}" class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800">
        </label>
        <div class="md:col-span-4 flex flex-wrap gap-3">
            <button type="submit" class="btn-primary text-white px-5 py-2 font-bold">{{ $ft::t('اعمال فیلتر', 'Apply filters') }}</button>
            <a href="{{ url($ft::prefix().'/properties') }}" class="btn-outline px-5 py-2">{{ $ft::t('حذف فیلترها', 'Clear filters') }}</a>
        </div>
    </form>

    <p class="text-sm opacity-80 mb-6" role="status">{{ $ft::num($properties->total()) }} {{ $ft::t('ملک', 'properties') }}</p>
    @if($properties->isEmpty())
        @include('industries.partials.empty-state', [
            'title' => $ft::t('ملکی با این فیلترها پیدا نشد', 'No properties match these filters'),
            'text' => $ft::t('فیلترها را کمتر کنید یا همه ملک‌ها را ببینید؛ اگر ملک خاصی می‌خواهید با ما تماس بگیرید.', 'Try fewer filters, browse everything, or contact us about a specific property.'),
            'actionUrl' => url($ft::prefix().'/properties'),
            'actionLabel' => $ft::t('مشاهده همه ملک‌ها', 'Browse all properties'),
        ])
    @else
        <div class="grid gap-6 md:grid-cols-3">
            @foreach($properties as $property)
                @include('industries.real-estate.property-card', ['property' => $property])
            @endforeach
        </div>
        <nav class="mt-8" aria-label="{{ $ft::t('صفحه‌بندی', 'Pagination') }}">{{ $properties->links() }}</nav>
    @endif
</div></section>
@endsection
