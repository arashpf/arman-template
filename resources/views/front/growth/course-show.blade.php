@extends(\App\Support\Theme::layout())
@php $ft = \App\Services\Industries\FrontText::class; @endphp
@section('title', $course->title.' | '.($settings['site_name'] ?? ''))
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags($course->excerpt ?? $course->description ?? ''), 160))
@section('canonical', url($ft::prefix().'/courses/'.$course->slug))
@section('json_ld')
{!! \App\Support\SchemaMarkup::script(array_filter([
    '@context' => 'https://schema.org', '@type' => 'Course',
    'name' => $course->title,
    'description' => \Illuminate\Support\Str::limit(strip_tags($course->excerpt ?? $course->description ?? ''), 300) ?: null,
    'url' => url($ft::prefix().'/courses/'.$course->slug),
    'provider' => ['@type' => 'Organization', 'name' => $settings['site_name'] ?? config('app.name')],
    'offers' => ['@type' => 'Offer', 'priceCurrency' => 'IRR', 'price' => (int) $course->price * 10],
], fn ($v) => filled($v))) !!}
@endsection
@section('content')
<section class="section-space"><div class="container mx-auto px-4 max-w-3xl">
    @include('industries.partials.form-errors')
    <h1 class="text-3xl font-bold mb-3">{{ $course->title }}</h1>
    <p class="opacity-80 text-sm mb-6">{{ \App\Models\Course::LEVELS[$course->level] ?? $course->level }}@if($course->instructor) · مدرس: {{ $course->instructor }}@endif · {{ $ft::money((int) $course->price) }}</p>
    @if($course->description)<div class="leading-8 mb-8">{!! nl2br(e($course->description)) !!}</div>@endif
    <h2 class="font-bold text-xl mb-4">سرفصل‌ها</h2>
    <ol class="grid gap-2 mb-10">
        @forelse($course->lessons as $lesson)
            <li class="arman-card p-4 flex justify-between gap-4"><span>{{ $loop->iteration }}. {{ $lesson->title }}@if($lesson->hasQuiz()) <span class="text-xs opacity-80">(آزمون دارد)</span>@endif</span>@if($lesson->duration_minutes)<span class="text-sm opacity-80">{{ $ft::num($lesson->duration_minutes) }} {{ $ft::t('دقیقه', 'min') }}</span>@endif</li>
        @empty<li class="opacity-80">{{ $ft::t('سرفصلی ثبت نشده است.', 'No lessons yet.') }}</li>@endforelse
    </ol>
    <form action="{{ route('courses.enroll', $course->slug) }}" method="post" class="arman-card p-6 grid md:grid-cols-2 gap-4">
        @csrf
        @include('industries.partials.honeypot')
        <h2 class="font-bold text-lg md:col-span-2">ثبت‌نام در دوره</h2>
        <label class="text-sm" for="enroll-name">{{ $ft::t('نام', 'Name') }} *<input id="enroll-name" name="name" required value="{{ old('name') }}" autocomplete="name" class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800"></label>
        <label class="text-sm" for="enroll-email">{{ $ft::t('ایمیل', 'Email') }} *<input id="enroll-email" type="email" name="email" required value="{{ old('email') }}" autocomplete="email" dir="ltr" class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800 text-left"></label>
        <label class="text-sm md:col-span-2" for="enroll-phone">{{ $ft::t('شماره تماس', 'Phone') }}<input id="enroll-phone" name="phone" value="{{ old('phone') }}" autocomplete="tel" inputmode="tel" dir="ltr" class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800 text-left"></label>
        @if($course->price > 0)
            <label class="text-sm md:col-span-2">روش پرداخت
                <select name="payment_method" class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800">
                    <option value="zibal">پرداخت آنلاین (درگاه)</option>
                    <option value="offline">واریز و ارسال رسید</option>
                </select>
            </label>
            <p class="text-xs opacity-80 md:col-span-2">دسترسی دوره فقط پس از پرداخت موفق فعال می‌شود.</p>
        @endif
        <button class="btn-primary text-white px-6 py-3 font-bold md:col-span-2">{{ $course->price > 0 ? 'پرداخت و ثبت‌نام' : 'ثبت‌نام و شروع یادگیری' }}</button>
    </form>
</div></section>
@endsection
