<?php
namespace App\Filament\Customer\Pages;

use App\Models\Order;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Schema;

/** v14: simple sales report (last 30 days) for the customer's own site. */
class CustomerReports extends Page
{
    use ClientSite;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';
    protected static ?string $navigationLabel = 'گزارش فروش';
    protected static ?string $title = 'گزارش فروش';
    protected static string|\UnitEnum|null $navigationGroup = 'گزارش‌ها';
    protected static ?int $navigationSort = 1;
    protected string $view = 'filament.customer.reports';

    public function mount(): void { abort_unless(static::canAccess(), 403); $this->clientSite(); }

    public function getReport(): array
    {
        $site = $this->clientSite();
        $rows = [];
        try {
            if (!Schema::hasTable('orders')) return $rows;
            $q = Order::query()->where('created_at', '>=', now()->subDays(30))
                ->where('status', '!=', 'cancelled');
            $rows = $q->selectRaw('DATE(created_at) as day, COUNT(*) as orders, COALESCE(SUM(total),0) as revenue')
                ->groupBy('day')->orderByDesc('day')->get()
                ->map(fn ($r) => ['day' => $r->day, 'orders' => (int) $r->orders, 'revenue' => (int) $r->revenue])->all();
        } catch (\Throwable) {
        }
        return $rows;
    }
}
