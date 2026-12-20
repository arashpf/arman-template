@php $ft = \App\Services\Industries\FrontText::class; @endphp
<article class="arman-card card-{{ $settings['card_style'] ?? 'shadow' }} p-5 flex flex-col gap-2">
    <p class="flex flex-wrap gap-2 text-xs">
        <span class="btn-primary text-white rounded-full px-3 py-0.5">{{ \App\Models\Property::DEAL_TYPES[$property->deal_type] ?? $property->deal_type }}</span>
        <span class="btn-outline rounded-full px-3 py-0.5">{{ \App\Models\Property::TYPES[$property->property_type] ?? $property->property_type }}</span>
        @if($property->is_featured)<span class="rounded-full px-3 py-0.5 bg-amber-100 text-amber-900">{{ $ft::t('ویژه', 'Featured') }}</span>@endif
    </p>
    <h3 class="font-bold text-lg leading-7">
        <a href="{{ url($ft::prefix().'/properties/'.$property->slug) }}" class="hover-primary">{{ $property->title }}</a>
    </h3>
    <p class="text-sm opacity-80">
        {{ trim(($property->city ?? '').($property->district ? '، '.$property->district : '')) }}
        @if($property->area) · {{ $ft::num($property->area) }} {{ $ft::t('متر', 'm²') }}@endif
        @if($property->rooms) · {{ $ft::num($property->rooms) }} {{ $ft::t('خواب', 'beds') }}@endif
    </p>
    <p class="font-bold mt-auto pt-2">
        @if($property->deal_type === 'rent')
            {{ $ft::t('ودیعه', 'Deposit') }} {{ $ft::money($property->deposit) }}
            @if($property->monthly_rent)<span class="block text-sm font-normal opacity-80">{{ $ft::t('اجاره ماهانه', 'Monthly rent') }} {{ $ft::money($property->monthly_rent) }}</span>@endif
        @else
            {{ $ft::money($property->price) }}
        @endif
    </p>
</article>
