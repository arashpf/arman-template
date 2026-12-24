<?php
namespace App\Filament\Customer\Pages;
use App\Services\Commerce\ProductCsvService;
use App\Support\ClientPermissions;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Livewire\WithFileUploads;
use Throwable;

/** v19 PDF-model: ورود دسته‌ای محصولات — CSV import scoped to own site. */
class CustomerProductImport extends Page
{
    use ClientSite, WithFileUploads;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrow-up-tray';
    protected static ?string $navigationLabel = 'ورود دسته‌ای محصولات';
    protected static ?string $title = 'ورود دسته‌ای محصولات';
    protected static string|\UnitEnum|null $navigationGroup = 'محصولات';
    protected static ?int $navigationSort = 2;
    protected string $view = 'filament.customer.product-import';
    public mixed $file = null;
    public ?array $lastResult = null;

    public static function canAccess(): bool
    {
        return ClientPermissions::currentClientCan('products', 'create');
    }
    public static function shouldRegisterNavigation(): bool { return static::canAccess(); }
    public function mount(): void { abort_unless(static::canAccess(), 403); $this->clientSite(); }

    public function import(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:5120']],
            ['file.required' => 'فایل CSV را انتخاب کنید.',
             'file.mimes' => 'فقط فایل CSV پذیرفته می‌شود.',
             'file.max' => 'حجم فایل نباید از ۵ مگابایت بیشتر باشد.']);
        try {
            $site = $this->clientSite();
            $this->lastResult = ProductCsvService::importProducts(
                $this->file->getRealPath(), $site?->id, false);
            Notification::make()->title('ورود انجام شد: '
                ."{$this->lastResult['created']} ساخته، {$this->lastResult['updated']} به‌روز، {$this->lastResult['skipped']} ردشده")
                ->success()->send();
        } catch (Throwable $e) {
            Notification::make()->title('ورود انجام نشد')->body($e->getMessage())->danger()->send();
        }
    }
}
