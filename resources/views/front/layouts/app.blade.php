<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ \App\Models\Setting::get('meta_title', \App\Models\Setting::get('site_name')) }}</title>
    <meta name="description" content="{{ \App\Models\Setting::get('meta_description') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-50 text-gray-800">
    <header class="bg-white shadow-sm">
        <div class="container mx-auto px-4 py-4 flex items-center justify-between">
            <a href="{{ url('/') }}" class="text-xl font-bold">
                {{ \App\Models\Setting::get('site_name') }}
            </a>
            <nav class="flex gap-4 text-sm">
                <a href="#about">درباره ما</a>
                <a href="#contact">تماس با ما</a>
                <a href="{{ route('articles.index') }}">مقالات</a>
                 <a href="{{ route('products.index') }}">محصولات</a>
            </nav>
        </div>
    </header>

    <main>
        @yield('content')
    </main>

    <footer class="bg-gray-800 text-gray-200 mt-16 py-8 text-sm">
        <div class="container mx-auto px-4 text-center">
            {{ \App\Models\Setting::get('site_name') }} —
            تلفن: {{ \App\Models\Setting::get('phone') }} —
            آدرس: {{ \App\Models\Setting::get('address') }}
        </div>
    </footer>
</body>
</html>