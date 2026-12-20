{{--
    Skip link (v5). Include as the FIRST element inside <body>:

        @include('front.partials.skip-link')

    The target landmark must exist in the layout, e.g.
    <main id="main-content" tabindex="-1"> ... </main>
    (tabindex="-1" lets the skip link move keyboard focus into main).
    Pass a custom target/label when needed:
        @include('front.partials.skip-link', ['target' => '#content', 'label' => 'پرش به محتوا'])
--}}
@php
    $skipTarget = $target ?? '#main-content';
    $skipLabel = $label ?? (\App\Support\I18n::current() === 'en' ? 'Skip to main content' : 'پرش به محتوای اصلی');
@endphp
<a href="{{ $skipTarget }}" class="skip-link">{{ $skipLabel }}</a>
