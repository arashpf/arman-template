<?php
namespace Tests\Feature;

use App\Filament\Customer\Pages\CustomerContent;
use App\Models\Comment;
use App\Models\ContactMessage;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Site;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Support\ClientPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** v19: customer panel matches the PDF model structure/menu/labels. */
class V19CustomerPanelPdfTest extends TestCase
{
    use RefreshDatabase;

    private function siteWithClient(array $levels = []): array
    {
        $site = Site::create(['name' => 'میهن', 'domain' => 'mihan'.uniqid().'.example.com',
            'is_primary' => false, 'is_active' => true]);
        $client = User::create(['name' => 'مشتری', 'email' => 'c'.uniqid().'@example.com',
            'password' => 'password123', 'role' => 'customer']);
        $client->sites()->attach($site->id, ['role' => 'client']);
        if ($levels !== []) ClientPermissions::setForSite($site, $levels);
        return [$site, $client];
    }

    private function order(Site $site, string $status, int $total, string $name = 'خریدار'): Order
    {
        return Order::create(['site_id' => $site->id, 'number' => 'A'.uniqid(),
            'status' => $status, 'customer_name' => $name,
            'customer_email' => uniqid().'@example.com', 'customer_phone' => '09120000000',
            'address' => 'تهران', 'total' => $total, 'subtotal' => $total]);
    }

    public function test_pdf_menu_labels_and_homepage_content_hidden_by_default(): void
    {
        [$site, $client] = $this->siteWithClient(ClientPermissions::presets()['shop'][1]);
        Product::create(['title' => 'سنگ‌شکن', 'slug' => 'jaw', 'site_id' => $site->id, 'is_published' => true]);

        $r = $this->actingAs($client, 'customer')->get('/customer/customer-dashboard')->assertOk();
        foreach (['پیشخوان', 'سفارش‌های ثبت شده', 'سبد خریدهای رها شده', 'پرداخت‌های سفارش‌ها',
                  'لیست محصولات', 'ورود دسته‌ای محصولات', 'دسته‌های کالا', 'نظرهای محصولات',
                  'لیست مشتریان', 'آدرس‌های مشتریان', 'کدهای تخفیف', 'بازگشت وجه',
                  'لیست صفحه‌ها', 'نظرات', 'وبلاگ', 'اشتراک‌ها', 'صورتحساب‌ها',
                  'تاریخچه تراکنش‌ها', 'مشخصات فاکتور رسمی', 'کیف پول',
                  'گزارش فروش', 'گزارش محصولات', 'گزارش مشتریان',
                  'راهنما', 'درخواست‌های پشتیبانی', 'تنظیمات', 'آخرین فعالیت‌ها',
                  'مراحل فعال‌سازی فروشگاه', 'آموزش‌های کار با پنل فروشگاه'] as $label) {
            $r->assertSee($label);
        }
        $r->assertDontSee('محتوای سایت من');
        $this->assertFalse(CustomerContent::canAccess());
        $this->get('/customer/customer-content')->assertForbidden();
    }

    public function test_presets_and_defaults_do_not_grant_homepage(): void
    {
        $this->assertSame('none', ClientPermissions::defaults()['homepage']);
        $this->assertSame('none', ClientPermissions::presets()['content'][1]['homepage']);
        $this->assertSame('none', ClientPermissions::presets()['shop'][1]['homepage']);
        $this->assertNotSame('none', ClientPermissions::presets()['manager'][1]['homepage']);
        // Old saved matrix without new modules: new modules stay off.
        $old = ClientPermissions::sanitize(['products' => 'edit', 'homepage' => 'edit']);
        $this->assertSame('none', $old['finance']);
        $this->assertSame('edit', $old['homepage']); // manual choice preserved
    }

