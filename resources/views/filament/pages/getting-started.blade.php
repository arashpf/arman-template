<x-filament-panels::page>
    <div class="rounded-2xl border p-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm opacity-80">
                {{ $doneCount }} از {{ $totalCount }} گام انجام شده است.
                @if($nextIndex !== null)
                    گام بعدی: <strong>{{ $steps[$nextIndex]['title'] }}</strong>
                @else
                    همه گام‌ها کامل است؛ سایت شما آماده انتشار است.
                @endif
            </p>
            <span class="text-2xl font-extrabold" aria-hidden="true">{{ $percent }}٪</span>
        </div>
        <div class="mt-3 h-3 overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700"
             role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $percent }}"
             aria-label="پیشرفت راه‌اندازی سایت">
            <div class="h-full rounded-full bg-primary-600" style="width:{{ $percent }}%"></div>
        </div>
        <p class="mt-3 text-xs opacity-70">میانبر: در پنل کلید <kbd dir="ltr">؟</kbd> راهنمای کیبورد را باز می‌کند؛ <kbd dir="ltr">g</kbd> سپس <kbd dir="ltr">s</kbd> به همین صفحه می‌آید.</p>
    </div>

    <ol class="grid gap-4">
        @foreach($steps as $i => $step)
            <li class="rounded-2xl border p-5 {{ $i === $nextIndex ? 'ring-2 ring-primary-500' : '' }}"
                @if($i === $nextIndex) aria-current="step" @endif>
                <div class="flex flex-wrap items-start gap-4">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full font-extrabold
                                 {{ $step['done'] ? 'bg-green-600 text-white' : 'bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-100' }}"
                          aria-hidden="true">
                        @if($step['done'])
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="m5 13 4 4L19 7"/></svg>
                        @else
                            {{ $i + 1 }}
                        @endif
                    </span>
                    <div class="min-w-56 flex-1">
                        <h2 class="font-bold">
                            {{ $step['title'] }}
                            <span class="sr-only">{{ $step['done'] ? '(انجام شده)' : ($i === $nextIndex ? '(گام بعدی)' : '(انجام نشده)') }}</span>
                            @if($i === $nextIndex)
                                <span class="ms-2 rounded-full bg-primary-100 px-2 py-0.5 text-xs font-bold text-primary-800">گام بعدی</span>
                            @endif
                        </h2>
                        <p class="mt-1 text-sm leading-7 opacity-80">{{ $step['text'] }}</p>
                    </div>
                    <a href="{{ $step['url'] }}"
                       class="shrink-0 rounded-lg px-4 py-2 text-sm font-bold {{ $i === $nextIndex ? 'bg-primary-600 text-white' : 'border text-gray-700 dark:text-gray-100' }}"
                       aria-label="{{ $step['action'] }} — {{ $step['title'] }}">
                        {{ $step['action'] }}
                    </a>
                </div>
            </li>
        @endforeach
    </ol>

    <x-filament::section>
        <x-slot name="heading">قالب‌ها در یک نگاه</x-slot>
        <x-slot name="description">پیش‌نمایش تصویری هر قالب؛ انتخاب و اعمال آن در شخصی‌ساز است.</x-slot>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($themes as $key => $theme)
                <div class="rounded-xl border p-4 {{ $activeTheme === $key ? 'ring-2 ring-primary-500' : '' }}">
                    @include('filament.partials.theme-preview-svg', ['themeKey' => $key, 'theme' => $theme])
                    <strong class="mt-3 block">{{ $theme['name'] ?? $key }}</strong>
                    <p class="mt-1 text-sm opacity-80">{{ $theme['description'] ?? '' }}</p>
                </div>
            @endforeach
        </div>
    </x-filament::section>

    @include('filament.partials.keyboard-shortcuts')
</x-filament-panels::page>
