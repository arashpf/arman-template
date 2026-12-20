<x-filament-panels::page>
    <div class="space-y-6">
        <form wire:submit="previewWizard">
            {{ $this->form }}
            <div class="mt-6 flex flex-wrap gap-3">
                <x-filament::button type="submit" color="gray">پیش‌نمایش (بدون ذخیره)</x-filament::button>
                <x-filament::button type="button" wire:click="applyWizard"
                    wire:confirm="سایت مشتری با این تنظیمات راه‌اندازی/به‌روز شود؟ محتوای موجود حذف نمی‌شود.">
                    راه‌اندازی سایت
                </x-filament::button>
            </div>
        </form>

        @if($preview)
            <x-filament::section>
                <x-slot name="heading">پیش‌نمایش راه‌اندازی</x-slot>
                <ul class="space-y-2 text-sm">
                    <li>سایت: <strong>{{ $preview['summary']['site_name'] ?: '—' }}</strong>
                        @if($preview['summary']['domain'])— دامنه: <span dir="ltr">{{ $preview['summary']['domain'] }}</span>@endif
                        @if($preview['summary']['existing_site'])— سایت موجود: {{ $preview['summary']['existing_site'] }}@endif
                    </li>
                    <li>پروفایل: {{ $preview['summary']['profile'] }} — قالب: {{ $preview['summary']['theme'] }} — پالت: {{ $preview['summary']['palette'] }}</li>
                    <li>برگه‌های پروفایل: {{ $preview['summary']['pages'] }} — آیتم منو: {{ $preview['summary']['menu_items'] }}
                        — محتوای نمونه: {{ $preview['summary']['demo'] ? 'بله' : 'نه' }}
                        — PWA: {{ $preview['summary']['pwa'] ? 'روشن' : 'خاموش' }}</li>
                </ul>
                @if($preview['warnings'])
                    <ul class="mt-4 space-y-2 text-sm text-warning-600">
                        @foreach($preview['warnings'] as $warning)<li>⚠️ {{ $warning }}</li>@endforeach
                    </ul>
                @endif
            </x-filament::section>
        @endif

        @if($result)
            <x-filament::section>
                <x-slot name="heading">چک‌لیست تحویل — {{ $result['site_name'] }}@if($result['domain']) (<span dir="ltr">{{ $result['domain'] }}</span>)@endif</x-slot>
                <p class="text-sm text-gray-500">
                    ساخته‌شده: {{ $result['summary']['pages'] ?? 0 }} برگه،
                    {{ $result['summary']['menus'] ?? 0 }} منو،
                    {{ $result['summary']['products'] ?? 0 }} محصول نمونه،
                    {{ $result['summary']['articles'] ?? 0 }} مقاله نمونه.
                </p>
                <ul class="mt-4 space-y-2 text-sm">
                    @foreach($result['checklist'] as $item)
                        <li>{{ $item['done'] ? '✅' : '⬜' }} {{ $item['label'] }}</li>
                    @endforeach
                </ul>
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
