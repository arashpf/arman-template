<x-filament-panels::page>
    {{-- v8: device-frame styles must live here — the panel does not load
         the front app.css, so the v7 frame classes were unstyled. --}}
    <style>
        .device-frame{margin-inline:auto;transition:max-width .25s ease;width:100%}
        .device-frame--mobile{max-width:390px}
        .device-frame--tablet{max-width:768px}
        .device-frame--desktop{max-width:100%}
        .device-frame iframe{width:100%;border:1px solid #d1d5db;border-radius:12px;background:#fff}
        @media (prefers-reduced-motion:reduce){.device-frame{transition:none}}
    </style>
    <p class="text-sm opacity-80">تغییرها را با «پیش‌نمایش زنده» قبل از ذخیره در صفحه اصلی ببینید؛ پیش‌نمایش فقط برای مدیر واردشده فعال است.</p>

    {{-- کتابخانه قالب v7 --}}
    <x-filament::section>
        <x-slot name="heading">کتابخانه قالب</x-slot>
        <x-slot name="description">انتخاب قالب، پالت و پیش‌فرض‌های هدر/فوتر/هیرو را روی فرم اعمال می‌کند؛ ذخیره با شماست.</x-slot>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach(collect(config('themes', []))->except('palettes') as $key => $theme)
                <div class="rounded-xl border p-4 {{ ($this->data['active_theme'] ?? '') === $key ? 'ring-2 ring-primary-500' : '' }}"
                     @if(($this->data['active_theme'] ?? '') === $key) aria-current="true" @endif>
                    <div class="mb-3">
                        @include('filament.partials.theme-preview-svg', ['themeKey' => $key, 'theme' => $theme])
                    </div>
                    <strong>{{ $theme['name'] ?? $key }}</strong>
                    @if(($this->data['active_theme'] ?? '') === $key)
                        <span class="ms-2 rounded-full bg-primary-100 px-2 py-0.5 text-xs font-bold text-primary-800">قالب فعلی</span>
                    @endif
                    <p class="mt-1 text-sm opacity-80">{{ $theme['description'] ?? '' }}</p>
                    @if(!empty($theme['industries']))
                        <p class="mt-1 text-xs opacity-70">مناسب: {{ implode('، ', $theme['industries']) }}</p>
                    @endif
                    <x-filament::button size="sm" class="mt-3" wire:click="applyTheme('{{ $key }}')"
                        aria-label="اعمال قالب {{ $theme['name'] ?? $key }}">اعمال این قالب</x-filament::button>
                </div>
            @endforeach
        </div>
    </x-filament::section>

    <form wire:submit="save">{{ $this->form }}</form>

    {{-- پیش‌نمایش دستگاه + ورود JSON --}}
    <x-filament::section>
        <x-slot name="heading">پیش‌نمایش موبایل / تبلت / دسکتاپ</x-slot>
        <x-slot name="description">اول «پیش‌نمایش زنده» را بزنید تا تنظیمات فعلی در نشست پیش‌نمایش ذخیره شود، بعد اندازه را عوض کنید.</x-slot>
        <div data-arman-device-scope>
            <div class="mb-3 flex gap-2" role="group" aria-label="اندازه پیش‌نمایش">
                <x-filament::button size="sm" color="gray" data-arman-device="mobile" aria-pressed="false">موبایل</x-filament::button>
                <x-filament::button size="sm" color="gray" data-arman-device="tablet" aria-pressed="false">تبلت</x-filament::button>
                <x-filament::button size="sm" color="gray" data-arman-device="desktop" aria-pressed="true">دسکتاپ</x-filament::button>
            </div>
            <div class="device-frame device-frame--desktop" data-arman-device-frame>
                <iframe src="{{ url('/?arman_preview=1') }}" height="640" title="پیش‌نمایش صفحه اصلی" loading="lazy"></iframe>
            </div>
        </div>
    </x-filament::section>

    <x-filament::section>
        <x-slot name="heading">ورود تنظیمات قالب از JSON</x-slot>
        <x-slot name="description">خروجی JSON یک سایت دیگر را اینجا بچسبانید؛ فقط کلیدهای مجاز شخصی‌ساز اعمال می‌شوند. خروجی از دکمه بالای صفحه است.</x-slot>
        <label class="grid gap-2 text-sm">
            <span>محتوای JSON</span>
            <textarea id="theme-import-json" wire:model="importJson" rows="6" dir="ltr" aria-describedby="theme-import-hint" class="rounded-lg border p-3 font-mono text-xs"
                      placeholder='{"arman_theme_export":1,"settings":{...}}'></textarea>
        </label>
        <p id="theme-import-hint" class="mt-2 text-xs opacity-70">حداکثر ۱۰۰KB؛ فقط کلیدهای مجاز شخصی‌ساز اعمال می‌شوند.</p>
        <x-filament::button size="sm" class="mt-3" wire:click="importTheme">وارد کردن تنظیمات</x-filament::button>
    </x-filament::section>

    {{-- Device preview switch (vanilla; front app.js is not loaded in the panel) --}}
    <script>
    (function () {
        document.querySelectorAll('[data-arman-device-scope]').forEach(function (scope) {
            var frame = scope.querySelector('[data-arman-device-frame]');
            if (!frame) return;
            scope.querySelectorAll('[data-arman-device]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    frame.classList.remove('device-frame--mobile', 'device-frame--tablet', 'device-frame--desktop');
                    frame.classList.add('device-frame--' + btn.getAttribute('data-arman-device'));
                    scope.querySelectorAll('[data-arman-device]').forEach(function (b) {
                        b.setAttribute('aria-pressed', b === btn ? 'true' : 'false');
                    });
                });
            });
        });
    })();
    </script>
    @include('filament.partials.keyboard-shortcuts')
</x-filament-panels::page>
