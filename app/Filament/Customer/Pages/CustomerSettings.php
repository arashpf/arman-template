<?php
namespace App\Filament\Customer\Pages;

use App\Models\Setting;
use App\Support\ClientPermissions;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * v14 limited settings for the customer: shop identity/contact only.
 * Theme, custom code, payment secrets and core settings stay admin-only.
 */
class CustomerSettings extends Page implements HasForms
{
    use ClientSite, InteractsWithForms;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';
    protected static ?string $navigationLabel = 'تنظیمات';
    protected static ?string $title = 'تنظیمات عمومی';
    protected static string|\UnitEnum|null $navigationGroup = 'تنظیمات';
    protected static ?int $navigationSort = 1;
    protected string $view = 'filament.customer.settings';
    public ?array $data = [];

    public const FIELDS = [
        'site_name' => 'نام فروشگاه/سایت',
        'site_tagline' => 'شعار سایت',
        'site_description' => 'توضیحات سایت/فروشگاه',
        'phone' => 'تلفن تماس',
        'email' => 'ایمیل تماس',
        'address' => 'آدرس',
    ];

    /** v18: shown only when the builder granted the settings permission. */
    public static function canAccess(): bool
    {
        return ClientPermissions::currentClientCan('settings', 'view');
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
        $values = [];
        foreach (array_keys(self::FIELDS) as $key) {
            $values[$key] = Setting::get($this->sitePrefix().$key) ?? '';
        }
        $this->form->fill($values);
    }

    public function form(Schema $schema): Schema
    {
        $components = [];
        foreach (self::FIELDS as $key => $label) {
            $components[] = Forms\Components\TextInput::make($key)->label($label)
                ->maxLength(255)->columnSpanFull();
        }
        return $schema->components([Section::make('اطلاعات فروشگاه')
            ->description('فقط اطلاعات تماس و نام سایت؛ قالب و تنظیمات اصلی دست مدیر سیستم است.')
            ->schema($components)])->statePath('data');
    }

    protected function getHeaderActions(): array
    {
        if (!ClientPermissions::currentClientCan('settings', 'edit')) return [];
        return [Action::make('save')->label('ذخیره')->icon('heroicon-o-check')->action(fn () => $this->save())];
    }

    public function save(): void
    {
        abort_unless(ClientPermissions::currentClientCan('settings', 'edit'), 403);
        foreach (array_merge($this->data ?? [], $this->form->getState()) as $key => $value) {
            if (!array_key_exists($key, self::FIELDS)) continue;
            Setting::set($this->sitePrefix().$key, (string) $value, 'general');
        }
        Notification::make()->title('تنظیمات ذخیره شد')->success()->send();
    }
}
