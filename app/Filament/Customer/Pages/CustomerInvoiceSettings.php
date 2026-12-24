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

/** v19 PDF-model: مشخصات فاکتور رسمی — safe seller fields only. */
class CustomerInvoiceSettings extends Page implements HasForms
{
    use ClientSite, InteractsWithForms;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-identification';
    protected static ?string $navigationLabel = 'مشخصات فاکتور رسمی';
    protected static ?string $title = 'مشخصات فاکتور رسمی';
    protected static string|\UnitEnum|null $navigationGroup = 'مالی';
    protected static ?int $navigationSort = 4;
    protected string $view = 'filament.customer.settings';
    public ?array $data = [];

    public const FIELDS = [
        'invoice_seller_name' => 'نام فروشنده (شخص/شرکت)',
        'invoice_economic_code' => 'کد اقتصادی',
        'invoice_national_id' => 'شناسه/کد ملی',
        'invoice_address' => 'نشانی فروشنده',
        'invoice_phone' => 'تلفن فروشنده',
    ];

    public static function canAccess(): bool
    {
        return ClientPermissions::currentClientCan('finance', 'view');
    }
    public static function shouldRegisterNavigation(): bool { return static::canAccess(); }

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
                ->maxLength(255)->columnSpanFull()
                ->disabled(fn () => !ClientPermissions::currentClientCan('finance', 'edit'));
        }
        return $schema->components([Section::make('مشخصات فاکتور رسمی')
            ->description('این مشخصات روی صورتحساب‌های شما چاپ می‌شود.')
            ->schema($components)])->statePath('data');
    }

    protected function getHeaderActions(): array
    {
        return [Action::make('save')->label('ذخیره')->icon('heroicon-o-check')
            ->visible(fn () => ClientPermissions::currentClientCan('finance', 'edit'))
            ->action(fn () => $this->save())];
    }

    public function save(): void
    {
        abort_unless(ClientPermissions::currentClientCan('finance', 'edit'), 403);
        foreach ($this->form->getState() as $key => $value) {
            if (!array_key_exists($key, self::FIELDS)) continue;
            Setting::set($this->sitePrefix().$key, (string) $value, 'invoice');
        }
        Notification::make()->title('مشخصات فاکتور ذخیره شد')->success()->send();
    }
}
