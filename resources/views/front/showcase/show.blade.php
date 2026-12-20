@extends(\App\Support\Theme::layout())
@section('title', $item->title.' | '.($settings['site_name'] ?? ''))
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags($item->excerpt ?? $item->body ?? ''), 160))
@if($item->cover)@section('og_image', $item->cover->url)@endif
@section('content')
<section class="section-space"><div class="container mx-auto px-4 max-w-3xl">
    <a href="{{ route('showcase.index', $section) }}" class="text-sm text-primary">→ {{ $sectionTitle }}</a>
    <h1 class="text-3xl font-bold mt-4 mb-4">{{ $item->title }}</h1>
    @if($item->cover)<img src="{{ $item->cover->url }}" alt="{{ $item->cover->alt ?: $item->title }}" class="w-full mb-6" style="border-radius:var(--radius)" loading="lazy">@endif
    @if($item->excerpt)<p class="opacity-80 leading-8 mb-6">{{ $item->excerpt }}</p>@endif
    <div class="leading-8 space-y-4">{!! \App\Support\HtmlSanitizer::clean($item->body) !!}</div>
    @if(!empty($item->meta))
        <table class="w-full arman-card card-shadow overflow-hidden mt-8">
            @foreach($item->meta as $label => $value)
                <tr class="border-b last:border-0"><th class="text-right p-3 bg-gray-50">{{ $label }}</th><td class="p-3">{{ is_scalar($value) ? $value : json_encode($value, JSON_UNESCAPED_UNICODE) }}</td></tr>
            @endforeach
        </table>
    @endif
</div></section>
@endsection
