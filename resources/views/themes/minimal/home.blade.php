@extends(\App\Support\Theme::layout())
@section('content')
@if(!empty($homePage) && !empty($homePage->blocks))
    @include('front.partials.blocks', ['blocks' => $homePage->blocks])
@endif
<section class="py-20"><div class="container mx-auto px-4 max-w-2xl text-center">
    <h1 class="text-4xl font-bold mb-4">{{ $settings['site_name'] ?? config('app.name') }}</h1>
    <p class="text-gray-500 leading-8">{{ $settings['site_tagline'] ?? $settings['meta_description'] ?? '' }}</p>
</div></section>
@if($latestArticles->isNotEmpty())
<section class="pb-20"><div class="container mx-auto px-4 max-w-2xl space-y-10">
    @foreach($latestArticles as $article)
        <article>
            <h2 class="text-2xl font-bold mb-2"><a href="{{ route('articles.show', $article->slug) }}" class="hover-primary">{{ $article->title }}</a></h2>
            <p class="text-gray-500 leading-8">{{ \Illuminate\Support\Str::limit($article->excerpt ?? strip_tags($article->body), 180) }}</p>
        </article>
    @endforeach
</div></section>
@endif
@endsection
