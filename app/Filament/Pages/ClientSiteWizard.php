<?php
namespace App\Filament\Pages;

use App\Support\ClientSiteWizard as Wizard;
use App\Support\LocalPreviewSite;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Throwable;

/**
 * Client-site setup wizard (v6): profile -> brand -> theme -> menu/demo
 * -> domain, with a no-write preview (warnings about existing data) and
 * a delivery checklist. Super admin only; existing content is never
 * deleted and menu replacement needs the explicit overwrite confirm.
 */
class ClientSiteWizard extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-building-storefront';
    protected static ?string $navigationLabel = 'ساخت سایت جدید';
    protected static ?string $title = 'ساخت سایت جدید';
    protected static string|\UnitEnum|null $navigationGroup = 'نمای کلی پروژه';
    protected static ?int $navigationSort = 1;
    protected string $view = 'filament.pages.client-site-wizard';

    public ?array $data = [];
    public ?array $preview = null;
    public ?array $result = null;
    /** fix-10: true once the operator clicks a theme card, so the big
     *  live preview + continue button appear as visible feedback. */
    public bool $themeChosen = false;
    /** v11: one step per screen. 1 theme, 2 info, 3 features, 4 review. */
    public int $step = 1;
    public int $previewKey = 0;

    public static function canAccess(): bool { return Auth::user()?->is_admin === true; }
    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->form->fill([
            'profile' => 'corporate', 'theme' => 'corporate', 'palette' => 'blue',
            'create_pages' => true, 'create_menu' => true, 'demo_content' => false,
            'pwa_enabled' => true, 'maintenance' => false, 'confirm_overwrite' => false,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        $profiles = collect(Wizard::profiles())->map(fn ($p) => $p['name'])->all();
        // v11: one step per screen — 1 theme (cards), 2 info, 3 features+customize, 4 review.
        $sections = [
            Section::make('مرحله ۲) اطلاعات مهم سایت')->visible(fn (): bool => $this->step === 2)
                ->description('نام سایت و مشتری، صنف و دامنه. دامنه خالی یعنی سایت اصلی فعلی؛ دامنه موجود یعنی به‌روزرسانی همان سایت، بدون حذف محتوا.')
                ->schema([
                    Forms\Components\TextInput::make('site_name')->label('نام سایت / مشتری')->required()->maxLength(120),
                    Forms\Components\Select::make('profile')->label('صنف سایت')
                        ->options($profiles)->required()->live()
                        ->afterStateUpdated(function ($state, callable $set): void {
                            $profile = Wizard::profiles()[$state] ?? null;
                            if ($profile) {
                                if (!empty($profile['theme'])) $set('theme', $profile['theme']);
                                if (!empty($profile['palette'])) $set('palette', $profile['palette']);
                            }
                        }),
                    Forms\Components\TextInput::make('domain')->label('دامنه مشتری')
                        ->placeholder('shop.example.com')->maxLength(190)
                        ->helperText('بدون https:// و بدون مسیر؛ DNS باید به همین سرور اشاره کند.'),
                    Forms\Components\TextInput::make('phone')->label('تلفن تماس')->maxLength(30),
                    Forms\Components\TextInput::make('email')->label('ایمیل تماس')->email()->maxLength(190),
                ])->columns(2),
            Section::make('مرحله ۱) انتخاب قالب')->visible(fn (): bool => $this->step === 1)
                ->description('از کارت‌های پیش‌نمایش بالای صفحه انتخاب کنید، یا اینجا قالب و پالت را عوض کنید. قالب تازه در «استودیو قالب» ساخته می‌شود.')
                ->schema([
                    Forms\Components\Select::make('theme')->label('قالب')->options(Wizard::themes())->required()->live(),
                    Forms\Components\Select::make('palette')->label('پالت رنگ')->options(Wizard::palettes())->required(),
                ])->columns(2),
            Section::make('مرحله ۳) فیچرهای سایت')->visible(fn (): bool => $this->step === 3)
                ->description('چه چیزهایی برای این مشتری ساخته شود؟')
                ->schema([
                    Forms\Components\Toggle::make('create_pages')->label('ساخت برگه‌های صنف (فقط اگر نباشند)'),
                    Forms\Components\Toggle::make('create_menu')->label('ساخت منوی اصلی و فوتر'),
                    Forms\Components\Toggle::make('demo_content')->label('محتوای نمونه (محصول/مقاله/نمونه‌کار نمایشی)'),
                    Forms\Components\Toggle::make('pwa_enabled')->label('PWA فعال باشد'),
                ])->columns(2),
            Section::make('شخصی‌سازی اولیه')->visible(fn (): bool => $this->step === 3)
                ->description('بعد از ساخت، در «شخصی‌ساز قالب و برند» همه‌چیز قابل تغییر است.')
                ->schema([
                    Forms\Components\TextInput::make('site_tagline')->label('شعار سایت')->maxLength(190),
                    Forms\Components\ColorPicker::make('primary_color')->label('رنگ اصلی برند')->hex(),
                ])->columns(2),
            Section::make('مرحله ۴) بررسی، ساخت و تحویل')->visible(fn (): bool => $this->step === 4)
                ->description('اول «پیش‌نمایش (بدون ذخیره)» را بزنید، بعد راه‌اندازی کنید و چک‌لیست تحویل را کامل کنید.')
                ->schema([
                    Forms\Components\Toggle::make('maintenance')->label('شروع در حالت تعمیرات (به‌زودی)'),
                    Forms\Components\Toggle::make('confirm_overwrite')
                        ->label('⚠️ تأیید بازنویسی منوی موجود')
                        ->helperText('فقط وقتی روشن کنید که جایگزینی منوی فعلی مشتری را آگاهانه می‌خواهید.'),
                ])->columns(2),
        ];
        return $schema->components($sections)->statePath('data');
    }

    /** Pick a theme from the preview cards (ready, studio, or fix-7 saved). */
    public function selectTheme(string $theme): void
    {
        abort_unless(static::canAccess(), 403);
        abort_unless(Wizard::themeExists($theme), 404);
        $this->data['theme'] = $theme;
        $palette = Wizard::themeSettings($theme)['color_palette'] ?? null;
        if ($palette && array_key_exists($palette, Wizard::palettes())) $this->data['palette'] = $palette;
        $name = \App\Support\ThemeLibrary::isCustomKey($theme)
            ? \App\Support\ThemeLibrary::name($theme)
            : (\App\Support\Theme::meta($theme)['name'] ?? $theme);
        $this->themeChosen = true;
        Notification::make()->title('قالب «'.$name.'» انتخاب شد')
            ->body('پیش‌نمایش بزرگ قالب را ببینید و با دکمه «ادامه با این قالب» به مرحله بعد بروید.')
            ->success()->send();
        $this->dispatch('arman-theme-selected');
    }

    /** Continue button under the big preview: jump to the wizard form. */
    public function continueWithTheme(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->step = 2;
        $this->previewKey++;
    }
    public function nextStep(): void
    {
        abort_unless(static::canAccess(), 403);
        if ($this->step === 2) {
            // validate info step fields only
            $this->validate([
                'data.site_name' => 'required|string|max:120',
                'data.profile' => 'required|string',
                'data.domain' => 'nullable|string|max:190',
                'data.email' => 'nullable|email|max:190',
            ]);
        }
        $this->step = min(4, $this->step + 1);
        $this->previewKey++;
    }
    public function backStep(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->step = max(1, $this->step - 1);
        $this->previewKey++;
    }

    public function previewWizard(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->preview = Wizard::preview(array_merge($this->data ?? [], $this->form->getState()));
        $this->result = null;
    }

    public function applyWizard(): mixed
    {
        abort_unless(static::canAccess(), 403);
        try {
            $result = Wizard::apply(array_merge($this->data ?? [], $this->form->getState()), Auth::user());
            $this->result = [
                'site_name' => $result['site']->name,
                'domain' => $result['site']->domain,
                'created' => $result['created'],
                'summary' => $result['summary'],
                'checklist' => $result['checklist'],
            ];
            $this->preview = null;
            session(['arman_current_site_id' => $result['site']->id]);
            \App\Support\CurrentSite::set($result['site']);
            LocalPreviewSite::remember($result['site']);
            $this->previewKey++;
            Notification::make()->success()
                ->title($result['created'] ? 'سایت مشتری ساخته شد' : 'سایت مشتری به‌روز شد')
                ->body('چک‌لیست تحویل را در پایین صفحه کامل کنید.')
                ->send();
            return redirect(SiteSetup::getUrl());
        } catch (Throwable $e) {
            Notification::make()->danger()->title('راه‌اندازی انجام نشد')->body($e->getMessage())->send();
        }
    }
}
