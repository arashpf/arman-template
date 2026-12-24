<?php
namespace App\Filament\Customer\Pages;
use App\Support\ClientPermissions;
use Filament\Pages\Page;
use App\Models\Order;
use Illuminate\Support\Facades\Schema;
/** v19 PDF-model customer page: بازگشت وجه. Real data, own site only. */
class CustomerRefunds extends Page
{
    use ClientSite;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrow-uturn-left';
    protected static ?string $navigationLabel = 'بازگشت وجه';
    protected static ?string $title = 'بازگشت وجه';
    protected static string|\UnitEnum|null $navigationGroup = 'افزایش فروش';
    protected static ?int $navigationSort = 2;
    protected string $view = 'filament.customer.simple-list';
    public static function canAccess(): bool { return ClientPermissions::currentClientCan('orders', 'view'); }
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
        $rows = $this->scopeSite(Order::query()->where(fn ($q) => $q->where('refund_amount', '>', 0)->orWhereNotNull('refunded_at')), 'orders')
            ->latest('id')->limit(100)->get()
            ->map(fn ($o) => [$o->number ?? ('#'.$o->id), $o->customer_name,
                number_format((int) $o->refund_amount).' تومان',
                optional($o->refunded_at)->format('Y-m-d H:i') ?? '—'])->all();
        return ['columns' => ['سفارش', 'مشتری', 'مبلغ بازگشت', 'تاریخ بازگشت'], 'rows' => $rows,
            'note' => 'بازگشت وجه از داخل خود سفارش انجام می‌شود؛ اینجا فهرست بازگشت‌های ثبت‌شده است.'];
    }
}
