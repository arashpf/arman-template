@extends(\App\Support\Theme::layout())
@section('title', 'ورود')
@section('content')
<section class="py-16"><div class="container mx-auto px-4 max-w-md">
    <h1 class="text-3xl font-bold mb-8">ورود</h1>
    <form action="{{ route('account.login') }}" method="post" class="bg-white rounded-xl shadow-sm p-6 space-y-4">
        @csrf
        <label class="block text-sm" for="login-email">ایمیل *</label>
        <input id="login-email" type="email" name="email" required autocomplete="email" value="{{ old('email') }}" class="mt-1 w-full border rounded-lg px-3 py-2 text-gray-800">
        <label class="block text-sm" for="login-password">رمز عبور *</label>
        <input id="login-password" type="password" name="password" required autocomplete="current-password" class="mt-1 w-full border rounded-lg px-3 py-2 text-gray-800">
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" value="1"> مرا به خاطر بسپار</label>
        @if($errors->any())<p class="text-red-600 text-sm" role="alert">{{ $errors->first() }}</p>@endif
        <button class="btn-primary text-white px-6 py-3 rounded-lg w-full">ورود</button>
    </form>
    <p class="text-sm mt-4">حساب ندارید؟ <a href="{{ route('account.register') }}" class="text-primary">ثبت‌نام کنید</a></p>
</div></section>
@endsection
