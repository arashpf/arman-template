{{-- Friendly empty state (v8): title, hint and one clear next action. --}}
<div class="arman-card card-{{ $settings['card_style'] ?? 'shadow' }} p-8 text-center" role="status">
    <svg class="mx-auto mb-4 opacity-50" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true" focusable="false">
        <circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5M8.5 11h5"/>
    </svg>
    <h2 class="font-bold text-lg mb-2">{{ $title ?? 'موردی پیدا نشد' }}</h2>
    @if(!empty($text))<p class="opacity-80 text-sm leading-7 max-w-md mx-auto">{{ $text }}</p>@endif
    @if(!empty($actionUrl) && !empty($actionLabel))
        <a href="{{ $actionUrl }}" class="btn-outline px-5 py-2 inline-block mt-5 text-sm font-bold">{{ $actionLabel }}</a>
    @endif
</div>
