<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>نصب آرمان (PHP-Press)</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/rastikerdar/vazirmatn@v33.003/Vazirmatn-font-face.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-50 text-gray-800">
<main class="container mx-auto px-4 py-16 max-w-2xl">
    <h1 class="text-3xl font-bold mb-2">نصب آرمان</h1>
    <p class="text-gray-500 mb-8">مادر ساخت سایت شما؛ چند قدم ساده تا پنل مدیریت.</p>

    <section class="bg-white rounded-xl shadow-sm p-6 mb-6">
        <h2 class="font-bold mb-4">۱) بررسی پیش‌نیازها</h2>
        <ul class="space-y-2 text-sm">
            @foreach($checks as $label => $ok)
                <li class="flex justify-between"><span>{{ $label }}</span>
                    <strong class="{{ $ok ? 'text-green-700' : 'text-red-600' }}">{{ $ok ? '✓' : '✗' }}</strong></li>
            @endforeach
        </ul>
        <p class="text-xs text-gray-500 mt-4">دیتابیس پیش‌فرض SQLite است؛ برای MySQL مقادیر DB_* را قبل از نصب در .env تنظیم کنید. فایل .env موجود هرگز بازنویسی نمی‌شود.</p>
    </section>

    <form action="{{ route('install.store') }}" method="post" class="bg-white rounded-xl shadow-sm p-6 space-y-4">
        @csrf
        <h2 class="font-bold">۲) سایت و مدیر</h2>
        <label class="block text-sm">نام سایت *
            <input name="site_name" required value="{{ old('site_name') }}" class="mt-1 w-full border rounded-lg px-3 py-2">
        </label>
        <div class="grid md:grid-cols-2 gap-4">
            <label class="block text-sm">نام مدیر *
                <input name="admin_name" required value="{{ old('admin_name') }}" class="mt-1 w-full border rounded-lg px-3 py-2">
            </label>
            <label class="block text-sm">ایمیل مدیر *
                <input type="email" name="admin_email" required value="{{ old('admin_email') }}" class="mt-1 w-full border rounded-lg px-3 py-2">
            </label>
            <label class="block text-sm">رمز مدیر * (حداقل ۱۰ نویسه)
                <input type="password" name="admin_password" required class="mt-1 w-full border rounded-lg px-3 py-2">
            </label>
            <label class="block text-sm">تکرار رمز *
                <input type="password" name="admin_password_confirmation" required class="mt-1 w-full border rounded-lg px-3 py-2">
            </label>
        </div>
        <label class="block text-sm">محتوای نمونه
            <select name="demo_kit" class="mt-1 w-full border rounded-lg px-3 py-2">
                <option value="none">بدون محتوای نمونه</option>
                <option value="corporate" @selected(old('demo_kit') === 'corporate')>سایت شرکتی</option>
                <option value="shop" @selected(old('demo_kit') === 'shop')>فروشگاه</option>
            </select>
        </label>
        @if($errors->any())<p class="text-red-600 text-sm">{{ $errors->first() }}</p>@endif
        <button class="bg-blue-600 text-white px-6 py-3 rounded-lg w-full font-bold">نصب آرمان</button>
        <p class="text-xs text-gray-500">بعد از نصب، این صفحه برای همیشه قفل می‌شود.</p>
    </form>
</main>
</body>
</html>
