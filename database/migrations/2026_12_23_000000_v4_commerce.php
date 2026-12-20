<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
/**
 * V4 commerce backend: independent cart/quote capabilities, product types
 * and variants, B2B/tier pricing, tax, coupons per site/user, shipping by
 * weight/city, deposit/installments, offline receipts, invoices, digital
 * downloads and abandoned carts.
 *
 * Backward compatible: every change is guarded with hasTable/hasColumn, new
 * columns are nullable or defaulted, and legacy rows are backfilled
 * (paid_amount from paid_at, invoice tokens, primary site ownership).
 * down() drops only what this migration added; the coupon code unique index
 * is intentionally not reverted to global (per-site codes may duplicate).
 */
return new class extends Migration
{
    /** Add columns that do not exist yet. $columns: name => closure(Blueprint) */
    private function addColumns(string $table, array $columns): void
    {
        if (!Schema::hasTable($table)) return;
        foreach ($columns as $name => $definition) {
            if (Schema::hasColumn($table, $name)) continue;
            Schema::table($table, function (Blueprint $t) use ($definition): void {
                $definition($t);
            });
        }
    }

    private function dropColumns(string $table, array $columns): void
    {
        if (!Schema::hasTable($table)) return;
        foreach ($columns as $column) {
            if (Schema::hasColumn($table, $column)) {
                Schema::table($table, fn (Blueprint $t) => $t->dropColumn($column));
            }
        }
    }

    public function up(): void
    {
        $primaryId = Schema::hasTable('sites')
            ? (DB::table('sites')->where('is_primary', true)->value('id')
                ?? DB::table('sites')->orderBy('id')->value('id'))
            : null;

        // ---- Products: types, purchase mode, pricing, downloads ----
        $this->addColumns('products', [
            'product_type' => fn (Blueprint $t) => $t->string('product_type')->default('physical')->index(),
            'purchase_mode' => fn (Blueprint $t) => $t->string('purchase_mode')->default('inherit')->index(),
            'downloadable_media_id' => fn (Blueprint $t) => $t->unsignedBigInteger('downloadable_media_id')->nullable()->index(),
            'downloadable_file_path' => fn (Blueprint $t) => $t->string('downloadable_file_path')->nullable(),
            'duration_days' => fn (Blueprint $t) => $t->integer('duration_days')->nullable(),
            'b2b_price' => fn (Blueprint $t) => $t->unsignedBigInteger('b2b_price')->nullable(),
            'tier_prices' => fn (Blueprint $t) => $t->json('tier_prices')->nullable(),
            'sale_starts_at' => fn (Blueprint $t) => $t->timestamp('sale_starts_at')->nullable(),
            'sale_ends_at' => fn (Blueprint $t) => $t->timestamp('sale_ends_at')->nullable(),
            // Weight in kilograms, matching shipping method limits.
            'weight' => fn (Blueprint $t) => $t->decimal('weight', 10, 3)->nullable(),
            'related_product_ids' => fn (Blueprint $t) => $t->json('related_product_ids')->nullable(),
        ]);

        // ---- Users: B2B pricing entitlement (admin-assigned) ----
        $this->addColumns('users', [
            'is_b2b' => fn (Blueprint $t) => $t->boolean('is_b2b')->default(false)->index(),
        ]);

        // ---- Coupons: per-site, capped discount, per-user limit ----
        $this->addColumns('coupons', [
            'site_id' => fn (Blueprint $t) => $t->unsignedBigInteger('site_id')->nullable()->index(),
            'max_discount' => fn (Blueprint $t) => $t->unsignedBigInteger('max_discount')->nullable(),
            'usage_limit_per_user' => fn (Blueprint $t) => $t->integer('usage_limit_per_user')->nullable(),
        ]);
        if ($primaryId && Schema::hasTable('coupons') && Schema::hasColumn('coupons', 'site_id')) {
            DB::table('coupons')->whereNull('site_id')->update(['site_id' => $primaryId]);
        }
        if (Schema::hasTable('coupons') && Schema::hasColumn('coupons', 'site_id')) {
            // Coupon codes become unique per site instead of globally.
            try { Schema::table('coupons', fn (Blueprint $t) => $t->dropUnique(['code'])); } catch (Throwable) {}
            try { Schema::table('coupons', fn (Blueprint $t) => $t->unique(['site_id', 'code'])); } catch (Throwable) {}
        }

        // ---- Shipping methods: per-site, weight/city rules, pickup ----
        $this->addColumns('shipping_methods', [
            'site_id' => fn (Blueprint $t) => $t->unsignedBigInteger('site_id')->nullable()->index(),
            'min_weight' => fn (Blueprint $t) => $t->decimal('min_weight', 10, 3)->nullable(),
            'max_weight' => fn (Blueprint $t) => $t->decimal('max_weight', 10, 3)->nullable(),
            'cities' => fn (Blueprint $t) => $t->json('cities')->nullable(),
            'delivery_days' => fn (Blueprint $t) => $t->integer('delivery_days')->nullable(),
            'is_pickup' => fn (Blueprint $t) => $t->boolean('is_pickup')->default(false),
        ]);
        if ($primaryId && Schema::hasTable('shipping_methods') && Schema::hasColumn('shipping_methods', 'site_id')) {
            DB::table('shipping_methods')->whereNull('site_id')->update(['site_id' => $primaryId]);
        }

        // ---- Orders: B2B/invoice fields, tax, partial payments ----
        $this->addColumns('orders', [
            'company' => fn (Blueprint $t) => $t->string('company')->nullable(),
            'economic_code' => fn (Blueprint $t) => $t->string('economic_code', 60)->nullable(),
            'city' => fn (Blueprint $t) => $t->string('city')->nullable()->index(),
            'postal_code' => fn (Blueprint $t) => $t->string('postal_code', 20)->nullable(),
            'checkout_fields' => fn (Blueprint $t) => $t->json('checkout_fields')->nullable(),
            'payment_method' => fn (Blueprint $t) => $t->string('payment_method')->nullable()->index(),
            'tax_total' => fn (Blueprint $t) => $t->unsignedBigInteger('tax_total')->default(0),
            'paid_amount' => fn (Blueprint $t) => $t->unsignedBigInteger('paid_amount')->default(0),
            'deposit_amount' => fn (Blueprint $t) => $t->unsignedBigInteger('deposit_amount')->default(0),
            'internal_note' => fn (Blueprint $t) => $t->text('internal_note')->nullable(),
            'invoice_token' => fn (Blueprint $t) => $t->string('invoice_token', 64)->nullable()->unique(),
            'fulfillment_applied_at' => fn (Blueprint $t) => $t->timestamp('fulfillment_applied_at')->nullable(),
        ]);
        if (Schema::hasTable('orders')) {
            if (Schema::hasColumn('orders', 'paid_amount') && Schema::hasColumn('orders', 'paid_at')) {
                // Legacy paid orders: paid_at was the only marker.
                DB::table('orders')->whereNotNull('paid_at')->where('paid_amount', 0)
                    ->update(['paid_amount' => DB::raw('total')]);
            }
            if (Schema::hasColumn('orders', 'fulfillment_applied_at') && Schema::hasColumn('orders', 'paid_at')) {
                // v3 already decremented stock / consumed coupons on payment.
                DB::table('orders')->whereNotNull('paid_at')->whereNull('fulfillment_applied_at')
                    ->update(['fulfillment_applied_at' => DB::raw('paid_at')]);
            }
            if (Schema::hasColumn('orders', 'invoice_token')) {
                DB::table('orders')->whereNull('invoice_token')->orderBy('id')
                    ->chunkById(200, function ($orders): void {
                        foreach ($orders as $order) {
                            DB::table('orders')->where('id', $order->id)
                                ->update(['invoice_token' => Str::random(48)]);
                        }
                    });
            }
        }

        // ---- Order items: variant + type snapshot ----
        $this->addColumns('order_items', [
            'variant_id' => fn (Blueprint $t) => $t->unsignedBigInteger('variant_id')->nullable()->index(),
            'product_type' => fn (Blueprint $t) => $t->string('product_type')->nullable()->index(),
            'meta' => fn (Blueprint $t) => $t->json('meta')->nullable(),
        ]);

        // ---- Payments: site ownership + offline receipt ----
        $this->addColumns('payments', [
            'site_id' => fn (Blueprint $t) => $t->unsignedBigInteger('site_id')->nullable()->index(),
            'receipt_path' => fn (Blueprint $t) => $t->string('receipt_path')->nullable(),
        ]);
        if (Schema::hasTable('payments') && Schema::hasTable('orders')
            && Schema::hasColumn('payments', 'site_id')) {
            // Row-by-row backfill (UPDATE ... JOIN is not portable to SQLite).
            DB::table('payments')->whereNull('site_id')->orderBy('id')
                ->chunkById(200, function ($payments): void {
                    foreach ($payments as $payment) {
                        $siteId = DB::table('orders')->where('id', $payment->order_id)->value('site_id');
                        if ($siteId) {
                            DB::table('payments')->where('id', $payment->id)
                                ->update(['site_id' => $siteId]);
                        }
                    }
                });
        }

        // ---- Product variants ----
        if (!Schema::hasTable('product_variants')) {
            Schema::create('product_variants', function (Blueprint $t) {
                $t->id();
                $t->foreignId('product_id')->constrained()->cascadeOnDelete();
                $t->string('name');
                $t->string('sku')->nullable()->index();
                $t->json('attributes')->nullable();
                $t->unsignedBigInteger('price')->nullable();
                $t->unsignedBigInteger('sale_price')->nullable();
                $t->integer('stock')->nullable();
                $t->boolean('manage_stock')->default(false);
                $t->boolean('is_active')->default(true)->index();
                $t->integer('sort_order')->default(0);
                $t->timestamps();
            });
        }

        // ---- Coupon usages (per-user limits, exactly-once redemption) ----
        if (!Schema::hasTable('coupon_usages')) {
            Schema::create('coupon_usages', function (Blueprint $t) {
                $t->id();
                $t->foreignId('coupon_id')->constrained()->cascadeOnDelete();
                $t->unsignedBigInteger('order_id')->nullable()->index();
                $t->unsignedBigInteger('user_id')->nullable()->index();
                $t->unsignedBigInteger('site_id')->nullable()->index();
                $t->string('email')->nullable()->index();
                $t->string('phone', 30)->nullable()->index();
                $t->unsignedBigInteger('discount_amount')->default(0);
                $t->unique(['coupon_id', 'order_id']);
                $t->timestamps();
            });
        }

        // ---- Order status history ----
        if (!Schema::hasTable('order_status_histories')) {
            Schema::create('order_status_histories', function (Blueprint $t) {
                $t->id();
                $t->foreignId('order_id')->constrained()->cascadeOnDelete();
                $t->string('from_status')->nullable();
                $t->string('to_status')->index();
                $t->text('note')->nullable();
                $t->unsignedBigInteger('user_id')->nullable()->index();
                $t->timestamps();
            });
        }

        // ---- Installments ----
        if (!Schema::hasTable('installments')) {
            Schema::create('installments', function (Blueprint $t) {
                $t->id();
                $t->foreignId('order_id')->constrained()->cascadeOnDelete();
                $t->integer('sequence')->default(1);
                $t->unsignedBigInteger('amount')->default(0);
                $t->unsignedBigInteger('paid_amount')->default(0);
                $t->date('due_date')->nullable()->index();
                $t->string('status')->default('pending')->index();
                $t->timestamp('paid_at')->nullable();
                $t->unsignedBigInteger('payment_id')->nullable()->index();
                $t->text('note')->nullable();
                $t->unique(['order_id', 'sequence']);
                $t->timestamps();
            });
        }

        // ---- Abandoned carts ----
        if (!Schema::hasTable('abandoned_carts')) {
            Schema::create('abandoned_carts', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('site_id')->nullable()->index();
                $t->unsignedBigInteger('user_id')->nullable()->index();
                $t->string('email')->nullable()->index();
                $t->string('phone', 30)->nullable()->index();
                $t->string('name')->nullable();
                $t->json('items')->nullable();
                $t->unsignedBigInteger('total')->default(0);
                $t->string('coupon_code')->nullable();
                $t->unsignedBigInteger('shipping_method_id')->nullable();
                $t->json('meta')->nullable();
                $t->timestamp('recovered_at')->nullable()->index();
                $t->unsignedBigInteger('order_id')->nullable()->index();
                $t->timestamp('last_activity_at')->nullable();
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        foreach (['abandoned_carts','installments','order_status_histories','coupon_usages','product_variants'] as $table) {
            Schema::dropIfExists($table);
        }
        $this->dropColumns('payments', ['receipt_path', 'site_id']);
        $this->dropColumns('order_items', ['meta', 'product_type', 'variant_id']);
        $this->dropColumns('orders', [
            'fulfillment_applied_at','invoice_token','internal_note','deposit_amount',
            'paid_amount','tax_total','payment_method','checkout_fields','postal_code',
            'city','economic_code','company',
        ]);
        $this->dropColumns('shipping_methods', [
            'is_pickup','delivery_days','cities','max_weight','min_weight','site_id',
        ]);
        $this->dropColumns('coupons', ['usage_limit_per_user','max_discount','site_id']);
        $this->dropColumns('users', ['is_b2b']);
        $this->dropColumns('products', [
            'related_product_ids','weight','sale_ends_at','sale_starts_at','tier_prices',
            'b2b_price','duration_days','downloadable_file_path','downloadable_media_id',
            'purchase_mode','product_type',
        ]);
        // The per-site coupon unique index is intentionally not reverted to a
        // global one: v4 data may legitimately reuse a code on another site.
    }
};
