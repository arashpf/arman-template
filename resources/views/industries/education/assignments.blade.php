@extends(\App\Support\Theme::layout())
@php $ft = \App\Services\Industries\FrontText::class; @endphp
@section('title', $ft::t('تکلیف‌ها', 'Assignments').' | '.($settings['site_name'] ?? ''))
@section('meta_description', $ft::t('تکلیف‌های فعال دوره‌ها و مهلت ارسال پاسخ.', 'Open course assignments and submission deadlines.'))
@section('canonical', url($ft::prefix().'/assignments'))
@section('content')
<section class="section-space"><div class="container mx-auto px-4 max-w-3xl">
    <h1 class="text-3xl font-bold mb-8">{{ $ft::t('تکلیف‌ها', 'Assignments') }}</h1>
    @include('industries.partials.form-errors')
    @if($assignments->isEmpty())
        @include('industries.partials.empty-state', [
            'title' => $ft::t('تکلیف فعالی نیست', 'No assignments right now'),
            'text' => $ft::t('وقتی تکلیف جدیدی منتشر شود همین‌جا می‌بینید.', 'New assignments will appear here.'),
            'actionUrl' => url($ft::prefix().'/learning-paths'),
            'actionLabel' => $ft::t('مسیرهای یادگیری', 'Learning paths'),
        ])
    @else
        <div class="grid gap-6">
            @foreach($assignments as $assignment)
                <article class="arman-card card-{{ $settings['card_style'] ?? 'shadow' }} p-5">
                    <h2 class="font-bold text-lg">{{ $assignment->title }}</h2>
                    <p class="text-sm opacity-80 mt-2">
                        @if($assignment->due_at){{ $ft::t('مهلت ارسال', 'Due') }}: {{ $ft::date($assignment->due_at) }} · @endif
                        {{ $ft::t('حداکثر نمره', 'Max score') }}: {{ $ft::num($assignment->max_score) }} ·
                        {{ $assignment->isOpen() ? $ft::t('باز است', 'Open') : $ft::t('بسته شده', 'Closed') }}
                    </p>
                    @auth
                        @if($assignment->isOpen())
                            <form method="post" enctype="multipart/form-data"
                                  action="{{ route('v7.learning.submit', $assignment->id) }}" class="grid gap-3 mt-4 text-sm">
                                @csrf
                                <label>{{ $ft::t('پاسخ شما', 'Your answer') }}
                                    <textarea name="body" rows="4" maxlength="20000"
                                              class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800">{{ old('body') }}</textarea>
                                </label>
                                <label>{{ $ft::t('فایل پیوست (اختیاری، حداکثر ۱۰ مگابایت)', 'Attachment (optional, max 10 MB)') }}
                                    <input type="file" name="file" accept=".pdf,.zip,.doc,.docx,.txt,.png,.jpg"
                                           class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800">
                                </label>
                                <button type="submit" class="btn-primary text-white px-5 py-2 font-bold justify-self-start">{{ $ft::t('ارسال پاسخ', 'Submit') }}</button>
                            </form>
                        @endif
                    @else
                        <p class="text-sm mt-4">{{ $ft::t('برای ارسال پاسخ وارد حساب شوید.', 'Sign in to submit your answer.') }}
                            <a href="{{ route('account.login') }}" class="text-primary font-bold">{{ $ft::t('ورود', 'Sign in') }}</a></p>
                    @endauth
                </article>
            @endforeach
        </div>
    @endif
</div></section>
@endsection
