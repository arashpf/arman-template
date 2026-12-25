@extends(\App\Support\Theme::layout())
@section('title', $page->meta_title ?: $page->title.' | '.($settings['site_name'] ?? ''))
@section('meta_description', $page->meta_description ?: \Illuminate\Support\Str::limit(strip_tags($page->excerpt ?? $page->body ?? ''), 160))
@section('canonical', route('pages.show', $page->slug))
@if($page->cover)@section('og_image', $page->cover->url)@endif
@section('content')
@if(filled(trim((string) ($page->custom_code ?? ''))) && ($page->custom_code_mode ?? 'inject') === 'replace')
{!! \App\Support\CustomCode::render($page->custom_code) !!}
@else
<section class="py-16"><div class="container mx-auto px-4 {{ $page->template === 'full-width' ? '' : 'max-w-3xl' }}">
    {{-- fix68: breadcrumb for this page (per-page override in its edit form). --}}
    @php $pageCrumbs = [['name' => 'خانه', 'url' => url('/')], ['name' => $page->title]]; @endphp
    @include('front.partials.breadcrumb', ['crumbs' => $pageCrumbs, 'breadcrumbRecord' => $page])
    {{-- fix75: per-page/site custom title section code. --}}
    @php $titleSectionCode = \App\Support\TitleSectionSettings::codeFor($page); @endphp
    @if($titleSectionCode)
        {!! \App\Support\TitleSectionSettings::render($titleSectionCode, ['title' => $page->title, 'excerpt' => $page->excerpt ?? '']) !!}
        @include('front.partials.breadcrumb', ['crumbs' => $pageCrumbs, 'breadcrumbSlot' => 'under-title', 'breadcrumbRecord' => $page])
        @if($page->cover)<img src="{{ $page->cover->url }}" alt="{{ $page->cover->alt ?: $page->title }}" class="w-full rounded-lg mb-8">@endif
    @else
    <h1 class="text-3xl font-bold mb-6 {{ $page->template === 'landing' ? 'text-center' : '' }}">{{ $page->title }}</h1>
    @include('front.partials.breadcrumb', ['crumbs' => $pageCrumbs, 'breadcrumbSlot' => 'under-title', 'breadcrumbRecord' => $page])
    @if($page->cover)<img src="{{ $page->cover->url }}" alt="{{ $page->cover->alt ?: $page->title }}" class="w-full rounded-lg mb-8">@endif
    @if($page->excerpt)<p class="text-gray-600 leading-8 mb-6">{{ $page->excerpt }}</p>@endif
    @endif
    {-- fix77: per-page/site custom description section code. --}
    @php $descriptionSectionCode = \App\Support\DescriptionSectionSettings::codeFor($page); @endphp
    @if($descriptionSectionCode)
        {!! \App\Support\DescriptionSectionSettings::render($descriptionSectionCode, ['title' => $page->title, 'description' => \App\Support\HtmlSanitizer::clean($page->body), 'specs' => '']) !!}
    @else
    <div class="leading-8 space-y-4">{!! \App\Support\HtmlSanitizer::clean($page->body) !!}</div>
    @endif
</div></section>
@if(!empty($page->blocks))@include('front.partials.blocks', ['blocks' => $page->blocks])@endif
@if(filled(trim((string) ($page->custom_code ?? '')))){!! \App\Support\CustomCode::render($page->custom_code) !!}@endif
@endif
@endsection
