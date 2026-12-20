@extends(\App\Support\Theme::layout())
@php
    $ft = \App\Services\Industries\FrontText::class;
    $canonical = url($ft::prefix().'/learning-paths/'.$path->slug);
    $description = \Illuminate\Support\Str::limit(strip_tags($path->description ?? ''), 160);
    $crumbs = [
        ['name' => $ft::t('خانه', 'Home'), 'url' => url($ft::prefix().'/')],
        ['name' => $ft::t('مسیرهای یادگیری', 'Learning paths'), 'url' => url($ft::prefix().'/learning-paths')],
        ['name' => $path->title],
    ];
    $jsonLd = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'Course',
        'name' => $path->title,
        'description' => $description ?: null,
        'url' => $canonical,
        'provider' => ['@type' => 'Organization', 'name' => $settings['site_name'] ?? config('app.name')],
        'hasCourseInstance' => $courses->map(fn ($c) => [
            '@type' => 'CourseInstance', 'name' => $c->title,
            'url' => url('/courses/'.$c->slug),
        ])->all(),
    ], fn ($v) => filled($v));
@endphp
@section('title', $path->title.' | '.($settings['site_name'] ?? ''))
@section('meta_description', $description)
@section('canonical', $canonical)
@section('json_ld')
{!! \App\Support\SchemaMarkup::scripts($jsonLd, \App\Support\SchemaMarkup::breadcrumb($crumbs)) !!}
@endsection
@section('content')
<section class="section-space"><div class="container mx-auto px-4 max-w-3xl">
    @include('industries.partials.breadcrumbs', ['crumbs' => $crumbs])
    <h1 class="text-3xl font-bold leading-tight mb-3">{{ $path->title }}</h1>
    <p class="opacity-80 mb-6">{{ \App\Models\Course::LEVELS[$path->level] ?? $path->level }} ·
        {{ $ft::num($courses->count()) }} {{ $ft::t('دوره', 'courses') }}</p>
    @if($path->description)<div class="leading-8 whitespace-pre-line mb-10">{{ $path->description }}</div>@endif

    @if($courses->isEmpty())
        @include('industries.partials.empty-state', [
            'title' => $ft::t('دوره‌های این مسیر به‌زودی اضافه می‌شوند', 'Courses for this path are coming soon'),
            'text' => $ft::t('در این فاصله دوره‌های دیگر را ببینید.', 'Meanwhile, browse other courses.'),
            'actionUrl' => url('/courses'),
            'actionLabel' => $ft::t('مشاهده دوره‌ها', 'Browse courses'),
        ])
    @else
        <ol class="grid gap-4" aria-label="{{ $ft::t('دوره‌های مسیر به ترتیب', 'Path courses in order') }}">
            @foreach($courses as $course)
                <li class="arman-card card-{{ $settings['card_style'] ?? 'shadow' }} p-5 flex flex-wrap items-center gap-4">
                    <span class="btn-primary text-white rounded-full w-9 h-9 inline-flex items-center justify-center font-bold shrink-0" aria-hidden="true">{{ $ft::num($loop->iteration) }}</span>
                    <div class="flex-1 min-w-48">
                        <h2 class="font-bold"><a href="{{ url('/courses/'.$course->slug) }}" class="hover-primary">{{ $course->title }}</a></h2>
                        @if($course->excerpt)<p class="text-sm opacity-80 leading-7 mt-1">{{ $course->excerpt }}</p>@endif
                    </div>
                    <p class="font-bold">{{ $ft::money((int) $course->price) }}</p>
                </li>
            @endforeach
        </ol>
    @endif
</div></section>
@endsection
