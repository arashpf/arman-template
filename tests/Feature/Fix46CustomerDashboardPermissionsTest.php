<?php
namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\Site;
use App\Models\User;
use App\Support\ClientPermissions;
use App\Support\CurrentSite;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * fix46: the customer dashboard must respect the v18 permission matrix.
 * With the «فقط محتوا» preset (orders/customers/coupons/reports denied)
 * it showed the orders button and orders/revenue/customers stat cards;
 * denied modules now contribute no cards, no links and no numbers.
 */
class Fix46CustomerDashboardPermissionsTest extends TestCase
{
    use RefreshDatabase;

    private function siteWithClientPreset(string $preset): array
    {
        $site = Site::create(['name' => 'میهن', 'domain' => 'mihan.example.com',
            'is_primary' => false, 'is_active' => true]);
        $client = User::create(['name' => 'مشتری', 'email' => 'c'.uniqid().'@example.com',
            'password' => 'password123', 'role' => 'customer']);
        $client->sites()->attach($site->id, ['role' => 'client']);
        ClientPermissions::setForSite($site, ClientPermissions::presets()[$preset][1]);

        Product::create(['title' => 'سنگ‌شکن فکی', 'slug' => 'jaw-'.uniqid(),
            'site_id' => $site->id, 'is_published' => true]);
        Order::create(['number' => 'A-'.uniqid(), 'status' => 'paid', 'site_id' => $site->id,
            'customer_name' => 'خریدار', 'total' => 777000]);
        User::create(['name' => 'خریدار', 'email' => 'b'.uniqid().'@example.com',
            'password' => 'password123', 'role' => 'customer', 'site_id' => $site->id]);

        CurrentSite::set($site);
        return [$site, $client];
    }

    public function test_content_only_dashboard_hides_denied_modules(): void
    {
        [, $client] = $this->siteWithClientPreset('content');

        $response = $this->actingAs($client, 'customer')
            ->get('/customer/customer-dashboard')->assertOk();

        // Allowed info still shows: site identity + products.
        $response->assertSee('میهن');
        $response->assertSee('تعداد محصولات');

        // Denied modules: no cards, no numbers, no orders button/link.
        $response->assertDontSee('سفارش‌های موفق');
        $response->assertDontSee('سفارش‌های موفق');
        $response->assertDontSee('مبلغ سفارش‌ها');
        $response->assertDontSee('777,000');
        $response->assertDontSee('مشتری ثبت‌نام‌کرده');
        $response->assertDontSee('/customer/orders');
    }

    public function test_shop_dashboard_still_shows_sales_stats(): void
    {
        [, $client] = $this->siteWithClientPreset('shop');

        $response = $this->actingAs($client, 'customer')
            ->get('/customer/customer-dashboard')->assertOk();

        $response->assertSee('مراحل فعال‌سازی فروشگاه');
        $response->assertSee('سفارش‌های موفق');
        $response->assertSee('مبلغ سفارش‌ها');
        $response->assertSee('777,000');
        $response->assertSee('مشتریان');
        $response->assertSee('/customer/orders');
    }

    public function test_revenue_needs_reports_as_well_as_orders(): void
    {
        [$site, $client] = $this->siteWithClientPreset('shop');
        ClientPermissions::setForSite($site, array_merge(
            ClientPermissions::presets()['shop'][1], ['reports' => 'none']));

        $response = $this->actingAs($client, 'customer')
            ->get('/customer/customer-dashboard')->assertOk();

        $response->assertSee('سفارش‌های موفق');
        $response->assertDontSee('مبلغ سفارش‌ها');
        $response->assertDontSee('777,000');
        // The reports page itself is closed too.
        $this->get('/customer/customer-reports')->assertForbidden();
    }

    public function test_reports_without_orders_does_not_leak_sales(): void
    {
        [$site, $client] = $this->siteWithClientPreset('content');
        ClientPermissions::setForSite($site, array_merge(
            ClientPermissions::presets()['content'][1], ['reports' => 'view']));

        $this->actingAs($client, 'customer')
            ->get('/customer/customer-reports')->assertForbidden();
    }
}
