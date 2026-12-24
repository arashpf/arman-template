<?php
namespace App\Filament\Customer\Pages;
use App\Support\ClientPermissions;
use Filament\Pages\Page;
use App\Models\Order;
use Illuminate\Support\Facades\Schema;
/** v19 PDF-model customer page: صورتحساب‌ها. Real data, own site only. */
class CustomerInvoices extends Page
{
    use ClientSite;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-text';
    protected static ?string $navigationLabel = 'صورتحساب‌ها';
    protected static ?string $title = 'صورتحساب‌ها';
    protected static string|\UnitEnum|null $navigationGroup = 'مالی';
    protected static ?int $navigationSort = 2;
    protected string $view = 'filament.customer.simple-list';
    public static function canAccess(): bool { return ClientPermissions::currentClientCan('finance', 'view'); }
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
        $rows = $this->scopeSite(Order::query(), 'orders')->latest('id')->limit(100)->get()
            ->map(fn ($o) => [$o->number ?? ('#'.$o->id), $o->customer_name,
                number_format((int) $o->total).' تومان', $o->status,
                optional($o->created_at)->format('Y-m-d')])->all();
        return ['columns' => ['شماره صورتحساب/سفارش', 'مشتری', 'مبلغ', 'وضعیت', 'تاریخ'], 'rows' => $rows,
            'note' => 'صورتحساب هر سفارش با همان شماره سفارش صادر می‌شود.'];
    }
}
