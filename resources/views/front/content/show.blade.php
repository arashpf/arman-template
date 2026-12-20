@extends(\App\Support\Theme::layout())
@section('title', $entry->seoTitle().' | '.($settings['site_name'] ?? ''))
@section('meta_description', $entry->seoDescription())
@if($entry->cover)@section('og_image', $entry->cover->url)@endif
@section('content')
<section class="section-space"><div class="container mx-auto px-4 max-w-3xl">
    <a href="{{ route('content.index', $type->slug) }}" class="text-sm text-primary">→ {{ $type->name }}</a>
    <h1 class="text-3xl font-bold mt-4 mb-4">{{ $entry->translated('title') }}</h1>
    @if($entry->cover)<img src="{{ $entry->cover->variantUrl('large') }}" @if($entry->cover->srcset()) srcset="{{ $entry->cover->srcset() }}" sizes="(max-width: 768px) 100vw, 768px" @endif alt="{{ $entry->cover->alt ?: $entry->translated('title') }}" class="w-full mb-6" style="border-radius:var(--radius)" loading="lazy">@endif
    @if($entry->translated('excerpt'))<p class="opacity-80 leading-8 mb-6">{{ $entry->translated('excerpt') }}</p>@endif
    <div class="leading-8 space-y-4">{!! \App\Support\HtmlSanitizer::clean($entry->translated('body')) !!}</div>
    @if($type->fieldDefinitions())
        <table class="w-full arman-card card-shadow overflow-hidden mt-8">
            @foreach($type->fieldDefinitions() as $field)
                @php $value = $entry->data[$field['key']] ?? null; @endphp
                @if(filled($value))
                <tr class="border-b last:border-0"><th class="text-right p-3 bg-gray-50">{{ $field['label'] }}</th>
                    <td class="p-3">
                        @switch($field['type'] ?? 'text')
                            @case('image')
                                @if(!empty($media[$field['key']]))<img src="{{ $media[$field['key']]->variantUrl('medium') }}" alt="{{ $media[$field['key']]->alt ?: $field['label'] }}" class="max-h-64" loading="lazy">@endif
                                @break
                            @case('file')
                                @if(!empty($media[$field['key']]))<a href="{{ $media[$field['key']]->url }}" download class="text-primary">دانلود فایل</a>@endif
                                @break
                            @case('boolean') {{ filter_var($value, FILTER_VALIDATE_BOOLEAN) ? 'بله' : 'خیر' }} @break
                            @case('url')
                                @if(preg_match('#^https?://#i', (string) $value))<a href="{{ $value }}" target="_blank" rel="noopener noreferrer" class="text-primary">{{ $value }}</a>@else{{ $value }}@endif
                                @break
                            @default {{ is_scalar($value) ? $value : '' }}
                        @endswitch
                    </td></tr>
                @endif
            @endforeach
        </table>
    @endif

    @if(!empty($related) && $related->isNotEmpty())
        <h2 class="text-xl font-bold mt-10 mb-4">موارد مرتبط</h2>
        <div class="grid gap-4 md:grid-cols-3">
            @foreach($related as $item)
                <article class="arman-card card-shadow overflow-hidden">
                    @if($item->cover)<img src="{{ $item->cover->variantUrl('thumb') }}" alt="{{ $item->cover->alt ?: $item->translated('title') }}" class="w-full h-32 object-cover" loading="lazy">@endif
                    <div class="p-4"><a href="{{ route('content.show', [$type->slug, $item->slug]) }}" class="font-bold hover-primary">{{ $item->translated('title') }}</a></div>
                </article>
            @endforeach
        </div>
    @endif
    {!! \App\Support\SchemaBuilder::script($schema ?? []) !!}
</div></section>
@endsection
