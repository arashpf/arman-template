@extends(\App\Support\Theme::layout())
@section('title', 'تماس با ما | '.($settings['site_name'] ?? ''))
@section('content')
<section class="py-16"><div class="container mx-auto px-4 max-w-2xl">
    <h1 class="text-3xl font-bold mb-4">تماس با ما</h1>
    <div class="text-sm text-gray-600 space-y-1 mb-8">
        @if(!empty($settings['phone']))<p>تلفن: {{ \App\Support\Persian::digits($settings['phone']) }}</p>@endif
        @if(!empty($settings['email']))<p>ایمیل: {{ $settings['email'] }}</p>@endif
        @if(!empty($settings['address']))<p>آدرس: {{ $settings['address'] }}</p>@endif
    </div>
    @if(session('success'))<div class="bg-green-50 border border-green-200 text-green-800 rounded-lg p-4 mb-6">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="bg-red-50 border border-red-200 text-red-800 rounded-lg p-4 mb-6"><ul class="list-disc pr-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <form action="{{ route('contact.store') }}" method="post" class="bg-white rounded-lg shadow-sm p-6 space-y-4">
        @csrf
        <div class="hidden" aria-hidden="true"><label>وب‌سایت<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
        <div class="grid md:grid-cols-2 gap-4">
            <label class="block">نام *<input name="name" value="{{ old('name') }}" required class="mt-1 w-full border rounded-lg px-3 py-2"></label>
            <label class="block">تلفن<input name="phone" value="{{ old('phone') }}" class="mt-1 w-full border rounded-lg px-3 py-2"></label>
            <label class="block">ایمیل<input type="email" name="email" value="{{ old('email') }}" class="mt-1 w-full border rounded-lg px-3 py-2"></label>
            <label class="block">موضوع<input name="subject" value="{{ old('subject') }}" class="mt-1 w-full border rounded-lg px-3 py-2"></label>
        </div>
        <label class="block">متن پیام *<textarea name="message" required rows="6" class="mt-1 w-full border rounded-lg px-3 py-2">{{ old('message') }}</textarea></label>
        <button class="btn-primary text-white px-6 py-3 rounded-lg">ارسال پیام</button>
    </form>
</div></section>
{!! \App\Support\CustomCode::render(\App\Models\Setting::get('contact_custom_code', '')) !!}
@endsection
