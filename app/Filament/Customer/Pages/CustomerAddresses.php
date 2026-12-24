<?php
namespace App\Filament\Customer\Pages;
use App\Support\ClientPermissions;
use Filament\Pages\Page;
use App\Models\Order;
use Illuminate\Support\Facades\Schema;
/** v19 PDF-model customer page: آدرس‌های مشتریان. Real data, own site only. */
class CustomerAddresses extends Page
{
    use ClientSite;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-map-pin';
    protected static ?string $navigationLabel = 'آدرس‌های مشتریان';
    protected static ?string $title = 'آدرس‌های مشتریان';
    protected static string|\UnitEnum|null $navigationGroup = 'مشتریان';
    protected static ?int $navigationSort = 2;
    protected string $view = 'filament.customer.simple-list';
    public static function canAccess(): bool { return ClientPermissions::currentClientCan('customers', 'view'); }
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
        $rows = $this->scopeSite(Order::query()->whereNotNull('address')->where('address', '!=', ''), 'orders')
            ->latest('id')->limit(200)->get()
            ->unique(fn ($o) => mb_strtolower(trim((string) $o->customer_email)).'|'.trim((string) $o->address))
            ->take(100)
            ->map(fn ($o) => [$o->customer_name, $o->customer_phone ?? '—', $o->address])->values()->all();
        return ['columns' => ['مشتری', 'تلفن', 'آدرس'], 'rows' => $rows,
            'note' => 'آدرس‌هایی که مشتریان هنگام ثبت سفارش وارد کرده‌اند.'];
    }
}
