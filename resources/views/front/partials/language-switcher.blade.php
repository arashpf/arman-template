{{-- Language switcher (v5, URL-prefix based). Include in a layout/header:
     @include('front.partials.language-switcher')
     fa = current path without prefix, en = same path under /en. --}}
@php $currentLocale = \App\Support\LocalizedUrl::currentLocale(); @endphp
<nav class="language-switcher" aria-label="Language" style="display:inline-flex;gap:.5rem">
    @foreach(\App\Support\I18n::LABELS as $locale => $label)
        @if($locale === $currentLocale)
            <span aria-current="true" style="font-weight:bold">{{ $label }}</span>
        @else
            <a href="{{ \App\Support\LocalizedUrl::current($locale) }}" hreflang="{{ $locale }}">{{ $label }}</a>
        @endif
    @endforeach
</nav>
