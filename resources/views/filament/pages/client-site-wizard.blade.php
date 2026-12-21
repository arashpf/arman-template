<x-filament-panels::page>
    {{-- fix-10: real live theme previews (scaled iframes of the actual
         homepage per theme, admin-only ?arman_preview_theme=...), small
         multi-column cards, visible selection feedback. Inline CSS only:
         the panel's compiled Tailwind does not contain arbitrary classes
         from this view (fix-9 lesson). --}}
    <style>
        .arman-wizard{display:flex;flex-direction:column;gap:1.5rem}
        .arman-theme-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:1rem}
        .arman-theme-card{border:2px solid rgba(128,128,128,.35);border-radius:16px;padding:.75rem;background:rgba(128,128,128,.06);transition:border-color .15s,box-shadow .15s,transform .15s}
        .arman-theme-card:hover{transform:translateY(-2px)}
        .arman-theme-card.is-selected{border-color:#7c3aed;box-shadow:0 0 0 3px rgba(124,58,237,.35)}
        .arman-preview{position:relative;overflow:hidden;border-radius:10px;aspect-ratio:16/10;background:#fff;border:1px solid rgba(128,128,128,.3)}
        .arman-preview iframe{position:absolute;top:0;right:0;width:400%;height:400%;border:0;transform:scale(.25);transform-origin:top right;pointer-events:none}
        .arman-preview-big{aspect-ratio:16/9}
        .arman-preview-big iframe{width:200%;height:200%;transform:scale(.5)}
        .arman-theme-name{font-weight:800;margin-top:.6rem;display:flex;align-items:center;gap:.5rem;flex-wrap:wrap}
        .arman-badge{background:#7c3aed;color:#fff;border-radius:999px;padding:.1rem .6rem;font-size:.72rem;font-weight:700}
        .arman-theme-desc{font-size:.85rem;opacity:.8;margin:.3rem 0 .6rem;line-height:1.7}
        .arman-swatches{display:flex;gap:.35rem;margin-bottom:.7rem}
        .arman-swatch{width:22px;height:22px;border-radius:50%;border:2px solid rgba(255,255,255,.7);box-shadow:0 0 0 1px rgba(128,128,128,.4)}
        .arman-continue{display:flex;flex-wrap:wrap;gap:.75rem;align-items:center;margin-top:1rem}
    </style>
    @php
        $selectedTheme = $this->data['theme'] ?? '';
        $themeCards = [];
        foreach (\App\Support\ThemeLibrary::builtIn() as $key => $theme) {
            $palette = config('themes.palettes.'.($theme['palette'] ?? ''), []);
            $themeCards[] = [
                'key' => $key, 'name' => $theme['name'] ?? $key,
                'description' => $theme['description'] ?? '',
                'colors' => array_filter([$theme['primary'] ?? null, $theme['secondary'] ?? null, $palette['accent'] ?? null]),
            ];
        }
        if (\Illuminate\Support\Facades\Schema::hasTable('custom_themes')) {
            foreach (\App\Models\CustomTheme::orderBy('name')->get() as $studioTheme) {
                $themeCards[] = [
                    'key' => $studioTheme->slug,
                    'name' => $studioTheme->name.' (استودیو قالب)',
                    'description' => 'بر پایه قالب '.config('themes.'.$studioTheme->base_theme.'.name', $studioTheme->base_theme),
                    'colors' => array_filter([$studioTheme->primary_color, $studioTheme->secondary_color]),
                ];
            }
        }
        foreach (\App\Support\ThemeLibrary::customThemes() as $myTheme) {
            $themeCards[] = [
                'key' => 'custom:'.$myTheme['id'],
                'name' => '★ '.$myTheme['name'].' (قالب من)',
                'description' => 'بر پایه قالب '.config('themes.'.$myTheme['base_theme'].'.name', $myTheme['base_theme']),
                'colors' => array_filter([
                    $myTheme['settings']['primary_color'] ?? null,
                    $myTheme['settings']['secondary_color'] ?? null,
                    $myTheme['settings']['accent_color'] ?? null,
                ]),
            ];
        }
        $selectedCard = collect($themeCards)->firstWhere('key', $selectedTheme);
        $previewUrl = fn (string $key): string => url('/?arman_preview=1&arman_preview_theme='.urlencode($key));
    @endphp
    <div class="arman-wizard">
        {{-- v11: step indicator, one step per screen --}}
        <div style="display:flex;flex-wrap:wrap;gap:.5rem">
            @foreach([1=>'۱) انتخاب قالب',2=>'۲) اطلاعات سایت',3=>'۳) فیچرها و شخصی‌سازی',4=>'۴) بررسی و ساخت'] as $n=>$label)
                <span style="padding:.45rem 1rem;border-radius:999px;font-weight:800;font-size:.85rem;{{ $this->step === $n ? 'background:#4f46e5;color:#fff' : 'background:rgba(128,128,128,.15)' }}">{{ $label }}</span>
            @endforeach
        </div>
        @if($this->step === 1)
        <x-filament::section>
            <x-slot name="heading">قالب سایت را انتخاب کنید</x-slot>
            <x-slot name="description">پیش‌نمایش هر کارت، خودِ واقعی صفحه اصلی سایت با همان قالب است. روی «انتخاب این قالب» کلیک کنید؛ پیش‌نمایش بزرگ و دکمه ادامه نمایش داده می‌شود.</x-slot>
            <div class="arman-theme-grid">
                @foreach($themeCards as $card)
                    <div class="arman-theme-card {{ $selectedTheme === $card['key'] ? 'is-selected' : '' }}"
                         @if($selectedTheme === $card['key']) aria-current="true" @endif>
                        <div class="arman-preview">
                            <iframe src="{{ $previewUrl($card['key']) }}" loading="lazy" tabindex="-1"
                                    title="پیش‌نمایش زنده قالب {{ $card['name'] }}"></iframe>
                        </div>
                        <div class="arman-theme-name">
                            {{ $card['name'] }}
                            @if($selectedTheme === $card['key'])<span class="arman-badge">✓ انتخاب‌شده</span>@endif
                        </div>
                        <p class="arman-theme-desc">{{ $card['description'] }}</p>
                        @if($card['colors'])
                            <div class="arman-swatches">
                                @foreach($card['colors'] as $color)
                                    <span class="arman-swatch" style="background:{{ $color }}" title="{{ $color }}"></span>
                                @endforeach
                            </div>
                        @endif
                        <x-filament::button size="sm" wire:click="selectTheme(@js($card['key']))"
                            :color="$selectedTheme === $card['key'] ? 'success' : 'primary'">
                            {{ $selectedTheme === $card['key'] ? '✓ این قالب انتخاب شده' : 'انتخاب این قالب' }}
                        </x-filament::button>
                    </div>
                @endforeach
            </div>
        </x-filament::section>

        @if($this->themeChosen && $selectedCard)
            <x-filament::section>
                <x-slot name="heading">پیش‌نمایش بزرگ قالب «{{ $selectedCard['name'] }}»</x-slot>
                <x-slot name="description">این دقیقاً صفحه اصلی سایت با همین قالب است؛ هنوز چیزی ذخیره نشده و با ساخت سایت همین قالب اعمال می‌شود.</x-slot>
                <div id="arman-theme-big-preview" class="arman-preview arman-preview-big">
                    <iframe src="{{ $previewUrl($selectedCard['key']) }}" title="پیش‌نمایش بزرگ قالب {{ $selectedCard['name'] }}"></iframe>
                </div>
                <div class="arman-continue">
                    <x-filament::button wire:click="continueWithTheme">ادامه با این قالب ←</x-filament::button>
                    <x-filament::button tag="a" href="{{ $previewUrl($selectedCard['key']) }}" target="_blank" color="gray">
                        مشاهده در صفحه کامل
                    </x-filament::button>
                </div>
            </x-filament::section>
        @endif

        @else
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:1.5rem;align-items:start">
        <div id="arman-wizard-form">
            <form wire:submit="previewWizard">
                {{ $this->form }}
                <div style="margin-top:1.5rem;display:flex;flex-wrap:wrap;gap:.75rem">
                    <x-filament::button type="button" color="gray" wire:click="backStep">→ مرحله قبلی</x-filament::button>
                    @if($this->step < 4)
                        <x-filament::button type="button" wire:click="nextStep">مرحله بعدی ←</x-filament::button>
                    @else
                        <x-filament::button type="submit" color="gray">پیش‌نمایش (بدون ذخیره)</x-filament::button>
                        <x-filament::button type="button" wire:click="applyWizard"
                            wire:confirm="سایت مشتری با این تنظیمات راه‌اندازی/به‌روز شود؟ محتوای موجود حذف نمی‌شود.">
                            ساخت سایت
                        </x-filament::button>
                    @endif
                </div>
            </form>
        </div>
        {{-- v11 live preview of the site being built --}}
        <x-filament::section>
            <x-slot name="heading">پیش‌نمایش زنده سایت</x-slot>
            <x-slot name="description">هر مرحله را که رد کنید این پیش‌نمایش تازه می‌شود.</x-slot>
            <div class="arman-preview arman-preview-big" wire:key="live-{{ $this->previewKey }}">
                <iframe src="{{ $previewUrl($selectedTheme ?: 'corporate') }}&v={{ $this->previewKey }}" title="پیش‌نمایش زنده سایت"></iframe>
            </div>
            <div class="arman-continue">
                <x-filament::button tag="a" href="{{ url('/') }}" target="_blank" color="gray">مشاهده سایت در صفحه کامل</x-filament::button>
            </div>
        </x-filament::section>
        </div>
        @endif

        @if($preview)
            <x-filament::section>
                <x-slot name="heading">پیش‌نمایش راه‌اندازی</x-slot>
                <ul style="line-height:2;font-size:.9rem">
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
                    <ul style="margin-top:1rem;line-height:2;font-size:.9rem">
                        @foreach($preview['warnings'] as $warning)<li>⚠️ {{ $warning }}</li>@endforeach
                    </ul>
                @endif
            </x-filament::section>
        @endif

        @if($result)
            <x-filament::section>
                <x-slot name="heading">چک‌لیست تحویل — {{ $result['site_name'] }}@if($result['domain']) (<span dir="ltr">{{ $result['domain'] }}</span>)@endif</x-slot>
                <p style="font-size:.9rem;opacity:.8">
                    ساخته‌شده: {{ $result['summary']['pages'] ?? 0 }} برگه،
                    {{ $result['summary']['menus'] ?? 0 }} منو،
                    {{ $result['summary']['products'] ?? 0 }} محصول نمونه،
                    {{ $result['summary']['articles'] ?? 0 }} مقاله نمونه.
                </p>
                @if(!empty($result['summary']['report']))
                    <ul style="margin-top:1rem;line-height:2;font-size:.9rem">
                        @foreach($result['summary']['report'] as $line)<li>• {{ $line }}</li>@endforeach
                    </ul>
                @endif
                <div style="margin-top:1rem;display:flex;flex-wrap:wrap;gap:.75rem">
                    <x-filament::button tag="a" href="{{ url('/?arman_preview=1') }}" color="gray">پیش‌نمایش سایت</x-filament::button>
                    <x-filament::button tag="a" href="{{ url('/admin/delivery-checklist') }}">چک‌لیست تحویل کامل</x-filament::button>
                    <x-filament::button tag="a" href="{{ url('/admin/theme-studio') }}" color="gray">استودیو قالب</x-filament::button>
                </div>
                <ul style="margin-top:1rem;line-height:2;font-size:.9rem">
                    @foreach($result['checklist'] as $item)
                        <li>{{ $item['done'] ? '✅' : '⬜' }} {{ $item['label'] }}</li>
                    @endforeach
                </ul>
            </x-filament::section>
        @endif
    </div>
    <script>
        window.addEventListener('arman-theme-selected', () => {
            setTimeout(() => document.getElementById('arman-theme-big-preview')
                ?.scrollIntoView({behavior: 'smooth', block: 'center'}), 150);
        });
        window.addEventListener('arman-wizard-continue', () => {
            document.getElementById('arman-wizard-form')
                ?.scrollIntoView({behavior: 'smooth', block: 'start'});
            document.querySelector('#arman-wizard-form input')?.focus({preventScroll: true});
        });
    </script>
</x-filament-panels::page>
