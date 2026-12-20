@extends(\App\Support\Theme::layout())
@section('title', 'درخواست نوبت / رزرو | '.($settings['site_name'] ?? ''))
@section('content')
<section class="section-space"><div class="container mx-auto px-4 max-w-2xl">
    <h1 class="text-3xl font-bold mb-3">درخواست نوبت / رزرو</h1>
    <p class="opacity-70 mb-8">فرم را پر کنید؛ برای هماهنگی نهایی با شما تماس می‌گیریم.</p>
    <form action="{{ route('booking.store') }}" method="post" class="arman-card card-{{ $settings['card_style'] ?? 'shadow' }} p-6 grid md:grid-cols-2 gap-4">
        @csrf<input type="text" name="website" class="hidden" tabindex="-1" autocomplete="off">
        <label class="text-sm">نام *<input name="name" required value="{{ old('name') }}" class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800"></label>
        <label class="text-sm">شماره تماس *<input name="phone" required value="{{ old('phone') }}" class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800"></label>
        <label class="text-sm">ایمیل<input type="email" name="email" value="{{ old('email') }}" class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800"></label>
        <label class="text-sm">خدمت / موضوع<input name="service" value="{{ old('service') }}" class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800"></label>
        <label class="text-sm">تاریخ ترجیحی<input type="date" name="preferred_date" value="{{ old('preferred_date') }}" class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800"></label>
        <label class="text-sm">ساعت ترجیحی<input name="preferred_time" value="{{ old('preferred_time') }}" placeholder="مثلاً ۱۰ صبح" class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800"></label>
        <label class="text-sm">تعداد نفرات<input type="number" name="guests" min="1" value="{{ old('guests') }}" class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800"></label>
        <label class="text-sm md:col-span-2">توضیحات<textarea name="message" rows="4" class="border rounded-lg px-3 py-2 w-full mt-1 text-gray-800">{{ old('message') }}</textarea></label>
        <button class="btn-primary text-white px-6 py-3 font-bold md:col-span-2">ثبت درخواست</button>
    </form>
</div></section>
@endsection
