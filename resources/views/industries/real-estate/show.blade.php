@extends(\App\Support\Theme::layout())
@php
    $ft = \App\Services\Industries\FrontText::class;
    $canonical = url($ft::prefix().'/properties/'.$property->slug);
    $description = \Illuminate\Support\Str::limit(strip_tags($property->description ?? ''), 160);
    $crumbs = [
        ['name' => $ft::t('خانه', 'Home'), 'url' => url($ft::prefix().'/')],
        ['name' => $ft::t('املاک', 'Properties'), 'url' => url($ft::prefix().'/properties')],
        ['name' => $property->title],
    ];
    $price = $property->deal_type === 'rent' ? $property->monthly_rent : $property->price;
    $jsonLd = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'RealEstateListing',
        'name' => $property->title,
        'description' => $description ?: null,
        'url' => $canonical,
        'image' => $media->first()?->url,
        'address' => array_filter([
            '@type' => 'PostalAddress',
            'addressLocality' => $property->city,
            'streetAddress' => $property->address,
            'addressCountry' => 'IR',
        ]),
        'geo' => ($property->latitude && $property->longitude) ? [
            '@type' => 'GeoCoordinates',
            'latitude' => (float) $property->latitude,
            'longitude' => (float) $property->longitude,
        ] : null,
        'offers' => $price ? [
            '@type' => 'Offer', 'url' => $canonical,
            'priceCurrency' => 'IRR', 'price' => (int) $price * 10,
            'availability' => 'https://schema.org/InStock',
        ] : null,
    ], fn ($v) => filled($v));
