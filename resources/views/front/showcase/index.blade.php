@extends(\App\Support\Theme::layout())
@section('title', $sectionTitle.' | '.($settings['site_name'] ?? ''))
@section('content')
<section class="section-space"><div class="container mx-auto px-4">
    <h1 class="text-3xl font-bold mb-8">{{ $sectionTitle }}</h1>
    <div class="grid gap-6 md:grid-cols-3">
        @forelse($items as $item)
            <article class="arman-card card-{{ $settings['card_style'] ?? 'shadow' }} overflow-hidden">
                @if($item->cover)<a href="{{ route('showcase.show', [$section,$item->slug]) }}"><img src="{{ $item->cover->url }}" alt="{{ $item->cover->alt ?: $item->title }}" class="w-full h-48 object-cover" loading="lazy"></a>@endif
                <div class="p-5">
                    <h2 class="font-bold text-lg"><a href="{{ route('showcase.show', [$section,$item->slug]) }}" class="hover-primary">{{ $item->title }}</a></h2>
                    @if($item->excerpt)<p class="opacity-70 text-sm leading-7 mt-2">{{ $item->excerpt }}</p>@endif
                </div>
            </article>
        @empty
            <div class="md:col-span-3">@include('industries.partials.empty-state', [
                'title' => 'هنوز موردی منتشر نشده است',
                'text' => 'این بخش به‌زودی کامل می‌شود؛ برای اطلاعات بیشتر با ما تماس بگیرید.',
                'actionUrl' => route('contact.create'),
                'actionLabel' => 'تماس با ما',
            ])</div>
        @endforelse
    </div>
    <div class="mt-8">{{ $items->links() }}</div>
</div></section>
@endsection
