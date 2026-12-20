<?php
namespace Tests\Feature;

use App\Models\ApiToken;
use App\Models\Assignment;
use App\Models\Doctor;
use App\Models\DynamicPriceRule;
use App\Models\InboundWebhookEndpoint;
use App\Models\KitchenTicket;
use App\Models\Order;
use App\Models\Product;
use App\Models\Property;
use App\Models\Setting;
use App\Models\Site;
use App\Models\SparePart;
use App\Models\SubscriptionPlan;
use App\Models\TableOrder;
use App\Models\User;
use App\Models\Vendor;
use App\Services\Api\InboundWebhookService;
use App\Services\Api\PrivacyExportService;
use App\Services\Commerce\CommerceReportService;
use App\Services\Commerce\DigitalLicenseService;
use App\Services\Commerce\DynamicPricingService;
use App\Services\Commerce\RecommendationService;
use App\Services\Commerce\SubscriptionService;
use App\Services\Commerce\VendorService;
use App\Services\Industries\ClinicService;
use App\Services\Industries\IndustrialService;
use App\Services\Industries\KitchenService;
use App\Services\Industries\LearningService;
use App\Services\Industries\PropertyService;
use App\Services\Security\SecurityEventService;
use App\Services\StatusTransitionService;
use App\Support\CurrentSite;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

/**
 * V7 backend: marketplace, subscriptions, licenses, dynamic pricing,
 * industry modules, API v1 scopes, inbound webhooks, security events.
 * Route-level tests skip until the coordinator registers
 * routes/v7-backend.php in routes/web.php (see that file's header).
 */
