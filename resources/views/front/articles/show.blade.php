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
    {{-- fix65: same shared breadcrumb as the product page. --}}
    @php
    $articleCrumbs = [
        ['name' => 'خانه', 'url' => url('/')],
        ['name' => 'مقالات', 'url' => route('articles.index')],
        ['name' => $article->title],
    ];
    @endphp
    @include('front.partials.breadcrumb', ['crumbs' => $articleCrumbs, 'breadcrumbRecord' => $article])
    {{-- fix75: per-article/site custom title section code. --}}
    @php $titleSectionCode = \App\Support\TitleSectionSettings::codeFor($article); @endphp
    @if($titleSectionCode)
        {!! \App\Support\TitleSectionSettings::render($titleSectionCode, ['title' => $article->title, 'category' => $article->category?->name ?? '', 'excerpt' => $article->excerpt ?? '']) !!}
    @else
    <h1 class="text-3xl font-bold mt-4 mb-2">{{ $article->title }}</h1>
    @endif
    {{-- fix67: under-title breadcrumb slot. --}}
    @include('front.partials.breadcrumb', ['crumbs' => $articleCrumbs, 'breadcrumbSlot' => 'under-title', 'breadcrumbRecord' => $article])
    <p class="text-gray-500 text-sm mb-6">
        @if($article->category)<a href="{{ route('articles.index',['category'=>$article->category->slug]) }}" class="text-primary">{{ $article->category->name }}</a> · @endif
        {{ $article->published_at ? \App\Support\Persian::digits($article->published_at->format('Y/m/d')) : '' }}
    </p>
    @if($article->cover)<img src="{{ $article->cover->url }}" alt="{{ $article->cover->alt ?: $article->title }}" class="w-full rounded-lg mb-8">@endif
    {-- fix77: per-article/site custom description section code. --}
    @php $descriptionSectionCode = \App\Support\DescriptionSectionSettings::codeFor($article); @endphp
    @if($descriptionSectionCode)
        {!! \App\Support\DescriptionSectionSettings::render($descriptionSectionCode, ['title' => $article->title, 'description' => \App\Support\HtmlSanitizer::clean($article->body), 'specs' => '']) !!}
    @else
    <div class="leading-8 space-y-4">{!! \App\Support\HtmlSanitizer::clean($article->body) !!}</div>
    @endif
    @include('front.partials.comments', ['comments' => $article->comments, 'commentType' => 'article', 'commentSlug' => $article->slug, 'commentRecord' => $article, 'commentTitle' => $article->title])
</div></section>
@endif
@if(filled(trim((string) ($article->custom_code ?? ''))) && ($article->custom_code_mode ?? 'inject') !== 'replace'){!! \App\Support\CustomCode::render($article->custom_code) !!}@endif
@endsection
