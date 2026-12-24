<?php
namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\Course;
use App\Models\EmailCampaign;
use App\Models\EmailCampaignRecipient;
use App\Models\Lesson;
use App\Models\NewsletterSubscriber;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentReconciliationIssue;
use App\Models\Product;
use App\Models\RestaurantMenuItem;
use App\Models\RestaurantTable;
use App\Models\Setting;
use App\Models\ShippingMethod;
use App\Models\User;
use App\Services\CampaignService;
use App\Services\Commerce\GiftCardService;
use App\Services\Commerce\LoyaltyService;
use App\Services\Commerce\PaymentReconciliationService;
use App\Services\Commerce\WalletService;
use App\Services\CourseService;
use App\Services\OrderService;
use App\Services\ProductSearchService;
use App\Services\TableOrderService;
use App\Services\WordPressImporter;
use App\Services\ZibalGateway;
use App\Support\Cart;
use App\Support\GrowthModules;
use Database\Seeders\CmsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * V6 section B: commerce edges, paid courses, table payment, HTML
 * campaigns, loyalty expiry, faceted search, WordPress import.
 * Route-level tests for /search/suggest, /campaign/open|click,
 * /restaurant/order/{n}/pay and /admin/wordpress-import assume the
 * coordinator registered routes/v6-commerce.php (see v6 notes).
 */
