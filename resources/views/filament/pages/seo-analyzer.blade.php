<x-filament-panels::page>
    <div class="space-y-6">
        <x-filament::section>
            <x-slot name="heading">خلاصه</x-slot>
            <div class="flex flex-wrap items-center gap-4 text-sm">
                <span>رکورد بررسی‌شده: <strong>{{ $summary['count'] }}</strong></span>
                <span>میانگین امتیاز: <strong>{{ $summary['average'] }}/۱۰۰</strong></span>
                <span class="text-success-600">خوب (۸۰+): {{ $summary['good'] }}</span>
                <span class="text-danger-600">نیازمند بهبود (&lt;۵۵): {{ $summary['weak'] }}</span>
            </div>
            <form wire:submit.prevent class="mt-4 flex flex-wrap gap-3">
                <select wire:model.live="typeFilter" class="fi-input rounded-lg border-gray-300 text-sm">
                    <option value="all">همه نوع‌ها</option>
                    <option value="article">مقاله</option>
                    <option value="product">محصول</option>
                    <option value="page">برگه</option>
                    <option value="content">محتوای سفارشی</option>
                </select>
                <input type="search" wire:model.live.debounce.500ms="search" placeholder="جستجو در عنوان…"
                       class="fi-input rounded-lg border-gray-300 text-sm">
            </form>
            <p class="mt-3 text-sm text-gray-500">چک‌ها: عنوان سئو، توضیحات متا، نامک، تصویر کاور، متن جایگزین (alt)، لینک داخلی، طول محتوا و زیرعنوان‌ها. ضعیف‌ترین‌ها اول نمایش داده می‌شوند.</p>
        </x-filament::section>

        @forelse($rows as $row)
            <x-filament::section>
                <x-slot name="heading">
                    {{ $row['title'] ?: 'بدون عنوان' }}
                    <span class="text-sm font-normal text-gray-500">
                        ({{ ['article' => 'مقاله', 'product' => 'محصول', 'page' => 'برگه', 'content' => 'محتوای سفارشی'][$row['type']] ?? $row['type'] }})
                    </span>
                </x-slot>
                <x-slot name="description">امتیاز: {{ $row['score'] }}/۱۰۰ — {{ $row['grade'] }} @if($row['slug']) — <span dir="ltr">/{{ $row['slug'] }}</span>@endif</x-slot>
                <ul class="space-y-2 text-sm">
                    @foreach($row['checks'] as $check)
                        <li class="flex items-start gap-2">
                            <span class="{{ $check['status'] === 'pass' ? 'text-success-600' : ($check['status'] === 'warn' ? 'text-warning-600' : 'text-danger-600') }}">
                                {{ $check['status'] === 'pass' ? '✓' : ($check['status'] === 'warn' ? '!' : '✗') }}
                            </span>
                            <span><strong>{{ $check['label'] }}</strong> ({{ $check['points'] }}/{{ $check['max'] }}): {{ $check['message'] }}</span>
                        </li>
                    @endforeach
                </ul>
            </x-filament::section>
        @empty
            <x-filament::section><p class="text-sm text-gray-500">رکورد منتشرشده‌ای برای بررسی پیدا نشد.</p></x-filament::section>
        @endforelse
    </div>
</x-filament-panels::page>
