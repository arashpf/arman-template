<?php
namespace App\Filament\Customer\Pages;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Schema;

/** v14 customer dashboard: sales stats of the customer's own site only. */
class CustomerDashboard extends Page
{
    use ClientSite;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-home';
    protected static ?string $navigationLabel = 'پیشخوان';
    protected static ?string $title = 'پیشخوان فروشگاه';
    protected static string|\UnitEnum|null $navigationGroup = 'پیشخوان';
    protected static ?int $navigationSort = 1;
    protected string $view = 'filament.customer.dashboard';

    public function mount(): void { abort_unless(static::canAccess(), 403); $this->clientSite(); }

    public function getStats(): array
    {
        $site = $this->clientSite();
        $stats = ['site' => $site?->name, 'domain' => $site?->domain, 'orders' => 0,
            'orders_today' => 0, 'revenue' => 0, 'products' => 0, 'customers' => 0];
        try {
            if (Schema::hasTable('orders')) {
                $q = Order::query();
                $stats['orders'] = (clone $q)->count();
                $stats['orders_today'] = (clone $q)->whereDate('created_at', today())->count();
                $stats['revenue'] = (int) (clone $q)->where('status', '!=', 'cancelled')->sum('total');
            }
            if (Schema::hasTable('products')) {
                $q = Product::query();
                $stats['products'] = $q->count();
            }
            if (Schema::hasTable('users')) {
                $q = User::where('role', 'customer');
                $stats['customers'] = $q->count();
            }
        } catch (\Throwable) {
        }
        return $stats;
    }
}
