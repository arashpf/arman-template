<?php
namespace App\Filament\Customer\Pages;
use App\Support\ClientPermissions;
use Filament\Pages\Page;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\Schema;
/** v19 PDF-model customer page: تاریخچه تراکنش‌ها. Real data, own site only. */
class CustomerTransactions extends Page
{
    use ClientSite;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';
    protected static ?string $navigationLabel = 'تاریخچه تراکنش‌ها';
    protected static ?string $title = 'تاریخچه تراکنش‌ها';
    protected static string|\UnitEnum|null $navigationGroup = 'مالی';
    protected static ?int $navigationSort = 3;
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
        if (!Schema::hasTable('wallet_transactions')) return ['columns' => [], 'rows' => []];
        $rows = $this->scopeSite(WalletTransaction::query()->with('user'), 'wallet_transactions')
            ->latest('id')->limit(100)->get()
            ->map(fn ($t) => [$t->user?->name ?? '—', $t->type,
                number_format((int) $t->amount).' تومان',
                number_format((int) $t->balance_after).' تومان',
                optional($t->created_at)->format('Y-m-d H:i')])->all();
        return ['columns' => ['مشتری', 'نوع', 'مبلغ', 'موجودی پس از تراکنش', 'تاریخ'], 'rows' => $rows];
    }
}
