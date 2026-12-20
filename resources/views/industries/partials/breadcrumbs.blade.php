{{-- Visual breadcrumbs; the JSON-LD twin is emitted by each page. --}}
@if(!empty($crumbs))
<nav aria-label="{{ \App\Services\Industries\FrontText::t('مسیر صفحه', 'Breadcrumb') }}" class="text-sm mb-6">
    <ol class="flex flex-wrap items-center gap-2">
        @foreach($crumbs as $crumb)
            <li class="flex items-center gap-2">
                @if(!$loop->last && !empty($crumb['url']))
                    <a href="{{ $crumb['url'] }}" class="text-primary hover:underline">{{ $crumb['name'] }}</a>
                    <span aria-hidden="true" class="opacity-50">/</span>
                @else
                    <span aria-current="page" class="opacity-80">{{ $crumb['name'] }}</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
@endif
