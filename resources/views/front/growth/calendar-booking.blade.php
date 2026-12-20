@extends(\App\Support\Theme::layout())
@section('title', 'رزرو آنلاین | '.($settings['site_name'] ?? ''))
@section('content')
<section class="section-space"><div class="container mx-auto px-4 max-w-3xl">
    @if(session('error'))<p class="bg-red-50 border border-red-200 text-red-800 rounded-lg px-4 py-3 text-sm mb-6">{{ session('error') }}</p>@endif
    @if($errors->any())<p class="bg-red-50 border border-red-200 text-red-800 rounded-lg px-4 py-3 text-sm mb-6">{{ $errors->first() }}</p>@endif
    <h1 class="text-3xl font-bold mb-8">رزرو آنلاین</h1>
    <form method="get" action="{{ route('calendar-booking.index') }}" class="arman-card p-6 grid md:grid-cols-3 gap-4 mb-6">
        <label class="text-sm">خدمت
            <select name="service" class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800">
                @foreach($services as $s)<option value="{{ $s->id }}" @selected($service && $s->id === $service->id)>{{ $s->title }}@if($s->provider) — {{ $s->provider->name }}@endif</option>@endforeach
            </select>
        </label>
        <label class="text-sm">تاریخ
            <select name="date" class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800">
                @foreach($days as $d)<option value="{{ $d }}" @selected($d === $date)>{{ $d }}</option>@endforeach
            </select>
        </label>
        <button class="btn-outline px-5 py-2 font-bold self-end">نمایش بازه‌های خالی</button>
    </form>
    @if($service)
        <p class="opacity-80 text-sm mb-4">{{ $service->title }} · {{ $service->duration_minutes }} دقیقه@if($service->price) · {{ number_format($service->price) }} تومان@endif</p>
        @if($slots)
            <form action="{{ route('calendar-booking.store') }}" method="post" class="arman-card p-6 grid md:grid-cols-2 gap-4">
                @csrf<input type="text" name="website" class="hidden" tabindex="-1" autocomplete="off">
                <input type="hidden" name="booking_service_id" value="{{ $service->id }}">
                <input type="hidden" name="date" value="{{ $date }}">
                <fieldset class="md:col-span-2">
                    <legend class="font-bold mb-3">بازه زمانی خالی را انتخاب کنید</legend>
                    <div class="flex flex-wrap gap-2">
                        @foreach($slots as $slot)
                            <label class="border rounded-lg px-4 py-2 cursor-pointer text-sm"><input type="radio" name="start_time" value="{{ $slot['start'] }}" required> <span dir="ltr">{{ $slot['start'] }}–{{ $slot['end'] }}</span>@if($slot['remaining'] > 1) <span class="opacity-80">({{ $slot['remaining'] }} جا)</span>@endif</label>
                        @endforeach
                    </div>
                </fieldset>
                <label class="text-sm">نام *<input name="name" required value="{{ old('name') }}" class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800"></label>
                <label class="text-sm">شماره تماس *<input name="phone" required value="{{ old('phone') }}" class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800"></label>
                <label class="text-sm">ایمیل<input type="email" name="email" value="{{ old('email') }}" class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800"></label>
                <label class="text-sm">توضیح<input name="note" value="{{ old('note') }}" class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800"></label>
                <button class="btn-primary text-white px-6 py-3 font-bold md:col-span-2">ثبت رزرو</button>
            </form>
        @else
            <p class="opacity-70">در این تاریخ بازه خالی‌ای نیست؛ روز دیگری را انتخاب کنید.</p>
        @endif
    @else
        <p class="opacity-70">خدمتی برای رزرو فعال نیست.</p>
    @endif
</div></section>
@endsection
