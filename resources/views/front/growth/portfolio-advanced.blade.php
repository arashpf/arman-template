@extends(\App\Support\Theme::layout())
@section('title', 'نمونه‌کارها | '.($settings['site_name'] ?? ''))
@section('content')
<section class="section-space"><div class="container mx-auto px-4">
    <h1 class="text-3xl font-bold mb-8">نمونه‌کارها و پروژه‌ها</h1>
    <form method="get" action="{{ route('portfolio.advanced') }}" class="arman-card p-5 grid md:grid-cols-5 gap-3 mb-8">
        <input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="جستجو…" class="border rounded-lg px-3 py-2 text-gray-800">
        <select name="category" class="border rounded-lg px-3 py-2 text-gray-800"><option value="">همه دسته‌ها</option>@foreach($facets['categories'] as $c)<option value="{{ $c }}" @selected(($filters['category'] ?? '') === $c)>{{ $c }}</option>@endforeach</select>
        <select name="year" class="border rounded-lg px-3 py-2 text-gray-800"><option value="">همه سال‌ها</option>@foreach($facets['years'] as $y)<option value="{{ $y }}" @selected((string)($filters['year'] ?? '') === (string)$y)>{{ $y }}</option>@endforeach</select>
        <select name="tag" class="border rounded-lg px-3 py-2 text-gray-800"><option value="">همه برچسب‌ها</option>@foreach($facets['tags'] as $t)<option value="{{ $t }}" @selected(($filters['tag'] ?? '') === $t)>{{ $t }}</option>@endforeach</select>
        <button class="btn-primary text-white px-5 py-2 font-bold">فیلتر</button>
    </form>
    <div class="grid gap-6 md:grid-cols-3">
        @forelse($items as $item)
            <article class="arman-card card-{{ $settings['card_style'] ?? 'shadow' }} overflow-hidden">
                @if($item->cover)<img src="{{ $item->cover->url }}" alt="{{ $item->cover->alt ?: $item->title }}" class="w-full h-48 object-cover" loading="lazy">@endif
                <div class="p-5">
                    <h2 class="font-bold text-lg">{{ $item->title }}</h2>
                    @if($item->excerpt)<p class="opacity-70 text-sm leading-7 mt-2">{{ $item->excerpt }}</p>@endif
                    <p class="text-xs opacity-80 mt-3">{{ $item->meta['category'] ?? '' }} {{ $item->meta['year'] ?? '' }} {{ $item->meta['client'] ?? '' }}</p>
                    <a class="inline-block mt-4 font-bold hover-primary" href="{{ route('consultation.create', ['item' => $item->slug]) }}">درخواست مشاوره برای پروژه مشابه ←</a>
                </div>
            </article>
        @empty<p class="opacity-80">نمونه‌کاری با این فیلتر پیدا نشد.</p>@endforelse
    </div>
    <div class="mt-8">{{ $items->links() }}</div>
</div></section>
@endsection
