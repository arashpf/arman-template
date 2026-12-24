<?php
namespace App\Filament\Customer\Pages;
use App\Support\ClientPermissions;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
/** v19 PDF-model customer page: گزارش محصولات. Real data, own site only. */
class CustomerProductReport extends Page
{
    use ClientSite;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar-square';
    protected static ?string $navigationLabel = 'گزارش محصولات';
    protected static ?string $title = 'گزارش محصولات';
    protected static string|\UnitEnum|null $navigationGroup = 'گزارش‌ها';
    protected static ?int $navigationSort = 2;
    protected string $view = 'filament.customer.simple-list';
    public static function canAccess(): bool { return ClientPermissions::currentClientCan('reports', 'view') && ClientPermissions::currentClientCan('orders', 'view'); }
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
        if (!Schema::hasTable('order_items') || !Schema::hasTable('orders')) return ['columns' => [], 'rows' => []];
        $site = $this->clientSite();
        $q = DB::table('order_items')->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', '!=', 'cancelled');
        if ($site && !$site->is_primary) $q->where('orders.site_id', $site->id);
        if ($site && $site->is_primary) $q->where(fn ($w) => $w->whereNull('orders.site_id')->orWhere('orders.site_id', $site->id));
        $rows = $q->selectRaw('order_items.title as title, SUM(order_items.quantity) as qty, COALESCE(SUM(order_items.total),0) as amount')
            ->groupBy('order_items.title')->orderByDesc('qty')->limit(50)->get()
            ->map(fn ($r) => [$r->title, number_format((int) $r->qty), number_format((int) $r->amount).' تومان'])->all();
        return ['columns' => ['محصول', 'تعداد فروش', 'مبلغ فروش'], 'rows' => $rows];
    }
}
