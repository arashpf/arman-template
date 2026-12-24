<?php
namespace Tests\Feature;

use App\Models\DynamicPriceRule;
use App\Models\Experiment;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\UserSubscription;
use App\Models\Vendor;
use App\Models\Warehouse;
use App\Services\Accounting\LedgerService;
use App\Services\Commerce\DynamicPricingService;
use App\Services\Commerce\InventoryService;
use App\Services\Commerce\RecurringChargeGateway;
use App\Services\Commerce\SubscriptionService;
use App\Services\Commerce\VendorService;
use App\Services\Experiments\ExperimentService;
use App\Services\Experiments\FeatureFlagService;
use App\Services\Modules\ModuleScanner;
use App\Services\Notifications\NotificationHub;
use App\Services\Privacy\CustomerDataService;
use App\Services\Shipping\ShipmentService;
use App\Support\Cart;
use App\Support\CurrentSite;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

/** V8 section A: dynamic pricing wiring, recurring charges, partial
 *  settlement, module scan, accounting, inventory, shipping,
 *  notifications, experiments, performance budgets, privacy. */
class V8CommerceTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        CurrentSite::reset();
        parent::tearDown();
    }

    private function enable(string ...$modules): void
    {
        foreach ($modules as $module) Setting::set("module_{$module}_enabled", '1', 'modules');
    }

    private function user(array $attributes = []): User
    {
        return User::create(array_merge([
            'name' => 'کاربر تست', 'email' => 'u'.uniqid().'@example.com',
            'password' => 'password123', 'role' => 'customer',
        ], $attributes));
    }

    private function paidOrder(array $attributes = []): Order
    {
        return Order::create(array_merge([
            'number' => 'V8-'.uniqid(), 'status' => 'paid',
            'customer_name' => 'مشتری تست', 'total' => 100000,
            'paid_amount' => 100000, 'paid_at' => now(),
        ], $attributes));
    }

    // ---- 1) Dynamic pricing in cart / checkout snapshot -------------------

    public function test_dynamic_price_applies_in_cart_and_order_snapshot(): void
    {
        $this->enable('shop', 'dynamic_pricing');
        Setting::set('commerce_payment_methods', json_encode(['offline']), 'commerce');
        $product = Product::create(['title' => 'کالا', 'price' => 100000,
            'is_published' => true, 'cost_price' => 60000]);
        DynamicPriceRule::create(['name' => 'جشنواره', 'product_id' => $product->id,
            'audience' => 'all', 'min_quantity' => 1, 'discount_percent' => 20,
            'priority' => 1, 'is_active' => true]);

        $quote = DynamicPricingService::quote($product, 2);
        $this->assertSame(100000, $quote['base_price']);
        $this->assertSame(80000, $quote['price']);
        $this->assertSame(-20000, $quote['adjustment']);

        Cart::clear();
        Cart::add($product, 2);
        $line = Cart::lines()->first();
        $this->assertSame(80000, $line['unit_price']);
        $this->assertSame(100000, $line['base_price']);
        $this->assertSame('جشنواره', $line['dynamic_rule_name']);
        $this->assertSame(40000, Cart::totals()['dynamic_savings']);

        $order = \App\Services\OrderService::createFromCart(
            ['customer_name' => 'مشتری', 'customer_phone' => '09120000000'],
            'offline');
        $item = $order->items()->first();
        $this->assertSame(80000, (int) $item->price);
        $this->assertSame(100000, (int) $item->base_price);
        $this->assertSame(-20000, (int) $item->dynamic_adjustment);
        $this->assertSame('جشنواره', $item->dynamic_rule_name);
        $this->assertSame(60000, (int) $item->unit_cost);
        $this->assertSame(40000, $item->profit());
        Cart::clear();
    }

    public function test_price_change_since_add_is_reported(): void
    {
        $changes = DynamicPricingService::priceChangesSinceAdd(
            [['key' => '1', 'unit_price' => 120000,
                'product' => new Product(['title' => 'کالا'])]],
            ['1' => 100000]);
        $this->assertCount(1, $changes);
        $this->assertSame(100000, $changes[0]['was']);
        $this->assertSame(120000, $changes[0]['now']);
    }

    // ---- 2) Recurring subscriptions ----------------------------------------

    public function test_subscription_token_rejects_card_numbers(): void
    {
        $this->enable('subscriptions');
        $user = $this->user();
        $plan = SubscriptionPlan::create(['name' => 'پلن', 'price' => 50000,
            'interval_days' => 30, 'is_active' => true]);
        $subscription = SubscriptionService::subscribe($user, $plan, null, true);
        try {
            SubscriptionService::attachPaymentToken($subscription, 'gateway', '6037991234567890');
            $this->fail('card number must be refused');
        } catch (RuntimeException) {
            $this->assertTrue(true);
        }
        SubscriptionService::attachPaymentToken($subscription, 'gateway', 'tok_abc123');
        $this->assertTrue($subscription->refresh()->auto_renew);
        $this->assertArrayNotHasKey('payment_token', $subscription->toArray());
    }

    public function test_recurring_charge_success_renews_and_failure_uses_grace(): void
    {
        $this->enable('subscriptions');
        $user = $this->user();
        $plan = SubscriptionPlan::create(['name' => 'پلن', 'price' => 50000,
            'interval_days' => 30, 'is_active' => true]);
        $subscription = SubscriptionService::subscribe($user, $plan, null, true);
        SubscriptionService::attachPaymentToken($subscription, 'fake', 'tok_1');
        $subscription->forceFill(['current_period_end' => now()->subDay(),
            'next_charge_at' => now()->subHour()])->save();

        $failing = new class implements RecurringChargeGateway {
            public function key(): string { return 'fake'; }
            public function supportsRecurring(): bool { return true; }
            public function charge(UserSubscription $s, int $amount, string $key): array
            {
                return ['ok' => false, 'reference' => null, 'error' => 'insufficient', 'retryable' => true];
            }
        };
        $result = SubscriptionService::processDueCharges($failing);
        $this->assertSame(1, $result['charge_failed']);
        $subscription->refresh();
        $this->assertSame('past_due', $subscription->status);
        $this->assertTrue($subscription->isUsable()); // grace period
        $this->assertTrue($subscription->next_charge_at->isFuture()); // backoff

        $subscription->forceFill(['next_charge_at' => now()->subHour()])->save();
        $succeeding = new class implements RecurringChargeGateway {
            public function key(): string { return 'fake'; }
            public function supportsRecurring(): bool { return true; }
            public function charge(UserSubscription $s, int $amount, string $key): array
            {
                return ['ok' => true, 'reference' => 'ref-1', 'error' => null, 'retryable' => false];
            }
        };
        $result = SubscriptionService::processDueCharges($succeeding);
        $this->assertSame(1, $result['charged']);
        $subscription->refresh();
        $this->assertSame('active', $subscription->status);
        $this->assertTrue($subscription->current_period_end->isFuture());
        $this->assertSame(0, (int) $subscription->charge_attempts);
    }

    public function test_manual_gateway_records_manual_required(): void
    {
        $this->enable('subscriptions');
        $user = $this->user();
        $plan = SubscriptionPlan::create(['name' => 'پلن', 'price' => 50000,
            'interval_days' => 30, 'is_active' => true]);
        $subscription = SubscriptionService::subscribe($user, $plan, null, true);
        SubscriptionService::attachPaymentToken($subscription, 'manual', 'tok_1');
        $subscription->forceFill(['next_charge_at' => now()->subHour()])->save();
        $result = SubscriptionService::processDueCharges(); // default manual
        $this->assertSame(1, $result['manual']);
        $this->assertDatabaseHas('subscription_charge_attempts',
            ['user_subscription_id' => $subscription->id, 'status' => 'manual_required']);
    }

    // ---- 3) Partial vendor settlement ---------------------------------------

    public function test_partial_settlement_and_refund_clawback(): void
    {
        $this->enable('marketplace');
        $vendor = Vendor::create(['name' => 'فروشنده', 'commission_percent' => 10, 'status' => 'active']);
        $product = Product::create(['title' => 'کالا', 'price' => 100000,
            'is_published' => true, 'vendor_id' => $vendor->id]);
        $order = $this->paidOrder();
        $order->items()->create(['product_id' => $product->id, 'title' => 'کالا',
            'price' => 100000, 'quantity' => 1, 'total' => 100000]);
        $this->assertSame(1, VendorService::accrueForOrder($order));
        $row = \App\Models\VendorCommission::first();
        $this->assertSame(90000, $row->outstandingAmount());

        $payout = VendorService::partialSettle($row, percent: 50);
        $this->assertSame(45000, (int) $payout->amount);
        $row->refresh();
        $this->assertSame('partially_settled', $row->status);
        $this->assertSame(45000, $row->outstandingAmount());
        $this->assertSame(45000, VendorService::availableBalance($vendor));

        // Refund after partial settlement: remainder reversed, paid part
        // becomes clawback debt.
        VendorService::reverseForOrder($order);
        $row->refresh();
        $this->assertSame('partially_reversed', $row->status);
        $this->assertSame(45000, (int) $row->reversed_amount);
        $this->assertSame(45000, (int) $row->clawback_amount);
        $this->assertSame(0, VendorService::availableBalance($vendor));

        $csv = VendorService::settlementCsv($vendor);
        $this->assertStringContainsString('45000', $csv);
        $this->assertStringContainsString('clawback', $csv);
    }

    // ---- 4) Module scanner ----------------------------------------------------

    public function test_module_scanner_token_analysis_and_permissions(): void
    {
        $code = "<?php\n\$x = \$_GET['a'];\neval(\$x);\nDB::statement('select 1');\nfile_put_contents('/tmp/x', 'y');\n";
        $findings = ModuleScanner::scanPhp($code, 'src/Evil.php');
        $patterns = array_column($findings, 'pattern');
        $this->assertContains('eval()', $patterns);
        $critical = array_filter($findings, fn ($f) => $f['severity'] === 'critical');
        $this->assertNotEmpty($critical);

        $permissions = ModuleScanner::requestedPermissions(
            ['permissions' => ['database.raw_sql', 'نمایش صفحه نمونه'], 'routes' => 'routes/web.php'],
            $findings);
        $codes = array_column($permissions, 'code');
        $this->assertContains('code.eval', $codes);
        $this->assertContains('filesystem.write', $codes);
        $this->assertContains('admin.routes', $codes);
        $rawSql = collect($permissions)->firstWhere('code', 'database.raw_sql');
        $this->assertTrue($rawSql['declared']);
    }

    // ---- 5) Accounting ---------------------------------------------------------

    public function test_ledger_balances_and_is_idempotent(): void
    {
        config(['arman.v8.accounting.enabled' => true]);
        $entry = LedgerService::post('test:1', [
            ['account' => '1010', 'debit' => 100000],
            ['account' => '4010', 'credit' => 100000],
        ], 'فروش تست');
        $this->assertTrue($entry->isBalanced());
        $again = LedgerService::post('test:1', [
            ['account' => '1010', 'debit' => 100000],
            ['account' => '4010', 'credit' => 100000],
        ], 'فروش تست');
        $this->assertSame($entry->id, $again->id);
        $this->assertSame(1, \App\Models\AccountingEntry::count());

        try {
            LedgerService::post('test:bad', [
                ['account' => '1010', 'debit' => 100],
                ['account' => '4010', 'credit' => 90],
            ]);
            $this->fail('unbalanced entry must throw');
        } catch (RuntimeException) {
            $this->assertTrue(true);
        }
        $balance = collect(LedgerService::trialBalance())->keyBy('code');
        $this->assertSame(100000, $balance['1010']['balance']);
        $this->assertStringContainsString('1010', LedgerService::trialBalanceCsv());
    }

    // ---- 6) Inventory -------------------------------------------------------------

    public function test_warehouse_transfer_locks_and_moves_stock(): void
    {
        $from = Warehouse::create(['name' => 'انبار الف', 'code' => 'A', 'is_active' => true]);
        $to = Warehouse::create(['name' => 'انبار ب', 'code' => 'B', 'is_active' => true]);
        $product = Product::create(['title' => 'کالا', 'price' => 1000,
            'is_published' => true, 'cost_price' => 500, 'manage_stock' => true, 'stock' => 10]);
        InventoryService::receive($from, $product, 10, 500);
        $result = InventoryService::transfer($from, $to, $product, 4);
        $this->assertSame(6, (int) $result['from']->quantity);
        $this->assertSame(4, (int) $result['to']->quantity);
        $this->assertSame(5000, InventoryService::valuation()['value']);
        try {
            InventoryService::transfer($from, $to, $product, 99);
            $this->fail('oversell transfer must throw');
        } catch (RuntimeException) {
            $this->assertTrue(true);
        }
    }

    // ---- 7) Shipping ----------------------------------------------------------------

    public function test_shipment_lifecycle_and_label(): void
    {
        $order = $this->paidOrder(['customer_phone' => '09120000000']);
        $shipment = ShipmentService::createForOrder($order, 'post');
        $this->assertSame('label_created', $shipment->status);
        $this->assertNotEmpty($shipment->tracking_code);
        $shipment = ShipmentService::transition($shipment, 'shipped', trackingCode: '123456789');
        $this->assertSame('123456789', $shipment->tracking_code);
        $this->assertStringContainsString('123456789', (string) $shipment->trackingUrl());
        $label = ShipmentService::labelData($shipment);
        $this->assertSame($order->number, $label['order']->number);
        try {
            ShipmentService::transition($shipment, 'pending');
            $this->fail('backward transition must throw');
        } catch (RuntimeException) {
            $this->assertTrue(true);
        }
    }

    // ---- 8) Notifications --------------------------------------------------------------

    public function test_notification_hub_opt_out_rate_and_log(): void
    {
        config(['arman.v8.notifications.sms.enabled' => true,
            'arman.v8.notifications.sms.provider' => 'log',
            'arman.v8.notifications.rate_limit_per_hour' => 2]);
        $user = $this->user(['phone' => '09123456789']);
        $status = NotificationHub::send('sms', $user->phone, 'shipment_status',
            ['customer_name' => 'مشتری', 'order_number' => 'A1',
                'shipment_status' => 'ارسال شد', 'tracking_code' => 'X1'], $user);
        $this->assertSame('sent', $status);
        $log = \App\Models\NotificationLog::latest('id')->first();
        $this->assertSame('0912***6789', $log->recipient_hint);
        $this->assertSame(hash('sha256', '09123456789'), $log->recipient_hash);

        NotificationHub::setPreference($user, 'sms', '*', false);
        $status = NotificationHub::send('sms', $user->phone, 'shipment_status', [], $user);
        $this->assertSame('opted_out', $status);
    }

    // ---- 9) Experiments ------------------------------------------------------------------

    public function test_feature_flag_rollout_is_stable_and_experiment_assigns(): void
    {
        config(['arman.v8.experiments.enabled' => true]);
        FeatureFlagService::set('new_checkout', true, 50);
        $user = $this->user();
        $first = FeatureFlagService::isEnabled('new_checkout', $user);
        $this->assertSame($first, FeatureFlagService::isEnabled('new_checkout', $user));
        FeatureFlagService::set('all_on', true, 100);
        $this->assertTrue(FeatureFlagService::isEnabled('all_on', $user));
        $this->assertFalse(FeatureFlagService::isEnabled('missing_flag', $user));

        Experiment::create(['key' => 'hero', 'name' => 'عنوان اصلی', 'kind' => 'headline',
            'variants' => [
                ['key' => 'a', 'label' => 'عنوان الف', 'weight' => 50, 'payload' => ['text' => 'عنوان الف']],
                ['key' => 'b', 'label' => 'عنوان ب', 'weight' => 50, 'payload' => ['text' => 'عنوان ب']],
            ], 'is_active' => true]);
        $variant = ExperimentService::assign('hero', $user, recordExposure: true);
        $this->assertContains($variant['key'], ['a', 'b']);
        $this->assertSame($variant['key'],
            ExperimentService::assign('hero', $user)['key']); // stable
        $this->assertTrue(ExperimentService::convert('hero', $user));
        $report = ExperimentService::report(Experiment::first());
        $this->assertSame(1, array_sum(array_column($report, 'exposures')));
        $this->assertSame(1, array_sum(array_column($report, 'conversions')));
    }

    // ---- 10) Performance -------------------------------------------------------------------

    public function test_performance_budget_report(): void
    {
        $budgets = \App\Services\Performance\PerformanceHealth::budgetReport();
        $this->assertNotEmpty($budgets);
        foreach ($budgets as $budget) {
            $this->assertContains($budget['status'], ['ok', 'warn', 'fail']);
        }
        $slow = \App\Services\Performance\PerformanceHealth::slowReport();
        $this->assertArrayHasKey('recommendations', $slow);
    }

    // ---- 11) Privacy --------------------------------------------------------------------------

    public function test_privacy_export_delete_and_negative_authorisation(): void
    {
        $user = $this->user(['phone' => '09120000000']);
        $other = $this->user();
        $order = $this->paidOrder(['user_id' => $user->id,
            'customer_email' => $user->email, 'customer_phone' => '09120000000',
            'address' => 'تهران']);

        // Another customer may not export/delete this user's data.
        try {
            CustomerDataService::export($user, $other);
            $this->fail('foreign export must throw');
        } catch (RuntimeException) {
            $this->assertTrue(true);
        }
        $export = CustomerDataService::export($user, $user);
        $this->assertSame($user->email, $export['profile']['email']);
        $this->assertArrayNotHasKey('password', $export['profile']);

        $summary = CustomerDataService::deleteAccount($user, $user);
        $this->assertSame(1, $summary['orders_anonymised']);
        $order->refresh();
        $this->assertNull($order->customer_email);
        $this->assertNull($order->address);
        $this->assertSame(100000, (int) $order->total); // financial record kept
        $this->assertStringContainsString('@invalid.local', $user->refresh()->email);
    }

    public function test_retention_cleanup_is_configurable_and_safe(): void
    {
        $old = new \App\Models\NotificationLog(['channel' => 'sms', 'topic' => 'x', 'status' => 'sent']);
        $old->forceFill(['created_at' => now()->subDays(400), 'updated_at' => now()->subDays(400)])->save();
        $preview = CustomerDataService::runRetention(dryRun: true);
        $this->assertSame(1, $preview['notification_logs'] ?? 0);
        $this->assertSame(1, \App\Models\NotificationLog::count()); // dry-run kept it
        CustomerDataService::runRetention();
        $this->assertSame(0, \App\Models\NotificationLog::count());
    }

    public function test_policy_negative_checks(): void
    {
        $customer = $this->user();
        $this->assertFalse($customer->can('viewAny', \App\Models\AccountingEntry::class));
        $this->assertFalse($customer->can('viewAny', \App\Models\Shipment::class));
        $admin = $this->user(['role' => 'admin', 'is_admin' => true]);
        $this->assertTrue($admin->can('viewAny', \App\Models\AccountingEntry::class));
        $request = \App\Models\PrivacyRequest::create([
            'user_id' => $customer->id, 'type' => 'export', 'status' => 'done']);
        $this->assertTrue($customer->can('view', $request));
        $this->assertFalse($this->user()->can('view', $request));
    }
}
