@extends('front.layouts.app')

@section('content')
    {{-- Hero --}}
    <section class="bg-gradient-to-b from-blue-50 to-white py-20">
        <div class="container mx-auto px-4 text-center">
            <h1 class="text-3xl md:text-4xl font-bold mb-4">
                {{ \App\Models\Setting::get('site_name') }}
            </h1>
            <p class="text-gray-600 mb-8">
                {{ \App\Models\Setting::get('meta_description') }}
            </p>
            <a href="tel:{{ \App\Models\Setting::get('phone') }}"
               class="inline-block bg-blue-600 text-white px-6 py-3 rounded-lg">
                تماس با ما
            </a>
        </div>
    </section>

    {{-- About --}}
    <section id="about" class="py-16">
        <div class="container mx-auto px-4 max-w-3xl">
            <h2 class="text-2xl font-bold mb-4">درباره ما</h2>
            <p class="text-gray-600 leading-8">
                توضیحات درباره مجموعه شما در این بخش قرار می‌گیرد.
            </p>
        </div>
    </section>

    {{-- Contact + Map --}}
    <section id="contact" class="py-16 bg-white">
        <div class="container mx-auto px-4">
            <h2 class="text-2xl font-bold mb-6 text-center">تماس با ما</h2>
            <div class="grid md:grid-cols-2 gap-8">
                <div class="space-y-3 text-sm">
                    <p>تلفن: {{ \App\Models\Setting::get('phone') }}</p>
                    <p>واتساپ: {{ \App\Models\Setting::get('whatsapp') }}</p>
                    <p>ایمیل: {{ \App\Models\Setting::get('email') }}</p>
                    <p>آدرس: {{ \App\Models\Setting::get('address') }}</p>
                </div>
                <div class="h-72 rounded-lg overflow-hidden bg-gray-100">
                    @php
                        $lat = \App\Models\Setting::get('map_lat');
                        $lng = \App\Models\Setting::get('map_lng');
                        $zoom = \App\Models\Setting::get('map_zoom', '15');
                    @endphp
                    @if($lat && $lng)
                        <iframe class="w-full h-full" frameborder="0"
                            src="https://maps.google.com/maps?q={{ $lat }},{{ $lng }}&z={{ $zoom }}&output=embed"
                            allowfullscreen></iframe>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection