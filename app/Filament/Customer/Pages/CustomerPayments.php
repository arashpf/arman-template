<?php
namespace App\Filament\Customer\Pages;
use App\Support\ClientPermissions;
use Filament\Pages\Page;
use App\Models\Payment;
use Illuminate\Support\Facades\Schema;
/** v19 PDF-model customer page: پرداخت‌های سفارش‌ها. Real data, own site only. */
class CustomerPayments extends Page
{
    use ClientSite;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-credit-card';
    protected static ?string $navigationLabel = 'پرداخت‌های سفارش‌ها';
    protected static ?string $title = 'پرداخت‌های سفارش‌ها';
    protected static string|\UnitEnum|null $navigationGroup = 'سفارش‌ها';
    protected static ?int $navigationSort = 3;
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
        if (!Schema::hasTable('payments')) return ['columns' => [], 'rows' => []];
        $rows = $this->scopeSite(Payment::query()->with('order'), 'payments')->latest('id')->limit(100)->get()
            ->map(fn ($p) => [$p->order?->number ?? ('#'.$p->order_id), number_format((int) $p->amount).' تومان',
                Payment::STATUSES[$p->status] ?? $p->status, $p->gateway,
                optional($p->created_at)->format('Y-m-d H:i')])->all();
        return ['columns' => ['سفارش', 'مبلغ', 'وضعیت', 'درگاه', 'تاریخ'], 'rows' => $rows,
            'note' => 'پرداخت‌های ثبت‌شده برای سفارش‌های سایت شما.'];
    }
}
