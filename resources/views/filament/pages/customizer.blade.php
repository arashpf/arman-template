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
    <div style="display:flex;flex-wrap:wrap;gap:.5rem;margin-bottom:1rem">
        @foreach(\App\Filament\Pages\Customizer::SECTIONS as $key => $label)
            <x-filament::button size="sm" type="button" wire:click="selectSection('{{ $key }}')"
                :color="$this->section === $key ? 'primary' : 'gray'">{{ $label }}</x-filament::button>
        @endforeach
    </div>
    <p class="text-sm opacity-80">تغییرها را با «پیش‌نمایش زنده» قبل از ذخیره در صفحه اصلی ببینید؛ پیش‌نمایش فقط برای مدیر واردشده فعال است.</p>

    @if($this->section === 'library')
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
                    <div class="mt-3 flex flex-wrap gap-2">
                        <x-filament::button size="sm" wire:click="applyTheme('{{ $key }}')"
                            aria-label="اعمال قالب {{ $theme['name'] ?? $key }}">اعمال این قالب</x-filament::button>
                        <x-filament::button size="sm" color="gray" wire:click="previewTheme('{{ $key }}')"
                            aria-label="پیش‌نمایش قالب {{ $theme['name'] ?? $key }}">پیش‌نمایش</x-filament::button>
                    </div>
                </div>
            @endforeach
        </div>
    </x-filament::section>


    {{-- قالب‌های سفارشی استودیو قالب (v9) --}}
    @php $customThemes = \Illuminate\Support\Facades\Schema::hasTable('custom_themes') ? \App\Models\CustomTheme::orderBy('name')->get() : collect(); @endphp
    <x-filament::section>
        <x-slot name="heading">قالب‌های من (استودیو قالب)</x-slot>
        <x-slot name="description">قالب‌هایی که خودتان ساخته‌اید؛ ساخت و ویرایش در «استودیو قالب» است.</x-slot>
        @if($customThemes->isEmpty())
            <p class="text-sm opacity-80">هنوز قالب سفارشی نساخته‌اید. از منوی «استودیو قالب (قالب‌های من)» یک قالب آماده را کپی بگیرید و مال خودتان کنید.</p>
        @else
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($customThemes as $customTheme)
                    <div class="rounded-xl border p-4 {{ ($this->data['active_theme'] ?? '') === $customTheme->slug ? 'ring-2 ring-primary-500' : '' }}">
                        <strong>{{ $customTheme->name }}</strong>
                        @if(($this->data['active_theme'] ?? '') === $customTheme->slug)
                            <span class="ms-2 rounded-full bg-primary-100 px-2 py-0.5 text-xs font-bold text-primary-800">قالب فعلی</span>
                        @endif
                        <p class="mt-1 text-sm opacity-80">پایه: {{ config('themes.'.$customTheme->base_theme.'.name', $customTheme->base_theme) }}@if($customTheme->industry) — {{ $customTheme->industry }}@endif</p>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <x-filament::button size="sm" wire:click="applyTheme('{{ $customTheme->slug }}')">اعمال این قالب</x-filament::button>
                            <x-filament::button size="sm" color="gray" wire:click="previewTheme('{{ $customTheme->slug }}')">پیش‌نمایش</x-filament::button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </x-filament::section>

    {{-- قالب‌های من (fix-7 merge): ذخیره سریع طراحی فعلی فرم؛ قالب‌های
         ذخیره‌شده قبلی هم همین‌جا می‌مانند و گم نمی‌شوند. --}}
    <x-filament::section>
        <x-slot name="heading">قالب‌های من (ذخیره سریع از شخصی‌ساز)</x-slot>
        <x-slot name="description">رنگ، فونت، هدر، فوتر و چیدمان فعلی فرم را با یک نام ذخیره کنید تا برای سایت مشتری بعدی با یک کلیک اعمال شود؛ نام و لوگوی مشتری داخل قالب نمی‌رود. برای ساخت کامل‌تر از «استودیو قالب» استفاده کنید.</x-slot>
        <div class="flex flex-wrap items-end gap-3">
            <label class="grid gap-1 text-sm">
                <span>نام قالب جدید</span>
                <input type="text" wire:model="newThemeName" maxlength="80" placeholder="مثلاً: قالب صنعتی مشتری الف"
                       class="rounded-lg border p-2">
            </label>
            <x-filament::button size="sm" wire:click="saveAsMyTheme">ذخیره طراحی فعلی به‌عنوان قالب من</x-filament::button>
        </div>
        @php $myThemes = \App\Support\ThemeLibrary::customThemes(); @endphp
        @if($myThemes)
            <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($myThemes as $myTheme)
                    @php
                        $previewTheme = array_merge(
                            config('themes.'.$myTheme['base_theme'], []),
                            ['primary' => $myTheme['settings']['primary_color'] ?? null,
                             'secondary' => $myTheme['settings']['secondary_color'] ?? null]
                        );
                    @endphp
                    <div class="rounded-xl border p-4">
                        <div class="mb-3">
                            @include('filament.partials.theme-preview-svg', ['themeKey' => $myTheme['base_theme'], 'theme' => $previewTheme])
                        </div>
                        <strong>★ {{ $myTheme['name'] }}</strong>
                        <p class="mt-1 text-sm opacity-80">بر پایه قالب {{ config('themes.'.$myTheme['base_theme'].'.name', $myTheme['base_theme']) }}@if(!empty($myTheme['description'])) — {{ $myTheme['description'] }}@endif</p>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <x-filament::button size="sm" wire:click="applyTheme('custom:{{ $myTheme['id'] }}')">اعمال این قالب</x-filament::button>
                            <x-filament::button size="sm" color="gray" wire:click="previewTheme('custom:{{ $myTheme['id'] }}')">پیش‌نمایش</x-filament::button>
                            <x-filament::button size="sm" color="gray" wire:click="exportMyTheme('custom:{{ $myTheme['id'] }}')">خروجی JSON</x-filament::button>
                            <x-filament::button size="sm" color="danger" wire:click="deleteMyTheme('custom:{{ $myTheme['id'] }}')"
                                wire:confirm="قالب «{{ $myTheme['name'] }}» حذف شود؟">حذف</x-filament::button>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <p class="mt-3 text-sm opacity-70">هنوز قالب ذخیره‌شده‌ای ندارید؛ یک قالب آماده را انتخاب کنید، رنگ و چیدمانش را تغییر دهید و اینجا ذخیره‌اش کنید.</p>
        @endif
    </x-filament::section>

    @endif
    @if($this->section !== 'library')
    <form wire:submit="save">{{ $this->form }}</form>
    @endif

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
