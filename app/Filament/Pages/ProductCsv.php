<?php
namespace App\Filament\Pages;
use App\Models\Product;
use App\Services\Commerce\ProductCsvService;
use App\Services\Performance\PublicPageCache;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Livewire\WithFileUploads;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Product CSV import/export + bulk price/stock edit (v5).
 * Admin/shop-manager only. Imports validate every row and report
 * created/updated/skipped with per-row errors (dry-run supported);
 * the same operations exist as HTTP endpoints in ProductCsvController.
 */
class ProductCsv extends Page
{
    use WithFileUploads;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrow-up-tray';
    protected static ?string $navigationLabel = 'ورود/خروجی محصول (CSV)';
    protected static ?string $title = 'ورود و خروجی محصول و موجودی';
    protected static string|\UnitEnum|null $navigationGroup = 'محصولات و سفارش‌ها';
    protected static ?int $navigationSort = 28;
    protected string $view = 'filament.pages.product-csv';

    public mixed $file = null;
    public string $kind = 'products';
    public bool $dryRun = false;
    /** @var array<int,int|string> */
    public array $bulkProductIds = [];
    public ?string $bulkPricePercent = null;
    public ?string $bulkSetStock = null;
    public ?string $bulkStockDelta = null;
    /** @var array{created:int,updated:int,skipped:int,errors:array<int,string>}|null */
    public ?array $lastResult = null;

    public static function canAccess(): bool
    {
        $user = Auth::user();
        if (!$user) return false;
        return method_exists($user, 'hasRole')
            ? $user->hasRole('admin', 'shop_manager')
            : $user->isAdmin() === true;
    }

    public function mount(): void { abort_unless(static::canAccess(), 403); }

    public function getViewData(): array
    {
        return [
            'products' => Product::query()->orderBy('title')->limit(500)
                ->get(['id', 'title', 'sku', 'price', 'stock']),
            'exportUrl' => Route::has('admin.products.csv.export')
                ? route('admin.products.csv.export') : null,
            'headers' => ProductCsvService::EXPORT_HEADERS,
        ];
    }

    public function export(): StreamedResponse
    {
        abort_unless(static::canAccess(), 403);
        $filename = 'products-'.now()->format('Ymd-His').'.csv';
        return response()->streamDownload(function (): void {
            $out = fopen('php://output', 'w');
            ProductCsvService::exportTo($out);
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function import(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
            'kind' => ['required', 'in:products,inventory'],
        ], [
            'file.required' => 'فایل CSV را انتخاب کنید.',
            'file.mimes' => 'فقط فایل CSV پذیرفته می‌شود.',
            'file.max' => 'حجم فایل نباید از ۵ مگابایت بیشتر باشد.',
        ]);
        try {
            $path = $this->file->getRealPath();
            $this->lastResult = $this->kind === 'products'
                ? ProductCsvService::importProducts($path, null, $this->dryRun)
                : ProductCsvService::importInventory($path, null, $this->dryRun);
            if (!$this->dryRun && ($this->lastResult['created'] + $this->lastResult['updated']) > 0) {
                PublicPageCache::invalidateGroups(['products', 'sitemap']);
            }
            Notification::make()
                ->title(($this->dryRun ? 'پیش‌نمایش: ' : 'ورود انجام شد: ')
                    ."{$this->lastResult['created']} ساخته، {$this->lastResult['updated']} به‌روز، {$this->lastResult['skipped']} ردشده")
                ->success()->send();
        } catch (Throwable $e) {
            Notification::make()->title('ورود انجام نشد')->body($e->getMessage())->danger()->send();
        }
        $this->file = null;
    }

    public function bulkUpdate(): void
    {
        abort_unless(static::canAccess(), 403);
        $options = [];
        if ($this->bulkPricePercent !== null && $this->bulkPricePercent !== '') {
            $options['price_percent'] = (float) $this->bulkPricePercent;
        }
        if ($this->bulkSetStock !== null && $this->bulkSetStock !== '') {
            $options['set_stock'] = (int) $this->bulkSetStock;
        } elseif ($this->bulkStockDelta !== null && $this->bulkStockDelta !== '') {
            $options['stock_delta'] = (int) $this->bulkStockDelta;
        }
        if ($this->bulkProductIds === [] || $options === []) {
            Notification::make()->title('محصول و دست‌کم یک تغییر را انتخاب کنید.')->warning()->send();
            return;
        }
        $updated = ProductCsvService::bulkUpdate(array_map('intval', $this->bulkProductIds), $options);
        PublicPageCache::invalidateGroups(['products']);
        Notification::make()->title("{$updated} محصول به‌روز شد.")->success()->send();
    }
}
