@extends(\App\Support\Theme::layout())
@section('title', $type->name.' | '.($settings['site_name'] ?? ''))
@section('meta_description', $type->description ?? '')
@section('content')
<section class="section-space"><div class="container mx-auto px-4">
    <h1 class="text-3xl font-bold mb-3">{{ $type->name }}</h1>
    @if($type->description)<p class="opacity-70 mb-8">{{ $type->description }}</p>@endif

    <form method="GET" action="{{ route('content.index', $type->slug) }}" class="arman-card card-shadow p-4 mb-8 flex flex-wrap gap-3 items-end" role="search">
        <label class="flex-1 min-w-48 text-sm">جستجو
            <input type="search" name="q" value="{{ $search ?? '' }}" placeholder="جستجو در {{ $type->name }}…"
                   class="w-full mt-1 rounded-lg border border-gray-300 px-3 py-2">
        </label>
        @foreach($filterFields ?? [] as $field)
            <label class="text-sm">{{ $field['label'] ?? $field['key'] }}
                @if(($field['type'] ?? '') === 'select')
                    <select name="f[{{ $field['key'] }}]" class="w-full mt-1 rounded-lg border border-gray-300 px-3 py-2">
                        <option value="">همه</option>
                        @foreach(\App\Models\ContentType::optionsList($field) as $option)
                            <option value="{{ $option }}" @selected(($filters[$field['key']] ?? null) === $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                @elseif(($field['type'] ?? '') === 'boolean')
                    <select name="f[{{ $field['key'] }}]" class="w-full mt-1 rounded-lg border border-gray-300 px-3 py-2">
                        <option value="">همه</option>
                        <option value="1" @selected(($filters[$field['key']] ?? null) === '1')>بله</option>
                        <option value="0" @selected(($filters[$field['key']] ?? null) === '0')>خیر</option>
                    </select>
                @else
                    <input type="text" name="f[{{ $field['key'] }}]" value="{{ $filters[$field['key']] ?? '' }}"
                           class="w-full mt-1 rounded-lg border border-gray-300 px-3 py-2">
                @endif
            </label>
        @endforeach
        <label class="text-sm">مرتب‌سازی
            <select name="sort" class="w-full mt-1 rounded-lg border border-gray-300 px-3 py-2">
                <option value="sort" @selected(($sort ?? 'sort') === 'sort')>پیش‌فرض</option>
                <option value="newest" @selected(($sort ?? '') === 'newest')>جدیدترین</option>
                <option value="oldest" @selected(($sort ?? '') === 'oldest')>قدیمی‌ترین</option>
                <option value="title" @selected(($sort ?? '') === 'title')>عنوان</option>
            </select>
        </label>
        <button type="submit" class="btn-primary text-white px-5 py-2 font-bold">اعمال</button>
        @if(($search ?? '') !== '' || !empty($filters))
            <a href="{{ route('content.index', $type->slug) }}" class="text-sm text-primary px-2 py-2">حذف فیلترها</a>
        @endif
    </form>

    <div class="grid gap-6 md:grid-cols-3">
        @forelse($entries as $entry)
            <article class="arman-card card-{{ $settings['card_style'] ?? 'shadow' }} overflow-hidden">
                @if($entry->cover)<a href="{{ route('content.show', [$type->slug,$entry->slug]) }}"><img src="{{ $entry->cover->variantUrl('medium') }}" @if($entry->cover->srcset()) srcset="{{ $entry->cover->srcset() }}" sizes="(max-width: 768px) 100vw, 33vw" @endif alt="{{ $entry->cover->alt ?: $entry->translated('title') }}" class="w-full h-48 object-cover" loading="lazy"></a>@endif
                <div class="p-5">
                    <h2 class="font-bold text-lg"><a href="{{ route('content.show', [$type->slug,$entry->slug]) }}" class="hover-primary">{{ $entry->translated('title') }}</a></h2>
                    @if($entry->translated('excerpt'))<p class="opacity-70 text-sm leading-7 mt-2">{{ $entry->translated('excerpt') }}</p>@endif
                    @foreach($type->fieldDefinitions() as $field)
                        @if(!empty($field['show_in_list']) && filled($entry->data[$field['key']] ?? null))
                            <p class="text-sm mt-2"><strong>{{ $field['label'] }}:</strong> {{ is_scalar($entry->data[$field['key']]) ? $entry->data[$field['key']] : '' }}</p>
                        @endif
                    @endforeach
                </div>
            </article>
        @empty
            <div class="md:col-span-3">@include('industries.partials.empty-state', [
                'title' => 'موردی پیدا نشد',
                'text' => 'فیلترها را تغییر دهید یا همه موارد را ببینید.',
            ])</div>
        @endforelse
    </div>
    <div class="mt-8">{{ $entries->links() }}</div>
</div></section>
@endsection
