<?php
namespace App\Filament\Pages;

use App\Support\ClientSiteWizard as Wizard;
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
    protected static ?string $navigationLabel = 'راه‌اندازی سایت مشتری';
    protected static ?string $title = 'ویزارد راه‌اندازی سایت مشتری';
    protected static string|\UnitEnum|null $navigationGroup = 'راه‌اندازی سایت';
    protected static ?int $navigationSort = 1;
    protected string $view = 'filament.pages.client-site-wizard';

    public ?array $data = [];
    public ?array $preview = null;
    public ?array $result = null;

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
        return $schema->components([
            Section::make('۱) نوع سایت و دامنه')
                ->description('دامنه خالی یعنی سایت اصلی فعلی. دامنه موجود یعنی به‌روزرسانی همان سایت مشتری، بدون حذف محتوا.')
                ->schema([
                    Forms\Components\Select::make('profile')->label('پروفایل نوع سایت')
                        ->options($profiles)->required()->live(),
                    Forms\Components\TextInput::make('domain')->label('دامنه مشتری')
                        ->placeholder('shop.example.com')->maxLength(190)
                        ->helperText('بدون https:// و بدون مسیر؛ DNS باید به همین سرور اشاره کند.'),
                ])->columns(2),
            Section::make('۲) برند و تماس')
                ->schema([
                    Forms\Components\TextInput::make('site_name')->label('نام سایت')->required()->maxLength(120),
                    Forms\Components\TextInput::make('site_tagline')->label('شعار سایت')->maxLength(190),
                    Forms\Components\ColorPicker::make('primary_color')->label('رنگ اصلی برند')->hex(),
                    Forms\Components\TextInput::make('phone')->label('تلفن تماس')->maxLength(30),
                    Forms\Components\TextInput::make('email')->label('ایمیل تماس')->email()->maxLength(190),
                ])->columns(2),
            Section::make('۳) قالب و محتوا')
                ->schema([
                    Forms\Components\Select::make('theme')->label('قالب')->options(Wizard::themes())->required(),
                    Forms\Components\Select::make('palette')->label('پالت رنگ')->options(Wizard::palettes())->required(),
                    Forms\Components\Toggle::make('create_pages')->label('ساخت برگه‌های پروفایل (فقط اگر نباشند)'),
                    Forms\Components\Toggle::make('create_menu')->label('ساخت منوی اصلی و فوتر'),
                    Forms\Components\Toggle::make('demo_content')->label('محتوای نمونه (محصول/مقاله/نمونه‌کار نمایشی)'),
                    Forms\Components\Toggle::make('pwa_enabled')->label('PWA فعال باشد'),
                    Forms\Components\Toggle::make('maintenance')->label('شروع در حالت تعمیرات (به‌زودی)'),
                    Forms\Components\Toggle::make('confirm_overwrite')
                        ->label('⚠️ تأیید بازنویسی منوی موجود')
                        ->helperText('فقط وقتی روشن کنید که جایگزینی منوی فعلی مشتری را آگاهانه می‌خواهید.'),
                ])->columns(2),
        ])->statePath('data');
    }

    public function previewWizard(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->preview = Wizard::preview($this->form->getState());
        $this->result = null;
    }

    public function applyWizard(): void
    {
        abort_unless(static::canAccess(), 403);
        try {
            $result = Wizard::apply($this->form->getState(), Auth::user());
            $this->result = [
                'site_name' => $result['site']->name,
                'domain' => $result['site']->domain,
                'created' => $result['created'],
                'summary' => $result['summary'],
                'checklist' => $result['checklist'],
            ];
            $this->preview = null;
            Notification::make()->success()
                ->title($result['created'] ? 'سایت مشتری ساخته شد' : 'سایت مشتری به‌روز شد')
                ->body('چک‌لیست تحویل را در پایین صفحه کامل کنید.')
                ->send();
        } catch (Throwable $e) {
            Notification::make()->danger()->title('راه‌اندازی انجام نشد')->body($e->getMessage())->send();
        }
    }
}