    public function test_new_sections_permission_gated_and_site_scoped(): void
    {
        [$site, $client] = $this->siteWithClient(ClientPermissions::presets()['shop'][1]);
        $other = Site::create(['name' => 'دیگر', 'domain' => 'o.example.com',
            'is_primary' => false, 'is_active' => true]);
        $mine = $this->order($site, 'paid', 500000, 'خریدار من');
        $theirs = $this->order($other, 'paid', 900000, 'خریدار دیگر');
        Payment::create(['order_id' => $mine->id, 'site_id' => $site->id, 'gateway' => 'zibal',
            'amount' => 500000, 'status' => 'paid']);
        Payment::create(['order_id' => $theirs->id, 'site_id' => $other->id, 'gateway' => 'zibal',
            'amount' => 900000, 'status' => 'paid']);
        ContactMessage::create(['site_id' => $site->id, 'name' => 'پیام من', 'message' => 'سلام']);
        ContactMessage::create(['site_id' => $other->id, 'name' => 'پیام دیگر', 'message' => 'سلام']);
        Comment::create(['site_id' => $site->id, 'commentable_type' => Product::class,
            'commentable_id' => 1, 'name' => 'نظر من', 'body' => 'خوب', 'status' => 'pending']);
        Comment::create(['site_id' => $other->id, 'commentable_type' => Product::class,
            'commentable_id' => 1, 'name' => 'نظر دیگر', 'body' => 'خوب', 'status' => 'pending']);

        $this->actingAs($client, 'customer')
            ->get('/customer/customer-payments')->assertOk()
            ->assertSee('500,000')->assertDontSee('900,000');
        $this->get('/customer/contact-messages')->assertOk()
            ->assertSee('پیام من')->assertDontSee('پیام دیگر');
        $this->get('/customer/comments')->assertOk()
            ->assertSee('نظر من')->assertDontSee('نظر دیگر');
        $this->get('/customer/customer-addresses')->assertOk()
            ->assertSee('خریدار من')->assertDontSee('خریدار دیگر');

    }

    public function test_content_preset_closes_finance_and_orders_by_direct_url(): void
    {
        [, $client] = $this->siteWithClient(ClientPermissions::presets()['content'][1]);
        $this->actingAs($client, 'customer');
        $this->get('/customer/customer-payments')->assertForbidden();
        $this->get('/customer/customer-invoices')->assertForbidden();
        $this->get('/customer/customer-transactions')->assertForbidden();
        $this->get('/customer/customer-activity')->assertForbidden();
        $this->get('/customer/customer-product-import')->assertOk();
    }

    public function test_dashboard_stats_and_buckets_from_real_site_data(): void
    {
        [$site, $client] = $this->siteWithClient(ClientPermissions::presets()['shop'][1]);
        $other = Site::create(['name' => 'دیگر', 'domain' => 'o.example.com',
            'is_primary' => false, 'is_active' => true]);
        $this->order($site, 'delivered', 100000);
        $this->order($site, 'cancelled', 200000);
        $this->order($site, 'pending', 300000);
        $this->order($other, 'delivered', 999000);
        Product::create(['title' => 'الف', 'slug' => 'a', 'site_id' => $site->id, 'is_published' => true]);
        Product::create(['title' => 'ب', 'slug' => 'b', 'site_id' => $other->id, 'is_published' => true]);

        $r = $this->actingAs($client, 'customer')->get('/customer/customer-dashboard')->assertOk();
        $r->assertSee('سفارش‌های موفق')->assertSee('تحویل داده شده')
          ->assertSee('در انتظار تایید / پرداخت ناموفق')->assertSee('لغو شده')
          ->assertSee('400,000')   // revenue: delivered+pending of own site
          ->assertDontSee('999,000');
    }

    public function test_finance_records_are_view_only_for_customer(): void
    {
        [$site, $client] = $this->siteWithClient(ClientPermissions::presets()['manager'][1]);
        $tx = WalletTransaction::create(['site_id' => $site->id, 'user_id' => $client->id,
            'type' => 'credit', 'amount' => 1000, 'balance_after' => 1000]);
        $this->assertTrue($client->can('viewAny', WalletTransaction::class));
        $this->assertFalse($client->can('update', $tx));
        $this->assertFalse($client->can('create', WalletTransaction::class));
        $this->actingAs($client, 'customer')
            ->get('/customer/customer-invoice-settings')->assertOk()
            ->assertSee('مشخصات فاکتور رسمی');
    }
}