class V6CommerceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SettingsSeeder::class);
        $this->seed(CmsSeeder::class);
        Setting::set('commerce_cart_enabled', '1', 'commerce');
        Setting::set('commerce_payment_methods', json_encode(['zibal', 'offline', 'cod']), 'commerce');
        ShippingMethod::create(['title' => 'پستی', 'cost' => 0, 'is_active' => true]);
    }

    private function product(array $attributes = []): Product
    {
        return Product::create(array_merge([
            'title' => 'محصول تست', 'price' => 100000, 'is_published' => true,
            'manage_stock' => true, 'stock' => 5,
        ], $attributes));
    }

    private function orderFromCart(Product $product, int $qty = 1, string $method = 'zibal',
        ?User $user = null, ?string $key = null, array $split = []): Order
    {
        Cart::clear();
        Cart::add($product, $qty);
        return OrderService::createFromCart([
            'customer_name' => 'علی رضایی', 'customer_email' => 'ali@example.com',
            'customer_phone' => '09120000000', 'city' => 'تهران',
        ], $method, null, $user, $key, $split);
    }

    private function payGateway(Order $order, string $authority): Payment
    {
        $payment = $order->payments()->create([
            'site_id' => $order->site_id, 'gateway' => 'zibal',
            'amount' => $order->balanceDue(), 'status' => 'paid', 'authority' => $authority,
        ]);
        OrderService::markPaid($order, $payment);
        return $payment;
    }

    public function test_order_creation_is_idempotent_by_key(): void
    {
        $product = $this->product();
        $first = $this->orderFromCart($product, 1, 'offline', null, 'checkout-key-1');
        $second = $this->orderFromCart($product, 1, 'offline', null, 'checkout-key-1');
        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, Order::count());
    }

    public function test_last_unit_cannot_be_oversold_at_payment_time(): void
    {
        $product = $this->product(['stock' => 1]);
        $a = $this->orderFromCart($product);
        $b = $this->orderFromCart($product);
        $this->payGateway($a, 'track-a');
        $this->assertSame(0, $product->fresh()->stock);
        // Second payment is recorded (money was taken) but stock never
        // goes negative and the shortage is flagged for reconciliation.
        $this->payGateway($b, 'track-b');
        $this->assertSame(0, $product->fresh()->stock);
        $this->assertNotEmpty(((array) $b->fresh()->checkout_fields)['_stock_shortage'] ?? []);
        PaymentReconciliationService::scan();
        $this->assertDatabaseHas('payment_reconciliation_issues', [
            'order_id' => $b->id, 'type' => 'stock_shortage', 'status' => 'open',
        ]);
    }

    public function test_cod_checkout_locks_stock_and_rejects_second_buyer(): void
    {
        $product = $this->product(['stock' => 1]);
        $this->orderFromCart($product, 1, 'cod');
        $this->assertSame(0, $product->fresh()->stock);
        $this->expectException(\RuntimeException::class);
        $this->orderFromCart($product, 1, 'cod');
    }

    public function test_duplicate_gateway_callback_is_idempotent(): void
    {
        Setting::set('zibal_merchant', 'test-merchant', 'commerce');
        $product = $this->product();
        $order = $this->orderFromCart($product);
        $payment = $order->payments()->create([
            'site_id' => $order->site_id, 'gateway' => 'zibal',
            'amount' => $order->total, 'status' => 'pending', 'authority' => '987654',
        ]);
        Http::fake(['*' => Http::response([
            'result' => 100, 'amount' => $order->total * 10, 'refNumber' => 'REF-1',
        ])]);
        $gateway = app(ZibalGateway::class);
        $first = $gateway->verify('987654');
        OrderService::markPaid($order, $first);
        $second = $gateway->verify('987654');
        OrderService::markPaid($order->fresh(), $second);
        $this->assertSame($payment->id, $second->id);
        $this->assertSame((int) $order->total, (int) $order->fresh()->paid_amount);
        $this->assertSame(4, $product->fresh()->stock); // decremented once
        $this->assertNotNull($order->fresh()->invoice_number);
    }

    public function test_invoice_numbers_are_sequential_and_unique(): void
    {
        $product = $this->product();
        $a = $this->orderFromCart($product);
        $b = $this->orderFromCart($product);
        $this->assertNull($a->invoice_number); // not burned before payment
        $this->payGateway($a, 'inv-a');
        $this->payGateway($b, 'inv-b');
        $this->assertMatchesRegularExpression('/^INV-\d{4}-000001$/', $a->fresh()->invoice_number);
        $this->assertMatchesRegularExpression('/^INV-\d{4}-000002$/', $b->fresh()->invoice_number);
    }

    public function test_split_payment_and_cancel_refund_restores_everything_once(): void
    {
        $user = User::factory()->create();
        WalletService::credit($user, 30000, 'seed-wallet');
        LoyaltyService::earn($user, 100, 'seed-points');
        $card = GiftCardService::issue(50000);
        $product = $this->product(['price' => 100000]);

        $order = $this->orderFromCart($product, 1, 'zibal', $user, null, [
            'use_wallet' => true, 'gift_card_code' => $card->code, 'loyalty_points' => 100,
        ]);
        // loyalty: 100 points * 100 = 10000 (cap 20% ok), gift 50000, wallet 30000
        $this->assertSame(10000, $order->fresh()->loyalty_discount_amount);
        $this->assertSame(50000, $order->fresh()->gift_card_amount);
        $this->assertSame(30000, $order->fresh()->wallet_amount);
        $this->assertSame(10000, $order->fresh()->balanceDue());
        $this->assertSame(0, WalletService::balance($user));
        $this->payGateway($order, 'split-rest');
        $this->assertTrue($order->fresh()->isPaid());
        $this->assertSame(4, $product->fresh()->stock);
        $earnedBalance = LoyaltyService::balance($user); // 0 after redeem + earn on 100000

        $cancelled = OrderService::cancelAndRefund($order->fresh(), null, 'انصراف مشتری');
        $this->assertSame('refunded', $cancelled->status);
        $this->assertSame(100000, (int) $cancelled->refund_amount);
        $this->assertSame(5, $product->fresh()->stock);
        $this->assertSame(30000, WalletService::balance($user));
        $this->assertSame(50000, GiftCardService::findByCode($card->code)->balance);
        // redeemed 100 restored, earned clawed back
        $this->assertSame(100, LoyaltyService::balance($user));
        $this->assertGreaterThanOrEqual(0, $earnedBalance);

        // Second refund is a no-op everywhere.
        OrderService::cancelAndRefund($order->fresh());
        $this->assertSame(30000, WalletService::balance($user));
        $this->assertSame(50000, GiftCardService::findByCode($card->code)->balance);
        $this->assertSame(100, LoyaltyService::balance($user));
        $this->assertSame(5, $product->fresh()->stock);
        $this->assertSame(1, Payment::where('gateway', 'refund')->count());
    }

    public function test_reconciliation_flags_mismatches_and_resolves(): void
    {
        $product = $this->product();
        $order = $this->orderFromCart($product);
        $order->forceFill(['paid_at' => now(), 'paid_amount' => 12345])->saveQuietly();
        $result = PaymentReconciliationService::scan();
        // paid_without_payment is the single critical issue; the amount
        // mismatch for the same order is de-duplicated into it.
        $this->assertGreaterThanOrEqual(1, $result['open']);
        $this->assertDatabaseHas('payment_reconciliation_issues', ['order_id' => $order->id, 'type' => 'paid_without_payment']);
        // Re-scan does not duplicate.
        $count = PaymentReconciliationIssue::count();
        PaymentReconciliationService::scan();
        $this->assertSame($count, PaymentReconciliationIssue::count());
    }

    public function test_paid_course_activates_only_after_payment(): void
    {
        GrowthModules::setEnabled('courses', true);
        $course = Course::create(['title' => 'دوره پولی', 'price' => 200000, 'is_published' => true]);
        Lesson::create(['course_id' => $course->id, 'title' => 'درس ۱', 'is_published' => true,
            'quiz' => [['question' => '۲+۲؟', 'options' => ['۳', '۴'], 'correct' => 1]]]);

        $result = CourseService::purchase($course, ['name' => 'سارا', 'email' => 'sara@example.com']);
        $enrollment = $result['enrollment'];
        $this->assertSame('pending_payment', $enrollment->status);
        $this->assertFalse($enrollment->isActive());
        $this->get('/learn/'.$enrollment->access_token)->assertRedirect();

        $this->payGateway($result['order'], 'course-track');
        $enrollment->refresh();
        $this->assertTrue($enrollment->isActive());
        $this->assertSame('paid', $enrollment->source);
        $this->get('/learn/'.$enrollment->access_token)->assertOk();

        // Quiz + progress + certificate still work.
        $lesson = $course->lessons()->first();
        $attempt = CourseService::submitQuiz($enrollment, $lesson, [0 => 1]);
        $this->assertTrue($attempt->passed);
        $this->assertSame(100, $enrollment->fresh()->progress_percent);
        $this->assertNotNull($enrollment->fresh()->certificate_code);
    }

    public function test_free_course_and_manual_grant_activate_immediately(): void
    {
        $free = Course::create(['title' => 'رایگان', 'price' => 0, 'is_published' => true]);
        $result = CourseService::purchase($free, ['name' => 'رضا', 'email' => 'reza@example.com']);
        $this->assertTrue($result['enrollment']->isActive());
        $this->assertNull($result['order']);

        $paid = Course::create(['title' => 'پولی', 'price' => 100000, 'is_published' => true]);
        $admin = User::factory()->admin()->create();
        $granted = CourseService::grantManual($paid, ['name' => 'مریم', 'email' => 'maryam@example.com'], $admin->id);
        $this->assertTrue($granted->isActive());
        $this->assertSame('manual', $granted->source);
    }

    public function test_table_qr_and_table_payment_flow(): void
    {
        GrowthModules::setEnabled('restaurant', true);
        $table = RestaurantTable::create(['name' => 'میز ۳', 'is_active' => true]);
        $this->assertStringStartsWith('<svg', $table->qrSvg());
        $item = RestaurantMenuItem::create(['title' => 'کباب', 'category' => 'اصلی', 'price' => 300000, 'is_available' => true]);

        $order = TableOrderService::place($table, [$item->id => 2], ['name' => 'مهمان', 'payment_method' => 'zibal']);
        $this->assertSame(600000, $order->total);
        $this->assertSame('unpaid', $order->payment_status);
        $linked = TableOrderService::paymentOrder($order, 'zibal');
        $this->payGateway($linked, 'table-track');
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertTrue($order->fresh()->isPaid());

        // Kitchen flow with timestamps.
        TableOrderService::transition($order->fresh(), 'preparing');
        $this->assertNotNull($order->fresh()->preparing_at);
        TableOrderService::transition($order->fresh(), 'ready');
        $this->assertNotNull($order->fresh()->ready_at);
    }

    public function test_campaign_html_signed_unsubscribe_and_privacy_stats(): void
    {
        Mail::fake();
        config(['mail.default' => 'smtp', 'mail.from.address' => 'shop@example.com']);
        NewsletterSubscriber::create([
            'email' => 'sub@example.com', 'name' => 'مشترک', 'token' => 'tok',
            'confirmed_at' => now(),
        ]);
        $campaign = EmailCampaign::create([
            'name' => 'تست', 'subject' => 'سلام {{ name }}', 'body' => 'متن ساده',
            'body_html' => '<p>سلام {{ name }}</p><script>alert(1)</script><a href="https://example.com/offer">پیشنهاد</a>',
            'segment' => ['audience' => 'subscribers'], 'status' => 'draft',
        ]);
        CampaignService::queue($campaign);
        CampaignService::sendPending($campaign->fresh());
        $recipient = EmailCampaignRecipient::firstOrFail();
        $this->assertSame('sent', $recipient->status);

        // No duplicate send to the same subscriber in the same campaign.
        CampaignService::sendPending($campaign->fresh());
        $this->assertSame(1, EmailCampaignRecipient::count());
        $this->expectException(\RuntimeException::class);
        try {
            CampaignService::queue($campaign->fresh());
        } catch (\RuntimeException $e) {
            // HTML is sanitized and links go through the signed tracker.
            $html = CampaignService::renderHtml($campaign, $recipient, ['name' => 'مشترک']);
            $this->assertStringNotContainsString('<script', $html);
            $this->assertStringContainsString('/campaign/click/', $html);

            // Signed unsubscribe works, tampered does not.
            $url = CampaignService::unsubscribeUrl($recipient);
            $this->get($url)->assertRedirect();
            $this->assertNotNull(NewsletterSubscriber::first()->unsubscribed_at);
            $this->get('/campaign/unsubscribe/'.$recipient->token)->assertForbidden();
            throw $e;
        }
    }

    public function test_campaign_open_click_stats_without_ip(): void
    {
        $campaign = EmailCampaign::create([
            'name' => 'آمار', 'subject' => 'س', 'body' => 'ب', 'status' => 'sent',
        ]);
        $recipient = EmailCampaignRecipient::create([
            'campaign_id' => $campaign->id, 'email' => 'a@example.com', 'status' => 'sent',
        ]);
        $this->assertNotEmpty($recipient->tracking_token);
        $openUrl = CampaignService::openPixelUrl($recipient);
        $this->get($openUrl)->assertOk()->assertHeader('Content-Type', 'image/gif');
        $this->get($openUrl)->assertOk();
        $this->assertSame(1, $recipient->fresh()->open_count); // unique open
        $this->assertSame(1, $campaign->fresh()->opens_count);

        $clickUrl = \Illuminate\Support\Facades\URL::signedRoute('campaign.click', [
            'token' => $recipient->tracking_token, 'url' => 'https://example.com/x',
        ]);
        $this->get($clickUrl)->assertRedirect('https://example.com/x');
        $this->assertSame(1, $campaign->fresh()->clicks_count);
        // Unsigned tracking is rejected.
        $this->get('/campaign/open/'.$recipient->tracking_token)->assertForbidden();
    }

    public function test_loyalty_expiry_removes_only_unspent_remainder(): void
    {
        $user = User::factory()->create();
        Setting::set('loyalty_expiry_days', '30', 'commerce');
        $lot = LoyaltyService::earn($user, 100, 'lot-1');
        $this->assertNotNull($lot->fresh()->expires_at);
        LoyaltyService::redeem($user, 40, 'spend-1');
        $this->assertSame(60, $lot->fresh()->remaining_points);

        $this->travel(31)->days();
        $result = LoyaltyService::expireDue();
        $this->assertSame(60, $result['points']);
        $this->assertSame(0, LoyaltyService::balance($user));
        $this->assertDatabaseHas('loyalty_points', ['type' => 'expire', 'points' => -60]);
        // Idempotent.
        $this->assertSame(0, LoyaltyService::expireDue()['points']);
        $this->travelBack();
    }

    public function test_faceted_product_search_and_suggest(): void
    {
        $cat = Category::create(['name' => 'ابزار', 'slug' => 'tools', 'type' => 'product', 'is_active' => true]);
        $cheap = $this->product(['title' => 'دریل ارزان', 'price' => 50000, 'category_id' => $cat->id,
            'specs' => [['label' => 'رنگ', 'value' => 'قرمز']]]);
        $expensive = $this->product(['title' => 'دریل گران', 'price' => 500000, 'category_id' => $cat->id,
            'stock' => 0, 'specs' => [['label' => 'رنگ', 'value' => 'آبی']]]);

        $filters = ProductSearchService::filters([
            'category' => 'tools', 'max_price' => 100000, 'in_stock' => '1',
            'spec_label' => 'رنگ', 'spec_value' => 'قرمز', 'sort' => 'price_asc',
        ]);
        $results = ProductSearchService::paginate($filters);
        $this->assertSame([$cheap->id], $results->pluck('id')->all());

        $sorted = ProductSearchService::paginate(ProductSearchService::filters(['sort' => 'price_desc']));
        $this->assertSame($expensive->id, $sorted->first()->id);

        $this->getJson('/search/suggest?q=دریل')->assertOk()
            ->assertJsonFragment(['title' => 'دریل ارزان']);
        // Unified search includes courses section data.
        GrowthModules::setEnabled('courses', true);
        Course::create(['title' => 'دریل‌کاری حرفه‌ای', 'price' => 0, 'is_published' => true]);
        $this->get('/search?q=دریل')->assertOk()->assertSee('دریل‌کاری حرفه‌ای');
    }

    public function test_wordpress_import_dedupes_and_sanitizes(): void
    {
        $xml = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0" xmlns:wp="http://wordpress.org/export/1.2/" xmlns:content="http://purl.org/rss/1.0/modules/content/" xmlns:excerpt="http://wordpress.org/export/1.2/excerpt/">
<channel>
<title>سایت قدیمی</title><link>https://old.example.com</link>
<wp:base_site_url>https://old.example.com</wp:base_site_url>
<wp:category><wp:term_id>3</wp:term_id><wp:category_nicename>news</wp:category_nicename><wp:cat_name><![CDATA[اخبار]]></wp:cat_name></wp:category>
<item><title>مقاله اول</title><guid>https://old.example.com/?p=10</guid>
<content:encoded><![CDATA[<p>متن مقاله</p><script>alert(1)</script>[gallery ids="1"]]]></content:encoded>
<excerpt:encoded><![CDATA[خلاصه]]></excerpt:encoded>
<wp:post_id>10</wp:post_id><wp:post_name>first-post</wp:post_name>
<wp:status>publish</wp:status><wp:post_type>post</wp:post_type>
<wp:post_date_gmt>2025-01-01 10:00:00</wp:post_date_gmt>
<category domain="category" nicename="news">اخبار</category></item>
<item><title>درباره ما</title><guid>https://old.example.com/?page_id=11</guid>
<content:encoded><![CDATA[<p>صفحه درباره</p>]]></content:encoded>
<wp:post_id>11</wp:post_id><wp:post_name>about</wp:post_name>
<wp:status>draft</wp:status><wp:post_type>page</wp:post_type></item>
<item><title>عکس</title><guid>https://old.example.com/img.jpg</guid>
<wp:post_id>12</wp:post_id><wp:post_type>attachment</wp:post_type>
<wp:attachment_url>https://old.example.com/img.jpg</wp:attachment_url></item>
</channel></rss>
XML;
        $report = WordPressImporter::import($xml);
        $this->assertSame(3, $report['imported']); // category + post + page
        $this->assertSame(1, $report['skipped']);  // media download off by default
        $article = Article::where('slug', 'first-post')->firstOrFail();
        $this->assertTrue($article->is_published);
        $this->assertStringNotContainsString('<script', $article->body);
        $this->assertStringNotContainsString('[gallery', $article->body);
        $this->assertSame('اخبار', $article->category->name);

        // Re-import updates, never duplicates.
        $again = WordPressImporter::import($xml);
        $this->assertSame(0, $again['imported']);
        $this->assertSame(1, Article::where('slug', 'first-post')->count());

        // XXE is rejected outright.
        $this->expectException(\RuntimeException::class);
        WordPressImporter::import('<?xml version="1.0"?><!DOCTYPE rss [<!ENTITY xxe SYSTEM "file:///etc/passwd">]><rss><channel></channel></rss>');
    }
}
