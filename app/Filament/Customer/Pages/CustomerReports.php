<?php
namespace App\Filament\Customer\Pages;

use App\Models\Order;
use App\Support\ClientPermissions;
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

    /**
     * v18: shown only when the builder granted this permission.
     * fix46: the report is orders+revenue data, so orders view is
     * required too — reports alone must not leak sales numbers.
     */
    public static function canAccess(): bool
    {
        return ClientPermissions::currentClientCan('reports', 'view')
            && ClientPermissions::currentClientCan('orders', 'view');
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }

    public function mount(): void { abort_unless(static::canAccess(), 403); $this->clientSite(); }

    public function getReport(): array
    {
        $site = $this->clientSite();
        $rows = [];
        try {
            if (!Schema::hasTable('orders')) return $rows;
            $q = Order::query()->where('created_at', '>=', now()->subDays(30));
            if ($site && !$site->is_primary) $q->where('site_id', $site->id);
            if ($site && $site->is_primary) $q->where(fn ($w) => $w->whereNull('site_id')->orWhere('site_id', $site->id));
            $q = $q
                ->where('status', '!=', 'cancelled');
            $rows = $q->selectRaw('DATE(created_at) as day, COUNT(*) as orders, COALESCE(SUM(total),0) as revenue')
                ->groupBy('day')->orderByDesc('day')->get()
                ->map(fn ($r) => ['day' => $r->day, 'orders' => (int) $r->orders, 'revenue' => (int) $r->revenue])->all();
        } catch (\Throwable) {
        }
        return $rows;
    }
}