@endphp
@section('title', $property->title.' | '.($settings['site_name'] ?? ''))
@section('meta_description', $description)
@section('canonical', $canonical)
@section('og_type', 'website')
@if($media->isNotEmpty())@section('og_image', $media->first()->url)@endif
@section('json_ld')
{!! \App\Support\SchemaMarkup::scripts($jsonLd, \App\Support\SchemaMarkup::breadcrumb($crumbs)) !!}
@endsection
@section('content')
<section class="section-space"><div class="container mx-auto px-4">
    @include('industries.partials.breadcrumbs', ['crumbs' => $crumbs])
    <div class="grid gap-10 lg:grid-cols-3">
        <article class="lg:col-span-2">
            <h1 class="text-3xl font-bold leading-tight mb-3">{{ $property->title }}</h1>
            <p class="opacity-80 mb-6">
                {{ \App\Models\Property::DEAL_TYPES[$property->deal_type] ?? $property->deal_type }} ·
                {{ \App\Models\Property::TYPES[$property->property_type] ?? $property->property_type }}
                @if($property->city) · {{ $property->city }}@endif
                @if($property->district) · {{ $property->district }}@endif
            </p>
            @if($media->isNotEmpty())
                <div class="grid gap-4 sm:grid-cols-2 mb-8">
                    @foreach($media as $image)
                        <img src="{{ $image->url }}" alt="{{ $image->alt ?: $property->title }}"
                             class="w-full h-64 object-cover {{ $loop->first ? 'sm:col-span-2 h-96' : '' }}"
                             style="border-radius:var(--radius)" loading="{{ $loop->first ? 'eager' : 'lazy' }}">
                    @endforeach
                </div>
            @endif
            <dl class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8 text-center">
                @foreach([
                    [$ft::t('متراژ', 'Area'), $property->area ? $ft::num($property->area).' '.$ft::t('متر', 'm²') : null],
                    [$ft::t('خواب', 'Bedrooms'), $property->rooms !== null ? $ft::num($property->rooms) : null],
                    [$ft::t('حمام', 'Bathrooms'), $property->bathrooms !== null ? $ft::num($property->bathrooms) : null],
                    [$ft::t('طبقه', 'Floor'), $property->floor !== null ? $ft::num($property->floor) : null],
                    [$ft::t('سال ساخت', 'Year built'), $property->year_built ? $ft::num($property->year_built) : null],
                ] as [$label, $value])
                    @if($value !== null)
                        <div class="arman-card p-4"><dt class="text-sm opacity-80">{{ $label }}</dt><dd class="font-bold mt-1">{{ $value }}</dd></div>
                    @endif
                @endforeach
            </dl>
            @if($property->description)
                <h2 class="text-2xl font-bold mb-3">{{ $ft::t('توضیحات', 'Description') }}</h2>
                <div class="leading-8 whitespace-pre-line mb-8">{{ $property->description }}</div>
            @endif
            @if(!empty($property->features))
                <h2 class="text-2xl font-bold mb-3">{{ $ft::t('امکانات', 'Features') }}</h2>
                <ul class="grid sm:grid-cols-2 gap-2 mb-8">
                    @foreach((array) $property->features as $feature)
                        <li class="arman-card px-4 py-2 text-sm">{{ is_array($feature) ? ($feature['label'] ?? $feature['title'] ?? '') : $feature }}</li>
                    @endforeach
                </ul>
            @endif
            @if($property->address)
                <p class="text-sm opacity-80">{{ $ft::t('آدرس', 'Address') }}: {{ $property->address }}</p>
            @endif
        </article>

        <aside class="arman-card card-{{ $settings['card_style'] ?? 'shadow' }} p-6 h-fit lg:sticky lg:top-24" aria-labelledby="viewing-title">
            <p class="text-xl font-bold mb-1">
                @if($property->deal_type === 'rent')
                    {{ $ft::t('ودیعه', 'Deposit') }} {{ $ft::money($property->deposit) }}
                    <span class="block text-base font-normal opacity-80">{{ $ft::t('اجاره ماهانه', 'Monthly rent') }} {{ $ft::money($property->monthly_rent) }}</span>
                @else
                    {{ $ft::money($property->price) }}
                @endif
            </p>
            <h2 id="viewing-title" class="font-bold mt-6 mb-3">{{ $ft::t('درخواست بازدید', 'Request a viewing') }}</h2>
            @include('industries.partials.form-errors')
            <form method="post" action="{{ route('v7.properties.viewing', $property->slug) }}" class="grid gap-3 text-sm">
                @csrf
                @include('industries.partials.honeypot')
                <label>{{ $ft::t('نام و نام خانوادگی', 'Full name') }} *
                    <input name="name" required maxlength="190" value="{{ old('name') }}" autocomplete="name"
                           class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800" aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}">
                </label>
                <label>{{ $ft::t('شماره تماس', 'Phone') }} *
                    <input name="phone" required maxlength="40" value="{{ old('phone') }}" autocomplete="tel" inputmode="tel" dir="ltr"
                           class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800 text-left" aria-invalid="{{ $errors->has('phone') ? 'true' : 'false' }}">
                </label>
                <label>{{ $ft::t('ایمیل (اختیاری)', 'Email (optional)') }}
                    <input type="email" name="email" maxlength="190" value="{{ old('email') }}" autocomplete="email" dir="ltr"
                           class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800 text-left">
                </label>
                <label>{{ $ft::t('زمان ترجیحی بازدید', 'Preferred time') }}
                    <input type="datetime-local" name="preferred_at" value="{{ old('preferred_at') }}"
                           class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800">
                </label>
                <label>{{ $ft::t('توضیح', 'Note') }}
                    <textarea name="note" rows="3" maxlength="1000" class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800">{{ old('note') }}</textarea>
                </label>
                <button type="submit" class="btn-primary text-white px-5 py-3 font-bold">{{ $ft::t('ثبت درخواست بازدید', 'Request viewing') }}</button>
            </form>
        </aside>
    </div>

    @if($similar->isNotEmpty())
        <h2 class="text-2xl font-bold mt-14 mb-6">{{ $ft::t('ملک‌های مشابه', 'Similar properties') }}</h2>
        <div class="grid gap-6 md:grid-cols-3">
            @foreach($similar as $property)
                @include('industries.real-estate.property-card', ['property' => $property])
            @endforeach
        </div>
    @endif
</div></section>
@endsection
