<?php
namespace App\Filament\Customer\Pages;

use App\Models\User;
use App\Support\ClientPermissions;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Schema;

/** v14: customers of the customer's own site (read-only list). */
class CustomerList extends Page
{
    use ClientSite;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-users';
    protected static ?string $navigationLabel = 'لیست مشتریان';
    protected static ?string $title = 'لیست مشتریان';
    protected static string|\UnitEnum|null $navigationGroup = 'مشتریان';
    protected static ?int $navigationSort = 1;
    protected string $view = 'filament.customer.customers';

    /** v18: shown only when the builder granted this permission. */
    public static function canAccess(): bool
    {
        return ClientPermissions::currentClientCan('customers', 'view');
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }

    public function mount(): void { abort_unless(static::canAccess(), 403); $this->clientSite(); }

    public function getCustomers(): array
    {
        $site = $this->clientSite();
        try {
            if (!Schema::hasTable('users')) return [];
            // fix46: per-customer order counts only with orders access.
            $showOrders = ClientPermissions::currentClientCan('orders', 'view');
            $q = User::where('role', 'customer')->latest('id');
            if ($showOrders) $q->withCount('orders');
            if ($site) $q->where(fn ($w) => $site->is_primary ? $w->where('site_id', $site->id)->orWhereNull('site_id') : $w->where('site_id', $site->id));
            return $q->limit(100)->get()
                ->map(fn (User $u) => ['name' => $u->name, 'email' => $u->email,
                    'phone' => $u->phone ?? null, 'orders' => $showOrders ? $u->orders_count : '—',
                    'created_at' => optional($u->created_at)->format('Y-m-d')])->all();
        } catch (\Throwable) {
            return [];
        }
    }
}
