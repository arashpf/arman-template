@extends(\App\Support\Theme::layout())
@section('title', 'ثبت‌نام')
@section('content')
<section class="py-16"><div class="container mx-auto px-4 max-w-md">
    <h1 class="text-3xl font-bold mb-8">ثبت‌نام</h1>
    <form action="{{ route('account.register') }}" method="post" class="bg-white rounded-xl shadow-sm p-6 space-y-4">
        @csrf
        <input type="text" name="website" class="hidden" tabindex="-1" autocomplete="off">
        <label class="block text-sm" for="register-name">نام *</label>
        <input id="register-name" name="name" required autocomplete="name" value="{{ old('name') }}" class="mt-1 w-full border rounded-lg px-3 py-2 text-gray-800">
        <label class="block text-sm" for="register-email">ایمیل *</label>
        <input id="register-email" type="email" name="email" required autocomplete="email" value="{{ old('email') }}" class="mt-1 w-full border rounded-lg px-3 py-2 text-gray-800">
        <label class="block text-sm" for="register-phone">تلفن</label>
        <input id="register-phone" name="phone" autocomplete="tel" inputmode="tel" value="{{ old('phone') }}" class="mt-1 w-full border rounded-lg px-3 py-2 text-gray-800">
        <label class="block text-sm" for="register-password">رمز عبور *</label>
        <input id="register-password" type="password" name="password" required autocomplete="new-password" class="mt-1 w-full border rounded-lg px-3 py-2 text-gray-800">
        <label class="block text-sm" for="register-password-confirmation">تکرار رمز عبور *</label>
        <input id="register-password-confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="mt-1 w-full border rounded-lg px-3 py-2 text-gray-800">
        @if($errors->any())<p class="text-red-600 text-sm" role="alert">{{ $errors->first() }}</p>@endif
        <button class="btn-primary text-white px-6 py-3 rounded-lg w-full">ساخت حساب</button>
    </form>
    <p class="text-sm mt-4">حساب دارید؟ <a href="{{ route('account.login') }}" class="text-primary">وارد شوید</a></p>
</div></section>
@endsection
