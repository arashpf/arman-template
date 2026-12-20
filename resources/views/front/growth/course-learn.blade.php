@extends(\App\Support\Theme::layout())
@section('title', 'دوره من: '.$course->title)
@section('content')
<section class="section-space"><div class="container mx-auto px-4 max-w-3xl">
    <h1 class="text-3xl font-bold mb-3">{{ $course->title }}</h1>
    <p class="opacity-80 mb-2">سلام {{ $enrollment->name }}؛ پیشرفت شما: {{ $enrollment->progress_percent }}٪</p>
    <div class="h-3 rounded-full bg-black/10 overflow-hidden mb-8"><div class="h-full bg-green-500" style="width: {{ $enrollment->progress_percent }}%"></div></div>
    @if($enrollment->completed_at)
        <p class="bg-green-50 border border-green-200 text-green-800 rounded-lg px-4 py-3 mb-8">دوره را کامل کردید. <a class="font-bold underline" href="{{ route('courses.certificate', $enrollment->access_token) }}">مشاهده و چاپ گواهی</a></p>
    @endif
    <ol class="grid gap-2">
        @foreach($course->lessons as $lesson)
            <li class="arman-card p-4 flex items-center justify-between gap-4">
                <a class="hover-primary font-medium" href="{{ route('courses.lesson', [$enrollment->access_token, $lesson->id]) }}">{{ $loop->iteration }}. {{ $lesson->title }}</a>
                <span class="text-sm">{{ $enrollment->hasCompleted($lesson->id) ? '✓ تکمیل‌شده' : '—' }}</span>
            </li>
        @endforeach
    </ol>
</div></section>
@endsection
