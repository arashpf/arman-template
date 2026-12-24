<?php
namespace App\Filament\Customer\Pages;
use App\Support\ClientPermissions;
use Filament\Pages\Page;
use App\Models\Order;
use Illuminate\Support\Facades\Schema;
/** v19 PDF-model customer page: گزارش مشتریان. Real data, own site only. */
class CustomerCustomerReport extends Page
{
    use ClientSite;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-users';
    protected static ?string $navigationLabel = 'گزارش مشتریان';
    protected static ?string $title = 'گزارش مشتریان';
    protected static string|\UnitEnum|null $navigationGroup = 'گزارش‌ها';
    protected static ?int $navigationSort = 3;
    protected string $view = 'filament.customer.simple-list';
    public static function canAccess(): bool { return ClientPermissions::currentClientCan('reports', 'view') && ClientPermissions::currentClientCan('customers', 'view'); }
    public static function shouldRegisterNavigation(): bool { return static::canAccess(); }
    public function mount(): void { abort_unless(static::canAccess(), 403); $this->clientSite(); }
    protected function scopeSite($q, string $table)
    {
        $site = $this->clientSite();
        if (!$site) return $q->whereRaw('1 = 0');
        return $site->is_primary
            ? $q->where(fn ($w) => $w->whereNull("{$table}.site_id")->orWhere("{$table}.site_id", $site->id))
            : $q->where("{$table}.site_id", $site->id);
    }
    public function getRows(): array
    {
        if (!Schema::hasTable('orders')) return ['columns' => [], 'rows' => []];
        $rows = $this->scopeSite(Order::query()->where('status', '!=', 'cancelled'), 'orders')
            ->selectRaw('customer_name, customer_email, COUNT(*) as orders, COALESCE(SUM(total),0) as amount')
            ->groupBy('customer_name', 'customer_email')->orderByDesc('amount')->limit(50)->get()
            ->map(fn ($r) => [$r->customer_name, $r->customer_email, number_format((int) $r->orders),
                number_format((int) $r->amount).' تومان'])->all();
        return ['columns' => ['مشتری', 'ایمیل', 'تعداد سفارش', 'مجموع خرید'], 'rows' => $rows];
    }
}
