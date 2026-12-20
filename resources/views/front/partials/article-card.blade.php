<article class="bg-white rounded-lg shadow-sm overflow-hidden">
    @if($article->cover)
        <a href="{{ route('articles.show', $article->slug) }}"><img src="{{ $article->cover->url }}" alt="{{ $article->cover->alt ?: $article->title }}" class="w-full h-48 object-cover" loading="lazy"></a>
    @endif
    <div class="p-4">
        @if($article->category)<a href="{{ route('articles.index', ['category'=>$article->category->slug]) }}" class="text-xs text-primary">{{ $article->category->name }}</a>@endif
        <h3 class="font-bold text-lg my-2"><a href="{{ route('articles.show', $article->slug) }}" class="hover-primary">{{ $article->title }}</a></h3>
        <p class="text-gray-500 text-sm mb-3">{{ \Illuminate\Support\Str::limit($article->excerpt ?? strip_tags($article->body), 120) }}</p>
        <a href="{{ route('articles.show', $article->slug) }}" class="text-primary text-sm">ادامه مطلب ←</a>
    </div>
</article>
