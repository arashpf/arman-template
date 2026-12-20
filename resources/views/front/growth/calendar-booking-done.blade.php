@extends(\App\Support\Theme::layout())
@section('title', 'رزرو شما')
@section('content')
<section class="section-space"><div class="container mx-auto px-4 max-w-2xl">
    <h1 class="text-3xl font-bold mb-4">رزرو شما</h1>
    <div class="arman-card p-6 grid gap-2 leading-8">
        <p>خدمت: <b>{{ $booking->service?->title }}</b>@if($booking->provider) — {{ $booking->provider->name }}@endif</p>
        <p>تاریخ: {{ optional($booking->date)->format('Y/m/d') }} · ساعت <span dir="ltr">{{ $booking->start_time }}–{{ $booking->end_time }}</span></p>
        <p>وضعیت: <b>{{ $booking->statusLabel() }}</b></p>
        @unless(in_array($booking->status, ['cancelled','done']))
            <form action="{{ route('calendar-booking.cancel', $booking->cancel_token) }}" method="post" class="mt-4">
                @csrf<button class="btn-outline px-5 py-2 font-bold text-red-700">لغو این رزرو</button>
            </form>
        @endunless
    </div>
</div></section>
@endsection
