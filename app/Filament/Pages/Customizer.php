<?php
namespace App\Filament\Pages;
use App\Models\Media;
use App\Models\Setting;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
class Customizer extends Page implements HasForms
{
    use InteractsWithForms;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-paint-brush';
    protected static ?string $navigationLabel = 'شخصی‌ساز قالب و برند';
    protected static ?string $title = 'شخصی‌ساز گرافیک، برند، هدر و فوتر';
    protected static string|\UnitEnum|null $navigationGroup = 'قالب و ظاهر';
    protected static ?int $navigationSort = 2;
    protected string $view = 'filament.pages.customizer';
    public ?array $data = [];
    public string $importJson = '';
    public string $newThemeName = '';
    /** v12: one section at a time (button list on top, ?section=header). */
    public string $section = 'general';
    public const SECTIONS = ['general'=>'عمومی','brand'=>'هویت برند','theme'=>'قالب و رنگ‌ها','header'=>'هدر','footer'=>'فوتر','commerce'=>'حالت فروش','library'=>'کتابخانه قالب'];
    public function selectSection(string $section): void { if (array_key_exists($section, self::SECTIONS)) $this->section = $section; }
    public const KEYS = [
        'site_name','site_tagline','general_custom_code','theme_custom_code','commerce_custom_code','site_logo',
        'active_theme','color_palette','primary_color','secondary_color','accent_color','surface_color',
        'background_color','text_color','font_family','font_scale','radius_scale','spacing_scale','color_mode',
        'button_style','card_style','product_image_size','product_image_size_percent','product_image_fit','breadcrumb_enabled','breadcrumb_font_size','breadcrumb_position','breadcrumb_custom_code','title_custom_code','comments_custom_code','description_custom_code','product_price_note_enabled','product_rfq_enabled','rfq_custom_code','product_related_enabled','related_custom_code','product_page_custom_code','hero_layout','content_width','logo_height','custom_css',
        'header_layout','header_sticky','header_show_search','header_show_phone','header_show_cart',
        'header_cta_text','header_cta_url','header_topbar_text','header_custom_code',
        'footer_layout','footer_columns','footer_show_newsletter','footer_show_social','footer_show_badges','copyright_text','footer_custom_code',
        'commerce_mode','products_label','quote_button_text',
    ];
    public static function canAccess(): bool { return Auth::user()?->isAdmin() === true; }
    private function prefix(): string { $id=session('arman_current_site_id'); $site=$id?\App\Models\Site::find($id):null; if($site){\App\Support\CurrentSite::set($site); return $site->is_primary?'':"site:{$site->id}:";} return ''; }
    private function getSetting(string $key): mixed { $prefix=$this->prefix(); $v=Setting::get($prefix.$key); if ($prefix !== '' && \App\Support\CustomCode::isCodeKey($key)) return $v ?? ''; return $v ?? Setting::get($key,''); }
    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
        $q = (string) request()->query('section', '');
        if (array_key_exists($q, self::SECTIONS)) $this->section = $q;
        $values = [];
        foreach (self::KEYS as $key) $values[$key] = $this->getSetting($key);
        // fix79: section toggles default ON; an untouched toggle must not save as off.
        foreach (['product_price_note_enabled','product_rfq_enabled','product_related_enabled'] as $key) {
            if (($values[$key] ?? '') === '' || $values[$key] === null) $values[$key] = '1';
        }
        // fix-33: one logo only — an old separate favicon becomes the logo.
        if (empty($values['site_logo'])) $values['site_logo'] = $this->getSetting('site_favicon');
        $this->form->fill($values);
    }
    public function form(Schema $schema): Schema
    {
        $sections = [];
        $groups = ['brand'=>'هویت برند','theme'=>'قالب و گرافیک','header'=>'هدر','footer'=>'فوتر','commerce'=>'حالت فروش'];
        foreach (config('site_settings') as $group => $fields) {
            if (!isset($groups[$group]) && $group !== 'general') continue;
            $components = [];
            foreach ($fields as $key => $meta) {
                if (!in_array($key, self::KEYS, true)) continue;
                $components[] = $this->field($key, $meta);
            }
            if ($components) $sections[] = Section::make($groups[$group] ?? 'عمومی')->visible(fn (): bool => $this->section === $group)->schema($components)->columns(2);
        }
        return $schema->components($sections)->statePath('data');
    }
    private function field(string $key, array $meta)
    {
        $field = match ($meta['type']) {
            'textarea','code','json' => Forms\Components\Textarea::make($key)
                ->rows(\App\Support\CustomCode::isCodeKey($key) ? 14 : ($meta['type'] === 'textarea' ? 3 : 8))
                ->columnSpan(\App\Support\CustomCode::isCodeKey($key) ? 'full' : 1)
                ->placeholder(\App\Support\CustomCode::isCodeKey($key)
                    ? '<header style="background:#111827;color:#fff;padding:16px"><img src="لینک-مستقیم-عکس-از-رسانه" alt="لوگو" style="height:48px"> نام شرکت</header>'
                    : null)
                ->helperText($key === 'footer_columns'
                    ? 'JSON آرایه ستون‌ها؛ هر ستون: title, type (text/menu/contact/social/newsletter/badges), text یا menu'
                    : ($key === 'custom_css' ? 'CSS سفارشی قبل از نمایش پاک‌سازی می‌شود؛ @import و اسکریپت مجاز نیست.'
                    : (\App\Support\CustomCode::isCodeKey($key)
                        ? (in_array($key, ['header_custom_code','footer_custom_code'], true)
                            ? 'اگر پر باشد، '.($key === 'header_custom_code' ? 'هدر' : 'فوتر').' پیش‌فرض کاملاً با همین کد HTML/CSS/JS جایگزین می‌شود؛ خالی یعنی پیش‌فرض.'
                            : 'کد تزریقی این بخش: HTML/CSS/JS شما به سایت اضافه می‌شود و بلافاصله بعد از ذخیره اعمال می‌شود؛ خالی یعنی بدون کد اضافه.')
                            .' برای عکس، لینک مستقیم را از بخش «رسانه» کپی و داخل src بگذارید. کد PHP اجرا نمی‌شود.'
                        : null))),
            'media' => Forms\Components\Select::make($key)->searchable()->nullable()
                ->options(fn () => Media::where('mime_type','like','image/%')->where('mime_type','!=','image/svg+xml')->pluck('filename','id')),
            'color' => Forms\Components\ColorPicker::make($key)->hex(),
            'select' => Forms\Components\Select::make($key)->options($key === 'active_theme' ? \App\Support\Theme::options() : ($meta['options'] ?? [])),
            'toggle' => Forms\Components\Toggle::make($key),
            'number' => Forms\Components\TextInput::make($key)->numeric(),
            default => Forms\Components\TextInput::make($key),
        };
        $field->label($meta['label'])->validationAttribute($meta['label']);
        if (!empty($meta['rules'])) $field->rules($meta['rules']);
        return $field;
    }
    protected function getHeaderActions(): array
    {
        return [
            Action::make('preview')->label('پیش‌نمایش زنده')->icon('heroicon-o-eye')
                ->action(fn () => $this->preview()),
            Action::make('save')->label('ذخیره شخصی‌سازی')->icon('heroicon-o-check')
                ->action(fn () => $this->save()),
            Action::make('exportTheme')->label('خروجی JSON قالب')->icon('heroicon-o-arrow-down-tray')
                ->action(fn () => $this->exportTheme()),
        ];
    }

    /** کتابخانه قالب: اعمال قالب آماده/استودیو/«قالب من» روی فرم (قبل از ذخیره). */
    public function applyTheme(string $theme): void
    {
        abort_unless(static::canAccess(), 403);
        $legacy = \App\Support\ThemeLibrary::isCustomKey($theme);
        abort_unless($legacy ? \App\Support\ThemeLibrary::exists($theme) : \App\Support\Theme::exists($theme), 404);
        $settings = $legacy
            ? \App\Support\ThemeLibrary::settingsFor($theme)
            : \App\Support\ThemeStudio::settingsFor($theme);
        foreach ($settings as $key => $value) {
            if (in_array($key, self::KEYS, true)) $this->data[$key] = $value;
        }
        $name = $legacy ? \App\Support\ThemeLibrary::name($theme)
            : (\App\Support\Theme::meta($theme)['name'] ?? $theme);
        Notification::make()->title('قالب «'.$name.'» روی فرم اعمال شد؛ با پیش‌نمایش ببینید و ذخیره کنید')->success()->send();
    }

    /** fix-7 «قالب‌های من»: ذخیره طراحی فعلی فرم برای سایت‌های بعدی. */
    public function saveAsMyTheme(): void
    {
        abort_unless(static::canAccess(), 403);
        try {
            $state = $this->form->getState();
            $base = (string) ($state['active_theme'] ?? 'corporate');
            if (!\App\Support\Theme::isReady($base)) {
                $base = \App\Support\Theme::base($base);
            }
            $theme = \App\Support\ThemeLibrary::saveCustom($this->newThemeName, $base, $state);
            $this->newThemeName = '';
            \App\Support\ActivityLogger::log('theme.custom_saved', null, 'قالب سفارشی «'.$theme['name'].'» ذخیره شد');
            Notification::make()->title('قالب «'.$theme['name'].'» در «قالب‌های من» ذخیره شد')->success()->send();
        } catch (\InvalidArgumentException $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }

    public function deleteMyTheme(string $key): void
    {
        abort_unless(static::canAccess(), 403);
        if (\App\Support\ThemeLibrary::deleteCustom($key)) {
            Notification::make()->title('قالب سفارشی حذف شد')->success()->send();
        }
    }

    /** خروجی JSON یک «قالب من» (fix-7) برای استفاده در سایت دیگر. */
    public function exportMyTheme(string $key)
    {
        abort_unless(static::canAccess(), 403);
        abort_unless(\App\Support\ThemeLibrary::exists($key), 404);
        $payload = \App\Support\ThemeLibrary::exportPayload($key);
        return response()->streamDownload(
            fn () => print(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)),
            'arman-theme-'.preg_replace('/[^a-z0-9-]+/i', '-', $key).'.json',
            ['Content-Type' => 'application/json']
        );
    }

    /** پیش‌نمایش زنده یک قالب بدون اعمال/ذخیره (فقط مدیر واردشده). */
    public function previewTheme(string $theme)
    {
        abort_unless(static::canAccess(), 403);
        if (\App\Support\ThemeLibrary::isCustomKey($theme)) {
            abort_unless(\App\Support\ThemeLibrary::exists($theme), 404);
            $settings = \App\Support\ThemeLibrary::settingsFor($theme);
            session([
                'arman_preview_theme' => $settings['active_theme'] ?? 'corporate',
                'arman_preview_settings' => $settings,
            ]);
            return redirect()->to(url('/?arman_preview=1'));
        }
        abort_unless(\App\Support\Theme::exists($theme), 404);
        return redirect()->to(\App\Support\ThemeStudio::startPreview($theme));
    }

    /** خروجی JSON تنظیمات قالب/برند (فقط کلیدهای مجاز شخصی‌ساز). */
    public function exportTheme()
    {
        abort_unless(static::canAccess(), 403);
        $values = [];
        foreach (self::KEYS as $key) { if (\App\Support\CustomCode::isCodeKey($key)) continue; $values[$key] = $this->getSetting($key); }
        $payload = ['arman_theme_export' => 1, 'exported_at' => now()->toIso8601String(), 'settings' => $values];
        return response()->streamDownload(
            fn () => print(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)),
            'arman-theme-settings.json',
            ['Content-Type' => 'application/json']
        );
    }

    /** ورود JSON خروجی‌گرفته‌شده؛ فقط کلیدهای مجاز و مقادیر اسکالر، سقف ۱۰۰KB. */
    public function importTheme(): void
    {
        abort_unless(static::canAccess(), 403);
        if (strlen($this->importJson) > 102400) {
            Notification::make()->title('فایل JSON بیش از حد بزرگ است (حداکثر ۱۰۰KB)')->danger()->send();
            return;
        }
        $decoded = json_decode($this->importJson, true);
        $settings = is_array($decoded) ? ($decoded['settings'] ?? $decoded) : null;
        if (!is_array($settings)) {
            Notification::make()->title('JSON معتبر نیست')->danger()->send();
            return;
        }
        $applied = 0;
        foreach ($settings as $key => $value) {
            if (!in_array($key, self::KEYS, true) || !is_scalar($value) || \App\Support\CustomCode::isCodeKey($key)) continue;
            if ($key === 'active_theme' && !\App\Support\Theme::exists((string) $value)) continue;
            if ($key === 'custom_css' && strlen((string) $value) > 20000) continue;
            $group = 'theme';
            foreach (config('site_settings') as $g => $fields) if (array_key_exists($key, $fields)) { $group = $g; break; }
            Setting::set($this->prefix().$key, (string) $value, $group);
            $applied++;
        }
        // fix-7 merge: keep the imported design as one of "my themes"
        // too, so it can be re-applied to the next client site in one click.
        try { \App\Support\ThemeLibrary::importPayload($decoded); } catch (\Throwable) {}
        $this->importJson = '';
        $this->mount();
        \App\Support\ActivityLogger::log('customizer.imported', null, 'تنظیمات قالب از JSON وارد شد');
        Notification::make()->title($applied.' تنظیم قالب وارد شد')->success()->send();
    }

    public function preview()
    {
        abort_unless(static::canAccess(), 403);
        session(['arman_preview_settings' => array_merge($this->data ?? [], $this->form->getState())]);
        return redirect()->to(url('/?arman_preview=1'));
    }
    public function save(): void
    {
        abort_unless(static::canAccess(), 403);
        if (!empty($this->data['active_theme']) && !\App\Support\Theme::exists((string) $this->data['active_theme'])) {
            Notification::make()->title('قالب انتخاب‌شده وجود ندارد')->danger()->send();
            return;
        }
        foreach (array_merge($this->data ?? [], $this->form->getState()) as $key => $value) {
            if (!in_array($key, self::KEYS, true)) continue;
            $group = 'theme';
            foreach (config('site_settings') as $g => $fields) if (array_key_exists($key, $fields)) { $group = $g; break; }
            Setting::set($this->prefix().$key, is_bool($value) ? ($value ? '1' : '0') : (is_array($value) ? json_encode($value) : $value), $group);
        }
        // fix-33: favicon is always the logo; no separate upload.
        $logoValue = $this->data['site_logo'] ?? null;
        Setting::set($this->prefix().'site_favicon', $logoValue, 'brand');
        session()->forget('arman_preview_settings');
        \App\Support\ActivityLogger::log('customizer.saved', null, 'شخصی‌سازی قالب ذخیره شد');
        Notification::make()->title('شخصی‌سازی ذخیره شد')->success()->send();
    }
}
