@extends('front.layouts.app')

@section('content')
    <section class="py-16">
        <div class="container mx-auto px-4 max-w-3xl">
            <a href="{{ route('products.index') }}" class="text-sm text-blue-600">
                ← بازگشت به محصولات
            </a>

            <h1 class="text-3xl font-bold mt-4 mb-4">{{ $product->title }}</h1>

            @if($product->cover)
                <img src="{{ $product->cover->url }}"
                     alt="{{ $product->cover->alt ?: $product->title }}"
                     class="w-full rounded-lg mb-6">
            @endif

            @if($product->price)
                <p class="text-blue-600 text-xl font-bold mb-6">
                    {{ number_format($product->price) }} تومان
                </p>
            @endif

            <div class="prose prose-lg max-w-none leading-8">
                {!! $product->description !!}
            </div>
        </div>
    </section>
@endsection