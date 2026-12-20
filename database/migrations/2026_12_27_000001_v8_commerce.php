<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Arman v8 (section A): dynamic-price order snapshot, recurring-charge
 * attempts + gateway token, partial vendor settlement, warehouse stock,
 * shipments. Guarded (hasTable/hasColumn) and re-runnable; no FK
 * constraints, matching the existing schema style. All new columns are
 * nullable/defaulted so v7 code keeps working unchanged.
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1) Dynamic pricing snapshot on the order line + unit cost snapshot
        //    (real profit). base_price = price before the dynamic rule,
        //    dynamic_adjustment = signed difference (price - base_price).
        $this->addColumns('order_items', function (Blueprint $t): void {
            if (!Schema::hasColumn('order_items', 'base_price')) $t->unsignedBigInteger('base_price')->nullable();
            if (!Schema::hasColumn('order_items', 'dynamic_adjustment')) $t->bigInteger('dynamic_adjustment')->nullable();
            if (!Schema::hasColumn('order_items', 'dynamic_price_rule_id')) $t->unsignedBigInteger('dynamic_price_rule_id')->nullable()->index();
            if (!Schema::hasColumn('order_items', 'dynamic_rule_name')) $t->string('dynamic_rule_name', 190)->nullable();
            if (!Schema::hasColumn('order_items', 'unit_cost')) $t->unsignedBigInteger('unit_cost')->nullable();
        });

        // 2) Recurring subscriptions: gateway token ONLY (encrypted cast,
        //    hidden) — never a card number. Retry/grace bookkeeping.
        $this->addColumns('user_subscriptions', function (Blueprint $t): void {
            if (!Schema::hasColumn('user_subscriptions', 'payment_gateway')) $t->string('payment_gateway', 40)->nullable();
            if (!Schema::hasColumn('user_subscriptions', 'payment_token')) $t->text('payment_token')->nullable();
            if (!Schema::hasColumn('user_subscriptions', 'charge_attempts')) $t->unsignedInteger('charge_attempts')->default(0);
            if (!Schema::hasColumn('user_subscriptions', 'next_charge_at')) $t->timestamp('next_charge_at')->nullable()->index();
            if (!Schema::hasColumn('user_subscriptions', 'grace_ends_at')) $t->timestamp('grace_ends_at')->nullable();
            if (!Schema::hasColumn('user_subscriptions', 'last_charge_at')) $t->timestamp('last_charge_at')->nullable();
            if (!Schema::hasColumn('user_subscriptions', 'last_charge_error')) $t->string('last_charge_error', 500)->nullable();
        });

        $this->create('subscription_charge_attempts', function (Blueprint $t): void {
            $t->id();
            $t->unsignedBigInteger('site_id')->nullable()->index();
            $t->unsignedBigInteger('user_subscription_id')->index();
            $t->unsignedBigInteger('amount')->default(0);
            $t->string('status', 24)->default('scheduled')->index(); // scheduled|processing|succeeded|failed|manual_required|cancelled
            $t->string('gateway', 40)->nullable();
            $t->string('gateway_reference', 190)->nullable();
            $t->unsignedInteger('attempt_number')->default(1);
            $t->timestamp('scheduled_at')->nullable()->index();
            $t->timestamp('attempted_at')->nullable();
            $t->string('error', 500)->nullable();
            $t->string('idempotency_key', 160)->nullable()->unique();
            $t->timestamps();
            $t->index(['status', 'scheduled_at'], 'v8_charge_due_idx');
        });

        // 3) Partial vendor settlement: settled/reversed/clawback amounts on
        //    the commission row + an allocation ledger per payout.
        $this->addColumns('vendor_commissions', function (Blueprint $t): void {
            if (!Schema::hasColumn('vendor_commissions', 'settled_amount')) $t->unsignedBigInteger('settled_amount')->default(0);
            if (!Schema::hasColumn('vendor_commissions', 'reversed_amount')) $t->unsignedBigInteger('reversed_amount')->default(0);
            if (!Schema::hasColumn('vendor_commissions', 'clawback_amount')) $t->unsignedBigInteger('clawback_amount')->default(0);
        });
        $this->create('vendor_payout_allocations', function (Blueprint $t): void {
            $t->id();
            $t->unsignedBigInteger('site_id')->nullable()->index();
            $t->unsignedBigInteger('vendor_payout_id')->index();
            $t->unsignedBigInteger('vendor_commission_id')->index();
            $t->unsignedBigInteger('amount')->default(0);
            $t->timestamps();
            $t->unique(['vendor_payout_id', 'vendor_commission_id'], 'v8_payout_alloc_unique');
        });

        // 6) Warehousing: per-warehouse stock (variant_id 0 = no variant, so
        //    the unique index also covers variant-less rows) + movement log.
        $this->addColumns('products', function (Blueprint $t): void {
            if (!Schema::hasColumn('products', 'reorder_point')) $t->unsignedInteger('reorder_point')->nullable();
            if (!Schema::hasColumn('products', 'average_cost')) $t->unsignedBigInteger('average_cost')->nullable();
        });
        $this->addColumns('product_variants', function (Blueprint $t): void {
            if (!Schema::hasColumn('product_variants', 'cost_price')) $t->unsignedBigInteger('cost_price')->nullable();
            if (!Schema::hasColumn('product_variants', 'reorder_point')) $t->unsignedInteger('reorder_point')->nullable();
        });
        $this->create('warehouse_stocks', function (Blueprint $t): void {
            $t->id();
            $t->unsignedBigInteger('site_id')->nullable()->index();
            $t->unsignedBigInteger('warehouse_id')->index();
            $t->unsignedBigInteger('product_id')->index();
            $t->unsignedBigInteger('variant_id')->default(0);
            $t->integer('quantity')->default(0);
            $t->unsignedInteger('reorder_point')->nullable();
            $t->unsignedBigInteger('average_cost')->nullable();
            $t->timestamps();
            $t->unique(['warehouse_id', 'product_id', 'variant_id'], 'v8_wh_stock_unique');
            $t->index(['site_id', 'product_id'], 'v8_wh_stock_site_product_idx');
        });
        $this->create('stock_movements', function (Blueprint $t): void {
            $t->id();
            $t->unsignedBigInteger('site_id')->nullable()->index();
            $t->unsignedBigInteger('warehouse_id')->index();
            $t->unsignedBigInteger('product_id')->index();
            $t->unsignedBigInteger('variant_id')->default(0);
            $t->string('type', 24)->index(); // receipt|adjust|transfer_in|transfer_out|sale|return
            $t->integer('quantity'); // signed
            $t->unsignedBigInteger('unit_cost')->nullable();
            $t->string('reference', 120)->nullable()->index();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->string('note', 500)->nullable();
            $t->timestamps();
        });

        // 7) Professional shipping: carrier abstraction + tracking events.
        $this->create('shipments', function (Blueprint $t): void {
            $t->id();
            $t->unsignedBigInteger('site_id')->nullable()->index();
            $t->unsignedBigInteger('order_id')->index();
            $t->string('carrier', 40)->default('manual')->index();
            $t->string('tracking_code', 120)->nullable()->index();
            $t->string('status', 24)->default('pending')->index(); // pending|label_created|shipped|in_transit|out_for_delivery|delivered|returned|cancelled
            $t->unsignedBigInteger('shipping_method_id')->nullable();
            $t->unsignedBigInteger('warehouse_id')->nullable();
            $t->timestamp('shipped_at')->nullable();
            $t->timestamp('delivered_at')->nullable();
            $t->json('meta')->nullable();
            $t->timestamps();
            $t->index(['site_id', 'status', 'created_at'], 'v8_shipments_site_status_idx');
        });
        $this->create('shipment_events', function (Blueprint $t): void {
            $t->id();
            $t->unsignedBigInteger('shipment_id')->index();
            $t->string('status', 24)->index();
            $t->string('note', 500)->nullable();
            $t->string('location', 190)->nullable();
            $t->timestamp('occurred_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['shipment_events', 'shipments', 'stock_movements', 'warehouse_stocks',
                  'vendor_payout_allocations', 'subscription_charge_attempts'] as $table) {
            Schema::dropIfExists($table);
        }
        $this->dropColumns('order_items', ['base_price', 'dynamic_adjustment', 'dynamic_price_rule_id', 'dynamic_rule_name', 'unit_cost']);
        $this->dropColumns('user_subscriptions', ['payment_gateway', 'payment_token', 'charge_attempts', 'next_charge_at', 'grace_ends_at', 'last_charge_at', 'last_charge_error']);
        $this->dropColumns('vendor_commissions', ['settled_amount', 'reversed_amount', 'clawback_amount']);
        $this->dropColumns('products', ['reorder_point', 'average_cost']);
        $this->dropColumns('product_variants', ['cost_price', 'reorder_point']);
    }

    private function create(string $table, callable $callback): void
    {
        if (!Schema::hasTable($table)) Schema::create($table, $callback);
    }
    private function addColumns(string $table, callable $callback): void
    {
        if (Schema::hasTable($table)) Schema::table($table, $callback);
    }
    private function dropColumns(string $table, array $columns): void
    {
        if (!Schema::hasTable($table)) return;
        $existing = array_values(array_filter($columns, fn ($c) => Schema::hasColumn($table, $c)));
        if ($existing) {
            try { Schema::table($table, fn (Blueprint $t) => $t->dropColumn($existing)); } catch (Throwable) {}
        }
    }
};
