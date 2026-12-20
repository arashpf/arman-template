@extends(\App\Support\Theme::layout())
@php
    $ft = \App\Services\Industries\FrontText::class;
    $canonical = url($ft::prefix().'/learning-paths');
    $crumbs = [
        ['name' => $ft::t('خانه', 'Home'), 'url' => url($ft::prefix().'/')],
        ['name' => $ft::t('مسیرهای یادگیری', 'Learning paths')],
    ];
@endphp
@section('title', $ft::t('مسیرهای یادگیری و دوره‌ها', 'Learning paths & courses').' | '.($settings['site_name'] ?? ''))
@section('meta_description', $ft::t('مسیرهای یادگیری گام‌به‌گام و دوره‌های آموزشی؛ از کجا شروع کنید و قدم بعدی چیست.', 'Step-by-step learning paths and courses: where to start and what comes next.'))
@section('canonical', $canonical)
@section('json_ld')
{!! \App\Support\SchemaMarkup::scripts(
    ['@context' => 'https://schema.org', '@type' => 'CollectionPage',
     'name' => $ft::t('مسیرهای یادگیری', 'Learning paths'), 'url' => $canonical],
    \App\Support\SchemaMarkup::breadcrumb($crumbs),
) !!}
@endsection
@section('content')
<section class="section-space"><div class="container mx-auto px-4">
    @include('industries.partials.breadcrumbs', ['crumbs' => $crumbs])
    <h1 class="text-3xl font-bold mb-2">{{ $ft::t('مسیرهای یادگیری', 'Learning paths') }}</h1>
    <p class="opacity-80 mb-8">{{ $ft::t('هر مسیر، دوره‌ها را به ترتیب درست کنار هم چیده است.', 'Each path puts courses in the right order.') }}</p>

    @if($paths->isEmpty())
        @include('industries.partials.empty-state', [
            'title' => $ft::t('هنوز مسیری منتشر نشده است', 'No learning paths published yet'),
            'text' => $ft::t('دوره‌های تکی را ببینید یا بعداً سر بزنید.', 'Browse individual courses or check back later.'),
            'actionUrl' => url('/courses'),
            'actionLabel' => $ft::t('مشاهده دوره‌ها', 'Browse courses'),
        ])
    @else
        <div class="grid gap-6 md:grid-cols-3 mb-14">
            @foreach($paths as $path)
                <article class="arman-card card-{{ $settings['card_style'] ?? 'shadow' }} p-5 flex flex-col gap-2">
                    <h2 class="font-bold text-lg leading-7">
                        <a href="{{ url($ft::prefix().'/learning-paths/'.$path->slug) }}" class="hover-primary">{{ $path->title }}</a>
                    </h2>
                    @if($path->description)<p class="text-sm opacity-80 leading-7">{{ \Illuminate\Support\Str::limit(strip_tags($path->description), 140) }}</p>@endif
                    <p class="text-sm opacity-80 mt-auto pt-2">
                        {{ \App\Models\Course::LEVELS[$path->level] ?? $path->level }} ·
                        {{ $ft::num($path->courses()->count()) }} {{ $ft::t('دوره', 'courses') }}
                    </p>
                </article>
            @endforeach
        </div>
    @endif

    @if($courses->isNotEmpty())
        <h2 class="text-2xl font-bold mb-6">{{ $ft::t('دوره‌های آموزشی', 'Courses') }}</h2>
        <div class="grid gap-6 md:grid-cols-3">
            @foreach($courses as $course)
                <article class="arman-card card-{{ $settings['card_style'] ?? 'shadow' }} p-5">
                    <h3 class="font-bold"><a href="{{ url('/courses/'.$course->slug) }}" class="hover-primary">{{ $course->title }}</a></h3>
                    @if($course->excerpt)<p class="text-sm opacity-80 leading-7 mt-2">{{ $course->excerpt }}</p>@endif
                    <p class="text-sm mt-3 opacity-80">{{ $ft::num($course->lessons_count ?? 0) }} {{ $ft::t('درس', 'lessons') }}
                        @if($course->instructor) · {{ $ft::t('مدرس', 'Instructor') }}: {{ $course->instructor }}@endif</p>
                    <p class="font-bold mt-2">{{ $ft::money((int) $course->price) }}</p>
                </article>
            @endforeach
        </div>
        <p class="mt-8"><a href="{{ url('/courses') }}" class="btn-outline px-5 py-2 inline-block text-sm font-bold">{{ $ft::t('همه دوره‌ها', 'All courses') }}</a></p>
    @endif
</div></section>
@endsection
