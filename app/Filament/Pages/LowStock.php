<?php
namespace App\Filament\Pages;
use App\Services\Commerce\LowStockService;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

/**
 * Low-stock page (v5): products and variants at/under their threshold,
 * worst first, with quick links to edit. Admin/shop-manager only.
 */
class LowStock extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-exclamation-triangle';
    protected static ?string $navigationLabel = 'موجودی کم';
    protected static ?string $title = 'هشدار موجودی کم';
    protected static string|\UnitEnum|null $navigationGroup = 'محصولات و سفارش‌ها';
    protected static ?int $navigationSort = 27;
    protected string $view = 'filament.pages.low-stock';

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
            'summary' => LowStockService::summary(),
            'products' => LowStockService::lowStockProducts(100),
            'variants' => LowStockService::lowStockVariants(100),
        ];
    }
}
