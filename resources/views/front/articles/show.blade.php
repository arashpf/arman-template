@extends(\App\Support\Theme::layout())
@section('title', $article->meta_title ?: $article->title.' | '.($settings['site_name'] ?? ''))
@section('meta_description', $article->meta_description ?: \Illuminate\Support\Str::limit(\App\Support\HtmlSanitizer::plainText($article->excerpt ?? $article->body), 160))
@section('canonical', route('articles.show', $article->slug))
@section('og_type', 'article')
@if($article->cover)@section('og_image', $article->cover->url)@endif
@section('json_ld')
{!! \App\Support\SchemaMarkup::scripts(
    \App\Support\SchemaMarkup::article($article, route('articles.show', $article->slug)),
    \App\Support\SchemaMarkup::breadcrumb([
        ['name' => 'خانه', 'url' => url('/')],
        ['name' => 'مقالات', 'url' => route('articles.index')],
        ['name' => $article->title],
    ]),
) !!}
@endsection
@section('content')
@if(filled(trim((string) ($article->custom_code ?? ''))) && ($article->custom_code_mode ?? 'inject') === 'replace')
{!! \App\Support\CustomCode::render($article->custom_code) !!}
@else
<section class="py-16"><div class="container mx-auto px-4 max-w-3xl">
    <a href="{{ route('articles.index') }}" class="text-sm text-primary">→ بازگشت به مقالات</a>
    <h1 class="text-3xl font-bold mt-4 mb-2">{{ $article->title }}</h1>
    <p class="text-gray-500 text-sm mb-6">
        @if($article->category)<a href="{{ route('articles.index',['category'=>$article->category->slug]) }}" class="text-primary">{{ $article->category->name }}</a> · @endif
        {{ $article->published_at ? \App\Support\Persian::digits($article->published_at->format('Y/m/d')) : '' }}
    </p>
    @if($article->cover)<img src="{{ $article->cover->url }}" alt="{{ $article->cover->alt ?: $article->title }}" class="w-full rounded-lg mb-8">@endif
    <div class="leading-8 space-y-4">{!! \App\Support\HtmlSanitizer::clean($article->body) !!}</div>
    @include('front.partials.comments', ['comments' => $article->comments, 'commentType' => 'article', 'commentSlug' => $article->slug])
</div></section>
@endif
@if(filled(trim((string) ($article->custom_code ?? ''))) && ($article->custom_code_mode ?? 'inject') !== 'replace'){!! \App\Support\CustomCode::render($article->custom_code) !!}@endif
@endsection
