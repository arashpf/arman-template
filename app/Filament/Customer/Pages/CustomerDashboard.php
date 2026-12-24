<?php
namespace App\Filament\Customer\Pages;

use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\ShippingMethod;
use App\Models\User;
use App\Support\ClientPermissions;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Schema;

/**
 * v19 PDF-model dashboard: activation steps, headline stats and order
 * count/amount by status — real data of the customer's own site only,
 * every block gated by the per-site permission matrix (fix46 rule kept:
 * denied modules are not even queried).
 */
class CustomerDashboard extends Page
{
    use ClientSite;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-home';
    protected static ?string $navigationLabel = 'پیشخوان';
    protected static ?string $title = 'پیشخوان';
    protected static string|\UnitEnum|null $navigationGroup = 'پیشخوان';
    protected static ?int $navigationSort = 1;
    protected string $view = 'filament.customer.dashboard';

    public function mount(): void { abort_unless(static::canAccess(), 403); $this->clientSite(); }

    public function moduleAccess(): array
    {
        $matrix = ClientPermissions::forSite($this->clientSite());
        $access = [];
        foreach (array_keys(ClientPermissions::MODULES) as $module) {
            $access[$module] = ClientPermissions::allows($matrix, $module, 'view');
        }
        return $access;
    }

    protected function scopeSite($q, string $table)
    {
        $site = $this->clientSite();
        if (!$site) return $q->whereRaw('1 = 0');
        return $site->is_primary
            ? $q->where(fn ($w) => $w->whereNull("{$table}.site_id")->orWhere("{$table}.site_id", $site->id))
            : $q->where("{$table}.site_id", $site->id);
    }

    public function getStats(): array
    {
        $site = $this->clientSite();
        $can = $this->moduleAccess();
        $stats = ['site' => $site?->name, 'domain' => $site?->domain, 'can' => $can,
            'orders' => 0, 'orders_today' => 0, 'successful_orders' => 0, 'revenue' => 0,
            'products' => 0, 'customers' => 0, 'buckets' => [], 'steps' => []];
        try {
            if ($can['products'] && Schema::hasTable('products')) {
                $stats['products'] = $this->scopeSite(Product::query(), 'products')->count();
            }
            if ($can['customers'] && Schema::hasTable('users')) {
                $q = User::where('role', 'customer');
                if (Schema::hasColumn('users', 'site_id')) $q = $this->scopeSite($q, 'users');
                $stats['customers'] = $q->count();
            }
            if ($can['orders'] && Schema::hasTable('orders')) {
                $q = $this->scopeSite(Order::query(), 'orders');
                $stats['orders'] = (clone $q)->count();
                $stats['orders_today'] = (clone $q)->whereDate('created_at', today())->count();
                $stats['successful_orders'] = (clone $q)
                    ->whereIn('status', ['paid', 'confirmed', 'processing', 'shipped', 'delivered', 'completed'])->count();
                if ($can['reports']) {
                    $stats['revenue'] = (int) (clone $q)->where('status', '!=', 'cancelled')->sum('total');
                }
                // PDF status buckets: count + amount, last 30 days.
                $recent = (clone $q)->where('created_at', '>=', now()->subDays(30));
                $defs = [
                    ['لغو شده', ['cancelled', 'refunded'], '#dc2626'],
                    ['در انتظار تایید / پرداخت ناموفق', ['pending', 'unpaid', 'failed'], '#ea580c'],
                    ['در حال ارسال / در حال پردازش', ['paid', 'confirmed', 'processing', 'shipped'], '#2563eb'],
                    ['تحویل داده شده', ['delivered', 'completed'], '#16a34a'],
                ];
                foreach ($defs as [$label, $statuses, $color]) {
                    $bq = (clone $recent)->whereIn('status', $statuses);
                    $stats['buckets'][] = ['label' => $label, 'color' => $color,
                        'count' => (clone $bq)->count(),
                        'amount' => $can['reports'] ? (int) (clone $bq)->sum('total') : null];
                }
            }
            $stats['steps'] = $this->activationSteps($can, $stats);
        } catch (\Throwable) {
        }
        return $stats;
    }

    /** PDF «مراحل فعال‌سازی» adapted to a delivered independent site. */
    protected function activationSteps(array $can, array $stats): array
    {
        $steps = [];
        if ($can['settings'] ?? false) {
            $prefix = $this->sitePrefix();
            $done = trim((string) Setting::get($prefix.'site_name')) !== ''
                && trim((string) Setting::get($prefix.'phone')) !== ''
                && trim((string) Setting::get($prefix.'address')) !== '';
            $steps[] = ['تنظیمات عمومی', 'نام، توضیحات، آدرس و اطلاعات تماس سایت را کامل کنید.',
                $done, 'filament.customer.pages.customer-settings'];
        }
        if ($can['products'] ?? false) {
            $steps[] = ['افزودن محصول', 'محصولات خود را اضافه کنید تا روی سایت دیده شوند.',
                $stats['products'] > 0, 'filament.customer.resources.products.index'];
        }
        if ($can['orders'] ?? false) {
            $shipping = Schema::hasTable('shipping_methods')
                && $this->scopeSite(ShippingMethod::query()->where('is_active', true), 'shipping_methods')->exists();
            $steps[] = ['روش‌های ارسال', 'روش ارسال فعال برای سفارش‌ها تعریف شده باشد.', $shipping, null];
            $prefix = $this->sitePrefix();
            $payment = trim((string) Setting::get($prefix.'commerce_payment_methods')) !== ''
                || trim((string) Setting::get($prefix.'zibal_merchant')) !== '';
            $steps[] = ['روش‌های پرداخت', 'روش پرداخت توسط مدیر سایت فعال می‌شود.', $payment, null];
        }
        return $steps;
    }
}
