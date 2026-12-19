@extends('front.layouts.app')

@section('content')
    <section class="py-16">
        <div class="container mx-auto px-4 max-w-3xl">
            <a href="{{ route('articles.index') }}" class="text-sm text-blue-600">← بازگشت به مقالات</a>

            <h1 class="text-3xl font-bold mt-4 mb-2">{{ $article->title }}</h1>
            <p class="text-gray-500 text-sm mb-6">
                {{ $article->published_at?->format('Y-m-d') }}
            </p>

            @if($article->cover)
                <img src="{{ $article->cover->url }}"
                     alt="{{ $article->cover->alt ?: $article->title }}"
                     class="w-full rounded-lg mb-8">
            @endif

            <div class="prose prose-lg max-w-none leading-8">
                {!! $article->body !!}
            </div>
        </div>
    </section>
@endsection