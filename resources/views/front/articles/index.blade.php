@extends('front.layouts.app')

@section('content')
    <section class="py-16">
        <div class="container mx-auto px-4">
            <h1 class="text-3xl font-bold mb-8">مقالات</h1>

            <div class="grid gap-6 md:grid-cols-3">
                @forelse($articles as $article)
                    <article class="bg-white rounded-lg shadow-sm overflow-hidden">
                        @if($article->cover)
                            <a href="{{ route('articles.show', $article->slug) }}">
                                <img src="{{ $article->cover->url }}"
                                     alt="{{ $article->cover->alt ?: $article->title }}"
                                     class="w-full h-48 object-cover">
                            </a>
                        @endif
                        <div class="p-4">
                            <h2 class="font-bold text-lg mb-2">
                                <a href="{{ route('articles.show', $article->slug) }}"
                                   class="hover:text-blue-600">
                                    {{ $article->title }}
                                </a>
                            </h2>
                            <p class="text-gray-500 text-sm mb-3">
                                {{ \Illuminate\Support\Str::limit($article->excerpt ?? strip_tags($article->body), 120) }}
                            </p>
                            <a href="{{ route('articles.show', $article->slug) }}"
                               class="text-blue-600 text-sm">ادامه مطلب →</a>
                        </div>
                    </article>
                @empty
                    <p class="text-gray-500">هنوز مقاله‌ای منتشر نشده است.</p>
                @endforelse
            </div>

            <div class="mt-8">
                {{ $articles->links() }}
            </div>
        </div>
    </section>
@endsection