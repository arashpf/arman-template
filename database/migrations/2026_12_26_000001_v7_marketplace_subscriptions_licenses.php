<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Arman v7: marketplace, subscriptions, digital licenses, dynamic pricing. Every change is guarded (hasTable/hasColumn) so the migration is
 * safe on partially migrated installs and re-runnable after a failure.
 * No foreign-key constraints: matches the existing schema style
 * (unsignedBigInteger + index), so table creation order never matters. */
return new class extends Migration
{
    public function up(): void
    {
        // Existing tables: vendor link + cost price (profit reports).
        $this->addColumns('products', function (Blueprint $t): void {
            if (!Schema::hasColumn('products', 'vendor_id')) $t->unsignedBigInteger('vendor_id')->nullable()->index();
            if (!Schema::hasColumn('products', 'cost_price')) $t->unsignedBigInteger('cost_price')->nullable();
        });
        $this->addColumns('order_items', function (Blueprint $t): void {
            if (!Schema::hasColumn('order_items', 'vendor_id')) $t->unsignedBigInteger('vendor_id')->nullable()->index();
            if (!Schema::hasColumn('order_items', 'commission_amount')) $t->unsignedBigInteger('commission_amount')->nullable();
            if (!Schema::hasColumn('order_items', 'vendor_amount')) $t->unsignedBigInteger('vendor_amount')->nullable();
        });

        $this->create('vendors', function (Blueprint $t): void {
            $t->id();
            $t->unsignedBigInteger('site_id')->nullable()->index();
            $t->unsignedBigInteger('user_id')->nullable()->index();
            $t->string('name', 190);
            $t->string('slug', 191)->index();
            $t->string('email', 190)->nullable();
            $t->string('phone', 40)->nullable();
            $t->decimal('commission_percent', 5, 2)->default(0);
            $t->string('status', 20)->default('pending')->index();
            $t->text('description')->nullable();
            $t->text('bank_account')->nullable(); // encrypted cast
            $t->boolean('is_featured')->default(false);
            $t->integer('sort_order')->default(0);
            $t->timestamps();
            $t->unique(['site_id', 'slug'], 'vendors_site_slug_unique');
            $t->index(['site_id', 'status'], 'vendors_site_status_idx');
        });

        $this->create('vendor_payouts', function (Blueprint $t): void {
            $t->id();
            $t->unsignedBigInteger('site_id')->nullable()->index();
            $t->unsignedBigInteger('vendor_id')->index();
            $t->unsignedBigInteger('requested_by')->nullable()->index();
            $t->unsignedBigInteger('amount');
            $t->string('status', 20)->default('requested')->index();
            $t->string('reference', 120)->nullable();
            $t->string('note', 500)->nullable();
            $t->string('idempotency_key', 120)->nullable()->unique();
            $t->timestamp('paid_at')->nullable();
            $t->timestamps();
            $t->index(['vendor_id', 'status'], 'vendor_payouts_vendor_status_idx');
        });

        $this->create('vendor_commissions', function (Blueprint $t): void {
            $t->id();
            $t->unsignedBigInteger('site_id')->nullable()->index();
            $t->unsignedBigInteger('vendor_id')->index();
            $t->unsignedBigInteger('order_id')->index();
            // One ledger row per order item: accrual is idempotent by design.
            $t->unsignedBigInteger('order_item_id')->unique();
            $t->unsignedBigInteger('payout_id')->nullable()->index();
            $t->unsignedBigInteger('gross_amount');
            $t->decimal('commission_percent', 5, 2)->default(0);
            $t->unsignedBigInteger('commission_amount')->default(0);
            $t->unsignedBigInteger('vendor_amount')->default(0);
            $t->string('status', 20)->default('accrued')->index();
            $t->timestamps();
            $t->index(['vendor_id', 'status'], 'vendor_commissions_vendor_status_idx');
        });

        $this->create('subscription_plans', function (Blueprint $t): void {
            $t->id();
            $t->unsignedBigInteger('site_id')->nullable()->index();
            $t->string('name', 190);
            $t->string('slug', 191)->index();
            $t->text('description')->nullable();
            $t->unsignedBigInteger('price')->default(0);
            $t->unsignedInteger('interval_days')->default(30);
            $t->unsignedInteger('trial_days')->default(0);
            $t->json('features')->nullable();
            $t->boolean('is_active')->default(true)->index();
            $t->integer('sort_order')->default(0);
            $t->timestamps();
            $t->unique(['site_id', 'slug'], 'subscription_plans_site_slug_unique');
        });

        $this->create('user_subscriptions', function (Blueprint $t): void {
            $t->id();
            $t->unsignedBigInteger('site_id')->nullable()->index();
            $t->unsignedBigInteger('user_id')->index();
            $t->unsignedBigInteger('plan_id')->index();
            $t->unsignedBigInteger('order_id')->nullable()->index();
            $t->string('status', 20)->default('active')->index();
            $t->timestamp('starts_at')->nullable();
            $t->timestamp('current_period_end')->nullable()->index();
            $t->boolean('cancel_at_period_end')->default(false);
            $t->timestamp('cancelled_at')->nullable();
            $t->timestamp('reminder_sent_at')->nullable();
            $t->boolean('auto_renew')->default(false);
            $t->timestamps();
            $t->index(['user_id', 'status'], 'user_subscriptions_user_status_idx');
            $t->index(['status', 'current_period_end'], 'user_subscriptions_due_idx');
        });

        $this->create('digital_licenses', function (Blueprint $t): void {
            $t->id();
            $t->unsignedBigInteger('site_id')->nullable()->index();
            $t->unsignedBigInteger('product_id')->nullable()->index();
            $t->unsignedBigInteger('order_id')->nullable()->index();
            $t->unsignedBigInteger('user_id')->nullable()->index();
            $t->string('key_hash', 64)->unique();
            $t->string('key_prefix', 16)->nullable()->index();
            $t->string('status', 20)->default('active')->index();
            $t->unsignedInteger('max_activations')->default(1);
            $t->unsignedInteger('activations_count')->default(0);
            $t->json('activations')->nullable();
            $t->timestamp('expires_at')->nullable()->index();
            $t->timestamp('revoked_at')->nullable();
            $t->timestamps();
        });

        $this->create('dynamic_price_rules', function (Blueprint $t): void {
            $t->id();
            $t->unsignedBigInteger('site_id')->nullable()->index();
            $t->string('name', 190);
            $t->unsignedBigInteger('product_id')->nullable()->index();
            $t->unsignedBigInteger('category_id')->nullable()->index();
            $t->string('audience', 20)->default('all')->index();
            $t->unsignedInteger('min_quantity')->default(1);
            $t->decimal('discount_percent', 5, 2)->nullable();
            $t->unsignedBigInteger('fixed_price')->nullable();
            $t->integer('priority')->default(0)->index();
            $t->timestamp('starts_at')->nullable();
            $t->timestamp('ends_at')->nullable();
            $t->boolean('is_active')->default(true)->index();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['dynamic_price_rules', 'digital_licenses', 'user_subscriptions',
                  'subscription_plans', 'vendor_commissions', 'vendor_payouts', 'vendors'] as $table) {
            Schema::dropIfExists($table);
        }
        $this->dropColumns('products', ['vendor_id', 'cost_price']);
        $this->dropColumns('order_items', ['vendor_id', 'commission_amount', 'vendor_amount']);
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