class V7BackendTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        CurrentSite::reset();
        parent::tearDown();
    }

    private function enable(string ...$modules): void
    {
        foreach ($modules as $module) {
            Setting::set("module_{$module}_enabled", '1', 'modules');
        }
    }

    private function paidOrder(array $attributes = []): Order
    {
        return Order::create(array_merge([
            'number' => 'V7-'.uniqid(), 'status' => 'paid',
            'customer_name' => 'مشتری تست', 'total' => 100000,
            'paid_amount' => 100000, 'paid_at' => now(),
        ], $attributes));
    }

    // ---- Status guards -------------------------------------------------
    public function test_status_transition_guard_blocks_illegal_moves(): void
    {
        $this->assertTrue(StatusTransitionService::allowed('order', 'pending', 'paid'));
        $this->assertFalse(StatusTransitionService::allowed('order', 'delivered', 'pending'));
        $this->assertFalse(StatusTransitionService::allowed('order', 'refunded', 'paid'));
        $this->assertFalse(StatusTransitionService::allowed('lead', 'won', 'new'));
        $this->assertTrue(StatusTransitionService::allowed('lead', 'lost', 'contacted'));
        $this->assertFalse(StatusTransitionService::allowed('calendar_booking', 'done', 'confirmed'));
        // Custom order statuses pass through (backward compatibility).
        $this->assertTrue(StatusTransitionService::allowed('order', 'custom_state', 'paid'));
        $this->assertTrue(StatusTransitionService::allowed('order', 'paid', 'custom_state'));
        $this->expectException(RuntimeException::class);
        StatusTransitionService::assertAllowed('order', 'delivered', 'cancelled');
    }

    public function test_order_service_transition_is_guarded(): void
    {
        $order = $this->paidOrder(['status' => 'delivered']);
        $this->expectException(RuntimeException::class);
        \App\Services\OrderService::transition($order, 'pending');
    }

    // ---- Marketplace ----------------------------------------------------
    public function test_vendor_commission_accrues_once_and_payout_settles(): void
    {
        $this->enable('marketplace');
        $vendor = Vendor::create(['name' => 'فروشنده الف', 'commission_percent' => 10, 'status' => 'active']);
        $product = Product::create(['title' => 'کالای فروشنده', 'price' => 100000,
            'is_published' => true, 'vendor_id' => $vendor->id, 'cost_price' => 60000]);
        $order = $this->paidOrder();
        $order->items()->create(['product_id' => $product->id, 'title' => $product->title,
            'price' => 100000, 'quantity' => 1, 'total' => 100000]);

        $this->assertSame(1, VendorService::accrueForOrder($order));
        $this->assertSame(0, VendorService::accrueForOrder($order)); // idempotent
        $this->assertSame(90000, VendorService::availableBalance($vendor));
        $this->assertDatabaseHas('vendor_commissions', [
            'vendor_id' => $vendor->id, 'commission_amount' => 10000, 'vendor_amount' => 90000,
        ]);

        // Over-balance payout is rejected (financial guard).
        try {
            VendorService::requestPayout($vendor, 90001);
            $this->fail('over-balance payout must throw');
        } catch (RuntimeException) {
            $this->assertTrue(true);
        }
        $payout = VendorService::requestPayout($vendor, 90000, null, 'payout-key-1');
        $again = VendorService::requestPayout($vendor, 90000, null, 'payout-key-1');
        $this->assertSame($payout->id, $again->id); // idempotency key
        VendorService::transitionPayout($payout, 'approved');
        VendorService::transitionPayout($payout, 'paid', 'REF-1');
        $this->assertSame(0, VendorService::availableBalance($vendor));
        $this->assertDatabaseHas('vendor_commissions', ['status' => 'paid', 'payout_id' => $payout->id]);
        // Paid payout is terminal.
        $this->expectException(RuntimeException::class);
        VendorService::transitionPayout($payout, 'rejected');
    }

    public function test_vendor_accrual_skips_unpaid_orders_and_inactive_vendors(): void
    {
        $this->enable('marketplace');
        $vendor = Vendor::create(['name' => 'معلق', 'commission_percent' => 10, 'status' => 'suspended']);
        $product = Product::create(['title' => 'کالا', 'price' => 1000, 'is_published' => true, 'vendor_id' => $vendor->id]);
        $order = $this->paidOrder();
        $order->items()->create(['product_id' => $product->id, 'title' => 'کالا', 'price' => 1000, 'quantity' => 1, 'total' => 1000]);
        $this->assertSame(0, VendorService::accrueForOrder($order));
        $unpaid = $this->paidOrder(['status' => 'pending', 'paid_at' => null, 'paid_amount' => 0]);
        $unpaid->items()->create(['product_id' => $product->id, 'title' => 'کالا', 'price' => 1000, 'quantity' => 1, 'total' => 1000]);
        $vendor->update(['status' => 'active']);
        $this->assertSame(0, VendorService::accrueForOrder($unpaid));
    }

    // ---- Subscriptions + licenses ---------------------------------------
    public function test_subscription_lifecycle_trial_renew_cancel_expire(): void
    {
        $user = User::factory()->create();
        $plan = SubscriptionPlan::create(['name' => 'طلایی', 'price' => 50000,
            'interval_days' => 30, 'trial_days' => 7, 'is_active' => true]);
        $sub = SubscriptionService::subscribe($user, $plan);
        $this->assertSame('trialing', $sub->status);
        $this->assertTrue($sub->isUsable());
        // Renewal without confirmed payment is refused.
        try {
            SubscriptionService::renew($sub, false);
            $this->fail('unpaid renewal must throw');
        } catch (RuntimeException) {
            $this->assertTrue(true);
        }
        $end = $sub->current_period_end;
        SubscriptionService::renew($sub, true);
        $this->assertTrue($sub->fresh()->current_period_end->gt($end));
        $this->assertSame('active', $sub->fresh()->status);
        SubscriptionService::cancel($sub, true);
        $this->assertTrue($sub->fresh()->isUsable()); // until period end
        $sub->forceFill(['current_period_end' => now()->subDay()])->save();
        $result = SubscriptionService::processDue();
        $this->assertSame(1, $result['expired']);
        $this->assertFalse(SubscriptionService::userHasActive($user));
    }

    public function test_paid_plan_needs_confirmed_payment(): void
    {
        $user = User::factory()->create();
        $plan = SubscriptionPlan::create(['name' => 'پولی', 'price' => 1000, 'interval_days' => 30, 'is_active' => true]);
        $this->expectException(RuntimeException::class);
        SubscriptionService::subscribe($user, $plan, null, false);
    }

    public function test_digital_license_activation_limit_and_revoke(): void
    {
        [$license, $plain] = DigitalLicenseService::issue(null, null, null, 2);
        $this->assertDatabaseMissing('digital_licenses', ['key_hash' => $plain]);
        DigitalLicenseService::activate($plain, 'example.com');
        DigitalLicenseService::activate($plain, 'example.com'); // same device: free
        $this->assertSame(1, $license->fresh()->activations_count);
        DigitalLicenseService::activate($plain, 'other.com');
        try {
            DigitalLicenseService::activate($plain, 'third.com');
            $this->fail('third activation must throw');
        } catch (RuntimeException) {
            $this->assertTrue(true);
        }
        DigitalLicenseService::revoke($license);
        $this->assertNull(DigitalLicenseService::validate($plain));
        $this->assertDatabaseHas('security_events', ['type' => 'license.activation_limit']);
    }

    // ---- Dynamic pricing, recommendations, reports ----------------------
    public function test_dynamic_pricing_best_rule_wins_and_is_capped(): void
    {
        $this->enable('dynamic_pricing');
        $product = Product::create(['title' => 'کالا', 'price' => 100000, 'is_published' => true]);
        DynamicPriceRule::create(['name' => 'ده درصد', 'product_id' => $product->id,
            'audience' => 'all', 'discount_percent' => 10, 'priority' => 1, 'is_active' => true]);
        DynamicPriceRule::create(['name' => 'نود و نه درصد', 'product_id' => $product->id,
            'audience' => 'all', 'discount_percent' => 99, 'priority' => 2, 'is_active' => true]);
        // 99% is capped at 90%: 100000 -> 10000, higher priority wins.
        $this->assertSame(10000, DynamicPricingService::priceFor($product));
        // Module off: normal price.
        Setting::set('module_dynamic_pricing_enabled', '0', 'modules');
        $this->assertSame(100000, DynamicPricingService::priceFor($product));
    }

    public function test_recommendations_and_profit_report(): void
    {
        $category = \App\Models\Category::create(['name' => 'دسته', 'slug' => 'cat-v7']);
        $bought = Product::create(['title' => 'خریده‌شده', 'price' => 100000, 'is_published' => true,
            'category_id' => $category->id, 'cost_price' => 40000, 'manage_stock' => true, 'stock' => 3]);
        $suggested = Product::create(['title' => 'پیشنهادی', 'price' => 80000, 'is_published' => true,
            'category_id' => $category->id]);
        $user = User::factory()->create();
        $order = $this->paidOrder(['user_id' => $user->id]);
        $order->items()->create(['product_id' => $bought->id, 'title' => 'خریده‌شده',
            'price' => 100000, 'quantity' => 1, 'total' => 100000]);
        $ids = RecommendationService::forUser($user)->pluck('id')->all();
        $this->assertContains($suggested->id, $ids);
        $this->assertNotContains($bought->id, $ids);
        $profit = CommerceReportService::profit();
        $this->assertSame(100000, $profit['revenue']);
        $this->assertSame(40000, $profit['cost']);
        $this->assertSame(60000, $profit['gross_profit']);
        $inventory = CommerceReportService::inventory();
        $this->assertSame(120000, $inventory['stock_cost_value']);
        $customers = CommerceReportService::customers();
        $this->assertSame(1, $customers['customers']);
    }

    // ---- Industries ------------------------------------------------------
    public function test_property_search_and_viewing_creates_lead(): void
    {
        $property = Property::create(['title' => 'آپارتمان سعادت‌آباد', 'deal_type' => 'sale',
            'property_type' => 'apartment', 'price' => 5000000000, 'city' => 'تهران',
            'area' => 110, 'rooms' => 3, 'status' => 'published']);
        Property::create(['title' => 'پیش‌نویس', 'city' => 'تهران', 'status' => 'draft']);
        $request = Request::create('/properties', 'GET', ['city' => 'تهران', 'min_area' => 100]);
        $results = PropertyService::search($request);
        $this->assertSame(1, $results->total());
        $viewing = PropertyService::requestViewing($property, [
            'name' => 'بازدیدکننده', 'phone' => '09120000000',
        ]);
        $this->assertSame('new', $viewing->status);
        $this->assertDatabaseHas('leads', ['source_type' => \App\Models\PropertyViewingRequest::class,
            'source_id' => $viewing->id]);
    }

    public function test_clinic_booking_rejects_overlap(): void
    {
        $doctor = Doctor::create(['name' => 'دکتر تست', 'specialty' => 'عمومی', 'is_active' => true]);
        $starts = now()->addDay()->setTime(10, 0);
        ClinicService::book($doctor, ['patient_name' => 'الف', 'patient_phone' => '0912',
            'starts_at' => $starts->toDateTimeString()]);
        $this->expectException(RuntimeException::class);
        ClinicService::book($doctor, ['patient_name' => 'ب', 'patient_phone' => '0913',
            'starts_at' => $starts->copy()->addMinutes(15)->toDateTimeString()]);
    }

    public function test_assignment_submission_ownership_and_grading_lock(): void
    {
        $assignment = Assignment::create(['title' => 'تکلیف ۱', 'max_score' => 20, 'is_published' => true]);
        $student = User::factory()->create();
        $submission = LearningService::submit($assignment, $student, 'پاسخ من');
        $again = LearningService::submit($assignment, $student, 'پاسخ ویرایش‌شده');
        $this->assertSame($submission->id, $again->id); // one row per student
        $teacher = User::factory()->create(['role' => 'editor']);
        LearningService::grade($submission, 18, 'خوب بود', $teacher);
        // Student can view own submission via policy, another student cannot.
        $other = User::factory()->create();
        $this->assertTrue($student->can('view', $submission));
        $this->assertFalse($other->can('view', $submission));
        $this->expectException(RuntimeException::class);
        LearningService::submit($assignment, $student, 'بعد از نمره');
    }

    public function test_kitchen_ticket_flow_syncs_table_order(): void
    {
        $order = TableOrder::create(['status' => 'new', 'total' => 50000]);
        $order->items()->create(['title' => 'کباب', 'price' => 50000, 'quantity' => 1]);
        $ticket = KitchenService::ticketFor($order);
        $this->assertSame($ticket->id, KitchenService::ticketFor($order)->id); // idempotent
        KitchenService::transition($ticket, 'preparing');
        $this->assertSame('preparing', $order->fresh()->status);
        // Skipping states is rejected.
        try {
            KitchenService::transition($ticket, 'served');
            $this->fail('queued->served skip must throw');
        } catch (RuntimeException) {
            $this->assertTrue(true);
        }
        KitchenService::transition($ticket, 'ready');
        KitchenService::transition($ticket, 'served');
        $this->assertSame('served', $order->fresh()->status);
    }

    public function test_industrial_stock_never_goes_negative(): void
    {
        $part = SparePart::create(['name' => 'فیلتر', 'sku' => 'SP-1', 'quantity' => 5, 'min_quantity' => 2]);
        IndustrialService::adjustStock($part, -5);
        $this->assertSame(0, $part->fresh()->quantity);
        $this->expectException(RuntimeException::class);
        IndustrialService::adjustStock($part, -1);
    }

    // ---- API tokens, webhooks, security, privacy -------------------------
    public function test_api_token_scope_expiry_and_revocation(): void
    {
        $user = User::factory()->create();
        [$token, $plain] = ApiToken::issue($user, 'v1', ['orders:read'], now()->addDay());
        $this->assertTrue($token->can('orders:read'));
        $this->assertFalse($token->can('leads:write'));
        $this->assertNotNull(ApiToken::findByPlain($plain));
        $token->revoke();
        $this->assertNull(ApiToken::findByPlain($plain));
        [$expired, $expiredPlain] = ApiToken::issue($user, 'old', ['read'], now()->subDay());
        $this->assertNull(ApiToken::findByPlain($expiredPlain));
        // Legacy write token still passes write scopes.
        [$legacy] = ApiToken::issue($user, 'legacy', ['write']);
        $this->assertTrue($legacy->can('leads:write'));
        $this->assertFalse($legacy->can('orders:read'));
    }

    public function test_inbound_webhook_signature_replay_and_stale(): void
    {
        $endpoint = InboundWebhookEndpoint::create(['name' => 'CRM', 'slug' => 'crm',
            'secret' => 'test-secret', 'events' => ['lead.updated'], 'is_active' => true]);
        $body = json_encode(['id' => 'evt-1', 'type' => 'lead.updated', 'data' => ['x' => 1]]);
        $make = function (string $signature, int $timestamp) use ($body): Request {
            $request = Request::create('/webhooks/inbound/crm', 'POST', [], [], [], [], $body);
            $request->headers->set('X-Arman-Event', 'lead.updated');
            $request->headers->set('X-Arman-Event-Id', 'evt-1');
            $request->headers->set('X-Arman-Timestamp', (string) $timestamp);
            $request->headers->set('X-Arman-Signature', $signature);
            return $request;
        };
        $now = now()->timestamp;
        $bad = InboundWebhookService::receive($endpoint, $make('sha256=deadbeef', $now));
        $this->assertSame(401, $bad['status']);
        $stale = InboundWebhookService::receive($endpoint,
            $make(InboundWebhookService::signature('test-secret', $now - 3600, $body), $now - 3600));
        $this->assertSame(401, $stale['status']);
        $ok = InboundWebhookService::receive($endpoint,
            $make(InboundWebhookService::signature('test-secret', $now, $body), $now));
        $this->assertSame(200, $ok['status']);
        $this->assertFalse($ok['body']['duplicate']);
        $replay = InboundWebhookService::receive($endpoint,
            $make(InboundWebhookService::signature('test-secret', $now, $body), $now));
        $this->assertSame(200, $replay['status']);
        $this->assertTrue($replay['body']['duplicate']);
        $this->assertDatabaseCount('inbound_webhook_events', 1);
        $this->assertDatabaseHas('security_events', ['type' => 'webhook.inbound_bad_signature']);
        $this->assertDatabaseHas('security_events', ['type' => 'webhook.inbound_replay']);
    }

    public function test_security_event_threshold_alerts(): void
    {
        $this->enable('security_center');
        $request = Request::create('/x', 'POST', [], [], [], ['REMOTE_ADDR' => '203.0.113.9']);
        $last = null;
        for ($i = 0; $i < SecurityEventService::ALERT_THRESHOLD; $i++) {
            $last = SecurityEventService::record('test.abuse', 'warning', $request);
        }
        $this->assertSame('critical', $last->fresh()->severity);
        $this->assertNotNull($last->fresh()->alerted_at);
    }

    public function test_privacy_export_contains_only_own_data(): void
    {
        $user = User::factory()->create(['email' => 'mine@example.com']);
        $other = User::factory()->create(['email' => 'other@example.com']);
        $this->paidOrder(['user_id' => $user->id, 'number' => 'MINE-1']);
        $this->paidOrder(['user_id' => $other->id, 'number' => 'OTHER-1']);
        $export = PrivacyExportService::export($user);
        $numbers = array_column($export['orders'], 'number');
        $this->assertContains('MINE-1', $numbers);
        $this->assertNotContains('OTHER-1', $numbers);
        $this->assertArrayNotHasKey('password', $export['profile']);
    }

    // ---- Multisite / policy negatives ------------------------------------
    public function test_policy_denies_other_site_and_customer(): void
    {
        $siteA = Site::factory()->create(['is_primary' => true]);
        $siteB = Site::factory()->create();
        $property = Property::create(['title' => 'ملک ب', 'site_id' => $siteB->id, 'status' => 'published']);
        $editorA = User::factory()->create(['role' => 'customer', 'is_admin' => false]);
        $siteA->users()->attach($editorA->id, ['role' => 'editor']);
        $this->assertFalse($editorA->can('view', $property));
        $editorB = User::factory()->create(['role' => 'customer', 'is_admin' => false]);
        $siteB->users()->attach($editorB->id, ['role' => 'editor']);
        $this->assertTrue($editorB->can('view', $property));
        $customer = User::factory()->create(['role' => 'customer', 'is_admin' => false]);
        $this->assertFalse($customer->can('viewAny', Property::class));
        // Security events are strict-admin: per-site owner is denied.
        $owner = User::factory()->create(['role' => 'customer', 'is_admin' => false]);
        $siteB->users()->attach($owner->id, ['role' => 'owner']);
        $this->assertFalse($owner->can('viewAny', \App\Models\SecurityEvent::class));
    }

    // ---- Routes (after coordinator registers v7-backend.php) -------------
    public function test_v7_routes_module_gate_and_public_forms(): void
    {
        if (!Route::has('v7.properties.index')) {
            $this->markTestSkipped('routes/v7-backend.php not registered yet');
        }
        // Module off by default: 404.
        $this->getJson('/properties')->assertNotFound();
        $this->enable('real_estate', 'clinic', 'subscriptions');
        Property::create(['title' => 'ملک عمومی', 'city' => 'تهران', 'status' => 'published', 'price' => 1000]);
        $this->getJson('/properties')->assertOk()->assertJsonPath('data.0.title', 'ملک عمومی');
        $slug = Property::first()->slug;
        $this->postJson("/properties/{$slug}/viewing", [
            'name' => 'الف', 'phone' => '09120000000',
        ])->assertCreated();
        $this->getJson('/subscription-plans')->assertOk();
        // Privacy export requires login and returns only own data.
        $this->get('/account/privacy-export')->assertRedirect();
        $user = User::factory()->create();
        $this->actingAs($user)->get('/account/privacy-export')->assertOk()
            ->assertHeader('Content-Type', 'application/json; charset=UTF-8');
    }

    public function test_api_v1_token_scope_enforced_over_http(): void
    {
        if (!Route::has('v7.api.my-orders')) {
            $this->markTestSkipped('routes/v7-backend.php not registered yet');
        }
        $this->enable('api');
        $user = User::factory()->create();
        $this->paidOrder(['user_id' => $user->id, 'number' => 'API-1']);
        $this->getJson('/api/v1/my-orders')->assertUnauthorized();
        [, $readPlain] = ApiToken::issue($user, 'reader', ['orders:read']);
        $this->withToken($readPlain)->getJson('/api/v1/my-orders')->assertOk()
            ->assertJsonPath('data.0.number', 'API-1');
        // Wrong scope: 403.
        $this->withToken($readPlain)->postJson('/api/v1/leads', ['email' => 'a@b.c'])->assertForbidden();
        [, $writePlain] = ApiToken::issue($user, 'writer', ['leads:write']);
        $this->withToken($writePlain)->postJson('/api/v1/leads', ['email' => 'a@b.c', 'name' => 'الف'])
            ->assertCreated();
        $this->assertDatabaseHas('leads', ['email' => 'a@b.c', 'source' => 'api']);
    }
}
