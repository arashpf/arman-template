@extends(\App\Support\Theme::layout())
@php $ft = \App\Services\Industries\FrontText::class; @endphp
@section('title', $ft::t('جستجو', 'Search').($q ? $ft::t(' برای ', ' for ').$q : '').' | '.($settings['site_name'] ?? ''))
@section('meta_description', $ft::t('جستجو در محصولات، مقالات، دوره‌ها، املاک، پزشکان و قطعات سایت.', 'Search products, articles, courses, properties, doctors and parts.'))
@section('canonical', url($ft::prefix().'/search'))
@section('robots', 'noindex, follow')
@section('content')
<section class="section-space"><div class="container mx-auto px-4">
    <h1 class="text-3xl font-bold mb-6">{{ $ft::t('جستجو', 'Search') }}</h1>
    <form action="{{ url($ft::prefix().'/search') }}" method="get" class="flex flex-wrap gap-2 max-w-xl mb-4" role="search">
        <label class="sr-only" for="search-q">{{ $ft::t('عبارت جستجو', 'Search query') }}</label>
        <input id="search-q" type="search" name="q" value="{{ $q }}"
               placeholder="{{ $ft::t('عبارت جستجو…', 'Search…') }}"
               list="search-suggestions" autocomplete="off" data-suggest
               class="flex-1 min-w-56 border rounded-lg px-4 py-3 text-gray-800">
        <datalist id="search-suggestions"></datalist>
        <button type="submit" class="btn-primary text-white px-5 py-3 font-bold">{{ $ft::t('جستجو', 'Search') }}</button>
    </form>
    <p class="text-sm opacity-80 mb-10">{{ $ft::t('اشتباه تایپی و شکل‌های مختلف ی/ک هم پیدا می‌شوند؛ مثلاً «موبایل» گوشی‌ها را هم می‌آورد.', 'Typos and Persian letter variants are handled automatically.') }}</p>

    @auth
        @if($savedSearchAvailable ?? false)
            <div class="arman-card p-5 mb-10 max-w-xl">
                <h2 class="font-bold mb-3">{{ $ft::t('جستجوهای ذخیره‌شده من', 'My saved searches') }}</h2>
                @if(($savedSearches ?? collect())->isNotEmpty())
                    <ul class="space-y-2 mb-4">
                        @foreach($savedSearches as $saved)
                            <li class="flex items-center justify-between gap-3 text-sm">
                                <a href="{{ $saved->url() }}" class="text-primary font-bold">{{ $saved->name }}</a>
                                <form method="post" action="{{ route('search.saved.destroy', $saved->id) }}"
                                      onsubmit="return confirm('{{ $ft::t('این جستجوی ذخیره‌شده حذف شود؟', 'Delete this saved search?') }}')">
                                    @csrf
                                    <button type="submit" class="btn-outline px-3 py-1 text-xs"
                                            aria-label="{{ $ft::t('حذف', 'Delete') }} {{ $saved->name }}">{{ $ft::t('حذف', 'Delete') }}</button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="text-sm opacity-80 mb-4">{{ $ft::t('هنوز جستجویی ذخیره نکرده‌اید.', 'No saved searches yet.') }}</p>
                @endif
                @if($q !== '')
                    <form method="post" action="{{ route('search.saved.store') }}" class="flex flex-wrap gap-2 text-sm">
                        @csrf
                        <input type="hidden" name="q" value="{{ $q }}">
                        @foreach(request()->only(\App\Services\Search\SavedSearchService::ALLOWED_FILTERS) as $key => $value)
                            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                        @endforeach
                        <label class="sr-only" for="saved-search-name">{{ $ft::t('نام جستجو', 'Search name') }}</label>
                        <input id="saved-search-name" name="name" maxlength="190" value="{{ $q }}"
                               class="flex-1 min-w-48 border rounded-lg px-3 py-2 text-gray-800">
                        <button type="submit" class="btn-outline px-4 py-2 font-bold">{{ $ft::t('ذخیره این جستجو', 'Save this search') }}</button>
                    </form>
                @endif
            </div>
        @endif
    @endauth

    @if($q === '')
        @include('industries.partials.empty-state', [
            'title' => $ft::t('دنبال چه می‌گردید؟', 'What are you looking for?'),
            'text' => $ft::t('عبارتی وارد کنید تا در محصولات، مقالات، دوره‌ها، املاک، پزشکان و قطعات جستجو شود.', 'Type a query to search products, articles, courses, properties, doctors and parts.'),
        ])
    @elseif(($total ?? 0) === 0)
        @include('industries.partials.empty-state', [
            'title' => $ft::t('نتیجه‌ای برای «'.$q.'» پیدا نشد', 'No results for "'.$q.'"'),
            'text' => $ft::t('املای دیگری امتحان کنید، عبارت را کوتاه‌تر کنید یا از پیشنهادهای زیر شروع کنید.', 'Try another spelling, a shorter query, or start from the suggestions below.'),
            'actionUrl' => url($ft::prefix().'/search'),
            'actionLabel' => $ft::t('جستجوی تازه', 'New search'),
        ])
    @else
        <p class="text-sm opacity-80 mb-8" role="status">{{ $ft::num($total) }} {{ $ft::t('نتیجه برای', 'results for') }} «{{ $q }}»</p>

        @if($products->isNotEmpty())
            <h2 class="text-2xl font-bold mb-4">{{ $ft::t('محصولات', 'Products') }}</h2>
            <div class="grid gap-6 md:grid-cols-3 mb-10">
                @foreach($products as $product)@include('front.partials.product-card')@endforeach
            </div>
        @endif
        @if(($properties ?? collect())->isNotEmpty())
            <h2 class="text-2xl font-bold mb-4">{{ $ft::t('املاک', 'Properties') }}</h2>
            <div class="grid gap-6 md:grid-cols-3 mb-10">
                @foreach($properties as $property)@include('industries.real-estate.property-card', ['property' => $property])@endforeach
            </div>
        @endif
        @if($articles->isNotEmpty())
            <h2 class="text-2xl font-bold mb-4">{{ $ft::t('مقالات', 'Articles') }}</h2>
            <div class="grid gap-6 md:grid-cols-3 mb-10">
                @foreach($articles as $article)@include('front.partials.article-card')@endforeach
            </div>
        @endif
        @if(($doctors ?? collect())->isNotEmpty())
            <h2 class="text-2xl font-bold mb-4">{{ $ft::t('پزشکان', 'Doctors') }}</h2>
            <ul class="space-y-2 mb-10">
                @foreach($doctors as $doctor)
                    <li><a class="text-primary font-bold" href="{{ url($ft::prefix().'/clinic/doctors').'?doctor='.$doctor->slug }}">{{ $doctor->name }}</a>
                        @if($doctor->specialty)<span class="text-sm opacity-80"> — {{ $doctor->specialty }}</span>@endif</li>
                @endforeach
            </ul>
        @endif
        @if(($learningPaths ?? collect())->isNotEmpty())
            <h2 class="text-2xl font-bold mb-4">{{ $ft::t('مسیرهای یادگیری', 'Learning paths') }}</h2>
            <ul class="space-y-2 mb-10">
                @foreach($learningPaths as $path)
                    <li><a class="text-primary font-bold" href="{{ url($ft::prefix().'/learning-paths/'.$path->slug) }}">{{ $path->title }}</a></li>
                @endforeach
            </ul>
        @endif
        @if(($spareParts ?? collect())->isNotEmpty())
            <h2 class="text-2xl font-bold mb-4">{{ $ft::t('قطعات یدکی', 'Spare parts') }}</h2>
            <ul class="space-y-2 mb-10">
                @foreach($spareParts as $part)
                    <li><a class="text-primary font-bold" href="{{ url($ft::prefix().'/spare-parts/'.$part->id) }}">{{ $part->name }}</a>
                        <span class="text-sm opacity-80">(<bdi dir="ltr">{{ $part->sku }}</bdi>)</span></li>
                @endforeach
            </ul>
        @endif
        @if(($showcase ?? collect())->isNotEmpty())
            <h2 class="text-2xl font-bold mb-4">{{ $ft::t('خدمات و نمونه‌کارها', 'Services & portfolio') }}</h2>
            <ul class="space-y-2 mb-10">
                @foreach($showcase as $item)
                    @php
                        $routes = \App\Http\Controllers\Front\ShowcaseController::ROUTES;
                        $section = collect($routes)->search(fn ($r) => ($r['type'] ?? null) === $item->type) ?: 'portfolio';
                    @endphp
                    <li><a class="text-primary" href="{{ route('showcase.show', [$section, $item->slug]) }}">{{ $item->title }}</a></li>
                @endforeach
            </ul>
        @endif
        @if(($contentEntries ?? collect())->isNotEmpty())
            <h2 class="text-2xl font-bold mb-4">{{ $ft::t('محتوای تخصصی', 'Content') }}</h2>
            <ul class="space-y-2 mb-10">
                @foreach($contentEntries as $entry)
                    <li><a class="text-primary" href="{{ route('content.show', [$entry->type->slug, $entry->slug]) }}">{{ $entry->title }}</a></li>
                @endforeach
            </ul>
        @endif
        @if(($courses ?? collect())->isNotEmpty())
            <h2 class="text-2xl font-bold mb-4">{{ $ft::t('دوره‌ها', 'Courses') }}</h2>
            <ul class="space-y-2 mb-10">
                @foreach($courses as $course)
                    <li><a class="text-primary" href="{{ url('/courses/'.$course->slug) }}">{{ $course->title }}</a>
                        <span class="text-sm opacity-80">({{ $ft::money((int) $course->price) }})</span></li>
                @endforeach
            </ul>
        @endif
        @if($pages->isNotEmpty())
            <h2 class="text-2xl font-bold mb-4">{{ $ft::t('برگه‌ها', 'Pages') }}</h2>
            <ul class="space-y-2">
                @foreach($pages as $page)
                    <li><a class="text-primary" href="{{ url($ft::prefix().'/page/'.$page->slug) }}">{{ $page->title }}</a></li>
                @endforeach
            </ul>
        @endif
    @endif

    @if(!empty($recommendations))
        <h2 class="text-2xl font-bold mt-14 mb-6">{{ $ft::t('پیشنهاد برای شما', 'Recommended for you') }}</h2>
        <div class="grid gap-6 sm:grid-cols-2 md:grid-cols-4">
            @foreach($recommendations as $item)
                <article class="arman-card card-{{ $settings['card_style'] ?? 'shadow' }} p-5">
                    <h3 class="font-bold leading-7"><a href="{{ $item['url'] }}" class="hover-primary">{{ $item['title'] }}</a></h3>
                    @if(!empty($item['category']))<p class="text-sm opacity-80 mt-1">{{ $item['category'] }}</p>@endif
                    @if($item['price'] !== null)<p class="font-bold mt-2">{{ $ft::money($item['price']) }}</p>@endif
                </article>
            @endforeach
        </div>
    @endif
</div></section>
@endsection
