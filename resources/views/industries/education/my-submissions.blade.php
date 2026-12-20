@extends(\App\Support\Theme::layout())
@php $ft = \App\Services\Industries\FrontText::class; @endphp
@section('title', $ft::t('پاسخ‌های من', 'My submissions').' | '.($settings['site_name'] ?? ''))
@section('robots', 'noindex, nofollow')
@section('content')
<section class="section-space"><div class="container mx-auto px-4 max-w-3xl">
    <h1 class="text-3xl font-bold mb-8">{{ $ft::t('پاسخ‌های من', 'My submissions') }}</h1>
    @if($submissions->isEmpty())
        @include('industries.partials.empty-state', [
            'title' => $ft::t('هنوز پاسخی ارسال نکرده‌اید', 'No submissions yet'),
            'actionUrl' => url($ft::prefix().'/assignments'),
            'actionLabel' => $ft::t('مشاهده تکلیف‌ها', 'View assignments'),
        ])
    @else
        <ul class="grid gap-4">
            @foreach($submissions as $submission)
                <li class="arman-card p-5">
                    <p class="font-bold">{{ $submission->assignment?->title ?? '—' }}</p>
                    <p class="text-sm opacity-80 mt-1">{{ $submission->statusLabel() }} · {{ $ft::date($submission->submitted_at) }}
                        @if($submission->score !== null) · {{ $ft::t('نمره', 'Score') }}: {{ $ft::num($submission->score) }}@endif</p>
                    @if($submission->feedback)<p class="text-sm leading-7 mt-2">{{ $submission->feedback }}</p>@endif
                </li>
            @endforeach
        </ul>
        <nav class="mt-8" aria-label="{{ $ft::t('صفحه‌بندی', 'Pagination') }}">{{ $submissions->links() }}</nav>
    @endif
</div></section>
@endsection
