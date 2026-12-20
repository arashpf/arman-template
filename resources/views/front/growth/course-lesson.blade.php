@extends(\App\Support\Theme::layout())
@section('title', $lesson->title)
@section('content')
<section class="section-space"><div class="container mx-auto px-4 max-w-3xl">
    @if(session('error'))<p class="bg-red-50 border border-red-200 text-red-800 rounded-lg px-4 py-3 text-sm mb-6">{{ session('error') }}</p>@endif
    @if($errors->any())<p class="bg-red-50 border border-red-200 text-red-800 rounded-lg px-4 py-3 text-sm mb-6">{{ $errors->first() }}</p>@endif
    <a class="text-sm opacity-70" href="{{ route('courses.learn', $enrollment->access_token) }}">← بازگشت به فهرست درس‌ها</a>
    <h1 class="text-3xl font-bold my-4">{{ $lesson->title }}</h1>
    @if($lesson->video_url)<p class="mb-6"><a class="btn-outline px-5 py-2 inline-block" href="{{ $lesson->video_url }}" target="_blank" rel="noopener">مشاهده ویدیوی درس</a></p>@endif
    @if($lesson->body)<div class="leading-8 mb-10">{!! nl2br(e($lesson->body)) !!}</div>@endif
    @if($quiz)
        <form action="{{ route('courses.quiz', [$enrollment->access_token, $lesson->id]) }}" method="post" class="arman-card p-6 grid gap-6 mb-6">
            @csrf
            <h2 class="font-bold text-lg">آزمون درس @if($passed)<span class="text-green-600 text-sm">(قبول شده‌اید ✓)</span>@endif</h2>
            @foreach($quiz as $i => $q)
                <fieldset>
                    <legend class="font-medium mb-2">{{ $loop->iteration }}. {{ $q['question'] }}</legend>
                    @foreach($q['options'] as $j => $option)
                        <label class="flex items-center gap-2 py-1 text-sm"><input type="radio" name="answers[{{ $i }}]" value="{{ $j }}" required> {{ $option }}</label>
                    @endforeach
                </fieldset>
            @endforeach
            <button class="btn-primary text-white px-6 py-3 font-bold">ثبت پاسخ‌ها</button>
        </form>
    @endif
    @unless($enrollment->hasCompleted($lesson->id))
        <form action="{{ route('courses.complete', [$enrollment->access_token, $lesson->id]) }}" method="post">
            @csrf<button class="btn-outline px-6 py-3 font-bold">علامت‌گذاری به‌عنوان تکمیل‌شده</button>
        </form>
    @endunless
</div></section>
@endsection
