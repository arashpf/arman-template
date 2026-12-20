@extends(\App\Support\Theme::layout())
@php $ft = \App\Services\Industries\FrontText::class; @endphp
@section('title', $ft::t('دوره‌های آموزشی', 'Courses').' | '.($settings['site_name'] ?? ''))
@section('meta_description', $ft::t('دوره‌های آموزشی آنلاین با سرفصل، مدرس و قیمت؛ همین حالا شروع کنید.', 'Online courses with syllabus, instructor and price.'))
@section('canonical', url($ft::prefix().'/courses'))
@section('json_ld')
{!! \App\Support\SchemaMarkup::script([
    '@context' => 'https://schema.org', '@type' => 'CollectionPage',
    'name' => $ft::t('دوره‌های آموزشی', 'Courses'), 'url' => url($ft::prefix().'/courses'),
]) !!}
@endsection
@section('content')
<section class="section-space"><div class="container mx-auto px-4">
    <h1 class="text-3xl font-bold mb-8">{{ $ft::t('دوره‌های آموزشی', 'Courses') }}</h1>
    <div class="grid gap-6 md:grid-cols-3">
        @forelse($courses as $course)
            <article class="arman-card card-{{ $settings['card_style'] ?? 'shadow' }} p-5">
                <h2 class="font-bold text-lg"><a href="{{ route('courses.show', $course->slug) }}" class="hover-primary">{{ $course->title }}</a></h2>
                @if($course->excerpt)<p class="opacity-80 text-sm leading-7 mt-2">{{ $course->excerpt }}</p>@endif
                <p class="text-sm mt-4 opacity-80">{{ $course->lessons_count }} درس · {{ \App\Models\Course::LEVELS[$course->level] ?? $course->level }}@if($course->instructor) · مدرس: {{ $course->instructor }}@endif</p>
                <p class="font-bold mt-2">{{ $ft::money((int) $course->price) }}</p>
            </article>
        @empty
            <div class="md:col-span-3">
            @include('industries.partials.empty-state', [
                'title' => $ft::t('هنوز دوره‌ای منتشر نشده است', 'No courses published yet'),
                'text' => $ft::t('به‌زودی دوره‌های جدید اضافه می‌شوند.', 'New courses are coming soon.'),
                'actionUrl' => url($ft::prefix().'/learning-paths'),
                'actionLabel' => $ft::t('مسیرهای یادگیری', 'Learning paths'),
            ])
            </div>
        @endforelse
    </div>
    <nav class="mt-8" aria-label="{{ $ft::t('صفحه‌بندی', 'Pagination') }}">{{ $courses->links() }}</nav>
</div></section>
@endsection
