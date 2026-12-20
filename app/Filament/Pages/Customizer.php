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
    protected static string|\UnitEnum|null $navigationGroup = 'راه‌اندازی سایت';
    protected static ?int $navigationSort = 2;
    protected string $view = 'filament.pages.customizer';
    public ?array $data = [];
    public string $importJson = '';
    public const KEYS = [
        'site_name','site_tagline','site_logo','site_logo_dark','site_favicon','og_image',
        'active_theme','color_palette','primary_color','secondary_color','accent_color','surface_color',
        'background_color','text_color','font_family','font_scale','radius_scale','spacing_scale','color_mode',
        'button_style','card_style','hero_layout','content_width','logo_height','custom_css',
        'header_layout','header_sticky','header_show_search','header_show_phone','header_show_cart',
        'header_cta_text','header_cta_url','header_topbar_text',
        'footer_layout','footer_columns','footer_show_newsletter','footer_show_social','footer_show_badges','copyright_text',
        'commerce_mode','products_label','quote_button_text',
    ];
    public static function canAccess(): bool { return Auth::user()?->isAdmin() === true; }
    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
        $values = [];
        foreach (self::KEYS as $key) $values[$key] = Setting::get($key, '');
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
            if ($components) $sections[] = Section::make($groups[$group] ?? 'عمومی')->schema($components)->columns(2)->collapsible();
        }
        return $schema->components($sections)->statePath('data');
    }
    private function field(string $key, array $meta)
    {
        $field = match ($meta['type']) {
            'textarea','code','json' => Forms\Components\Textarea::make($key)->rows($meta['type'] === 'textarea' ? 3 : 8)
                ->helperText($key === 'footer_columns'
                    ? 'JSON آرایه ستون‌ها؛ هر ستون: title, type (text/menu/contact/social/newsletter/badges), text یا menu'
                    : ($key === 'custom_css' ? 'CSS سفارشی قبل از نمایش پاک‌سازی می‌شود؛ @import و اسکریپت مجاز نیست.' : null)),
            'media' => Forms\Components\Select::make($key)->searchable()->nullable()
                ->options(fn () => Media::where('mime_type','like','image/%')->where('mime_type','!=','image/svg+xml')->pluck('filename','id')),
            'color' => Forms\Components\ColorPicker::make($key)->hex(),
            'select' => Forms\Components\Select::make($key)->options($meta['options'] ?? []),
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

    /** کتابخانه قالب (v7): اعمال قالب + پالت و پیش‌فرض‌های آن روی فرم (قبل از ذخیره). */
    public function applyTheme(string $theme): void
    {
        abort_unless(static::canAccess(), 403);
        $themes = collect(config('themes', []))->except('palettes');
        abort_unless($themes->has($theme), 404);
        $meta = $themes->get($theme);
        $this->data['active_theme'] = $theme;
        if (!empty($meta['palette'])) $this->data['color_palette'] = $meta['palette'];
        foreach ((array) ($meta['defaults'] ?? []) as $key => $value) {
            if (in_array($key, self::KEYS, true)) $this->data[$key] = $value;
        }
        Notification::make()->title('قالب «'.($meta['name'] ?? $theme).'» روی فرم اعمال شد؛ با پیش‌نمایش ببینید و ذخیره کنید')->success()->send();
    }

    /** خروجی JSON تنظیمات قالب/برند (فقط کلیدهای مجاز شخصی‌ساز). */
    public function exportTheme()
    {
        abort_unless(static::canAccess(), 403);
        $values = [];
        foreach (self::KEYS as $key) $values[$key] = Setting::get($key, '');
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
            if (!in_array($key, self::KEYS, true) || !is_scalar($value)) continue;
            if ($key === 'active_theme' && !collect(config('themes', []))->except('palettes')->has($value)) continue;
            if ($key === 'custom_css' && strlen((string) $value) > 20000) continue;
            $group = 'theme';
            foreach (config('site_settings') as $g => $fields) if (array_key_exists($key, $fields)) { $group = $g; break; }
            Setting::set($key, (string) $value, $group);
            $applied++;
        }
        $this->importJson = '';
        $this->mount();
        \App\Support\ActivityLogger::log('customizer.imported', null, 'تنظیمات قالب از JSON وارد شد');
        Notification::make()->title($applied.' تنظیم قالب وارد شد')->success()->send();
    }

    public function preview()
    {
        abort_unless(static::canAccess(), 403);
        session(['arman_preview_settings' => $this->form->getState()]);
        return redirect()->to(url('/?arman_preview=1'));
    }
    public function save(): void
    {
        abort_unless(static::canAccess(), 403);
        foreach ($this->form->getState() as $key => $value) {
            if (!in_array($key, self::KEYS, true)) continue;
            $group = 'theme';
            foreach (config('site_settings') as $g => $fields) if (array_key_exists($key, $fields)) { $group = $g; break; }
            Setting::set($key, is_array($value) ? json_encode($value) : $value, $group);
        }
        session()->forget('arman_preview_settings');
        \App\Support\ActivityLogger::log('customizer.saved', null, 'شخصی‌سازی قالب ذخیره شد');
        Notification::make()->title('شخصی‌سازی ذخیره شد')->success()->send();
    }
}
