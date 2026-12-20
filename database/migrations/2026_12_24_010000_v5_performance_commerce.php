<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Arman v5 (performance + advanced commerce), single migration.
 *
 * Idempotent by design (hasTable / hasColumn guards + try/catch around every
 * index), so it can run on installs that partially applied it or where an
 * equivalent index already exists under another name. Money is stored in
 * Toman as integers, like the rest of Arman. Content tables have no `status`
 * column in this codebase; publication state is `is_published`
 * (+ `published_at` on articles), so the composite indexes use those.
 *
 * New tables: wallet_transactions, loyalty_points, gift_cards,
 * gift_card_redemptions. New columns: users.wallet_balance /
 * users.loyalty_points_balance (cached balances, ledger is the audit trail),
 * products.datasheet_media_id / products.low_stock_threshold, and the
 * wallet/gift-card/loyalty split on orders.
 */
return new class extends Migration
{
    /** @var array<string,array<int,array{0:array<int,string>,1:string}>> table => [columns, index name] */
    private array $indexes = [
        'articles' => [
            [['site_id', 'is_published', 'published_at'], 'v5_articles_site_pub_date_idx'],
            [['site_id', 'category_id', 'is_published'], 'v5_articles_site_cat_pub_idx'],
            [['site_id', 'slug', 'is_published'], 'v5_articles_site_slug_pub_idx'],
        ],
        'products' => [
            [['site_id', 'is_published', 'category_id'], 'v5_products_site_pub_cat_idx'],
            [['site_id', 'slug', 'is_published'], 'v5_products_site_slug_pub_idx'],
            [['site_id', 'is_published', 'sort_order'], 'v5_products_site_pub_sort_idx'],
            [['site_id', 'sku'], 'v5_products_site_sku_idx'],
            [['manage_stock', 'stock'], 'v5_products_stock_idx'],
        ],
        'pages' => [
            [['site_id', 'is_published', 'sort_order'], 'v5_pages_site_pub_sort_idx'],
            [['site_id', 'slug', 'is_published'], 'v5_pages_site_slug_pub_idx'],
            [['site_id', 'is_home', 'is_published'], 'v5_pages_site_home_pub_idx'],
        ],
        'orders' => [
            [['site_id', 'status', 'created_at'], 'v5_orders_site_status_date_idx'],
            [['site_id', 'user_id', 'created_at'], 'v5_orders_site_user_date_idx'],
            [['user_id', 'status', 'created_at'], 'v5_orders_user_status_date_idx'],
            [['status', 'paid_at'], 'v5_orders_status_paid_idx'],
        ],
        'leads' => [
            [['site_id', 'status', 'created_at'], 'v5_leads_site_status_date_idx'],
            [['site_id', 'assigned_to', 'status'], 'v5_leads_site_assignee_idx'],
            [['assigned_to', 'status', 'created_at'], 'v5_leads_assignee_status_idx'],
            [['site_id', 'source', 'status'], 'v5_leads_site_source_status_idx'],
        ],
        'media' => [
            [['site_id', 'folder_id', 'created_at'], 'v5_media_site_folder_date_idx'],
            [['site_id', 'mime_type', 'created_at'], 'v5_media_site_mime_date_idx'],
        ],
        'comments' => [
            [['status', 'created_at'], 'v5_comments_status_date_idx'],
            [['commentable_type', 'commentable_id', 'status', 'created_at'], 'v5_comments_target_status_idx'],
            [['user_id', 'created_at'], 'v5_comments_user_date_idx'],
        ],
        'redirects' => [
            [['is_active', 'source'], 'v5_redirects_active_source_idx'],
            // Only added when a site_id column exists (multisite redirects).
            [['site_id', 'is_active', 'source'], 'v5_redirects_site_active_idx'],
        ],
        'order_items' => [
            [['order_id', 'product_id'], 'v5_order_items_order_product_idx'],
            [['product_id', 'created_at'], 'v5_order_items_product_date_idx'],
            [['variant_id', 'created_at'], 'v5_order_items_variant_date_idx'],
        ],
        'product_variants' => [
            [['product_id', 'is_active', 'sort_order'], 'v5_variants_product_active_idx'],
            [['sku', 'is_active'], 'v5_variants_sku_active_idx'],
            [['manage_stock', 'stock'], 'v5_variants_stock_idx'],
        ],
    ];

    public function up(): void
    {
        $this->addColumns();
        $this->createTables();
        foreach ($this->indexes as $table => $definitions) {
            foreach ($definitions as [$columns, $name]) {
                $this->addIndex($table, $columns, $name);
            }
        }
    }

    public function down(): void
    {
        foreach ($this->indexes as $table => $definitions) {
            if (!Schema::hasTable($table)) continue;
            foreach ($definitions as [, $name]) {
                try {
                    Schema::table($table, fn (Blueprint $t) => $t->dropIndex($name));
                } catch (Throwable) {
                    // Index was never created (guarded up()) or already dropped.
                }
            }
        }
        foreach (['gift_card_redemptions', 'gift_cards', 'loyalty_points', 'wallet_transactions'] as $table) {
            Schema::dropIfExists($table);
        }
        $columns = [
            'users' => ['wallet_balance', 'loyalty_points_balance'],
            'products' => ['datasheet_media_id', 'low_stock_threshold'],
            'orders' => [
                'wallet_amount', 'gift_card_amount', 'gift_card_code',
                'loyalty_points_used', 'loyalty_discount_amount', 'loyalty_points_earned',
            ],
        ];
        foreach ($columns as $table => $cols) {
            if (!Schema::hasTable($table)) continue;
            foreach ($cols as $col) {
                if (Schema::hasColumn($table, $col)) {
                    Schema::table($table, fn (Blueprint $t) => $t->dropColumn($col));
                }
            }
        }
    }

    private function addColumns(): void
    {
        // Cached balances live on users so wallet/loyalty debits can lock one
        // row (SELECT ... FOR UPDATE) instead of summing the whole ledger.
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $t): void {
                if (!Schema::hasColumn('users', 'wallet_balance')) {
                    $t->bigInteger('wallet_balance')->default(0);
                }
                if (!Schema::hasColumn('users', 'loyalty_points_balance')) {
                    $t->bigInteger('loyalty_points_balance')->default(0);
                }
            });
        }
        if (Schema::hasTable('products')) {
            Schema::table('products', function (Blueprint $t): void {
                // Industrial datasheet (PDF) as a media row; catalog_media_id
                // stays the general catalog file. Download is streamed by
                // ProductDatasheetController, never linked directly.
                if (!Schema::hasColumn('products', 'datasheet_media_id')) {
                    $t->unsignedBigInteger('datasheet_media_id')->nullable()->index();
                }
                if (!Schema::hasColumn('products', 'low_stock_threshold')) {
                    $t->unsignedInteger('low_stock_threshold')->nullable();
                }
            });
        }
        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $t): void {
                foreach (['wallet_amount', 'gift_card_amount', 'loyalty_discount_amount'] as $col) {
                    if (!Schema::hasColumn('orders', $col)) {
                        $t->unsignedBigInteger($col)->default(0);
                    }
                }
                foreach (['loyalty_points_used', 'loyalty_points_earned'] as $col) {
                    if (!Schema::hasColumn('orders', $col)) {
                        $t->unsignedBigInteger($col)->default(0);
                    }
                }
                if (!Schema::hasColumn('orders', 'gift_card_code')) {
                    $t->string('gift_card_code', 40)->nullable()->index();
                }
            });
        }
    }

    private function createTables(): void
    {
        if (!Schema::hasTable('wallet_transactions')) {
            Schema::create('wallet_transactions', function (Blueprint $t): void {
                $t->id();
                $t->unsignedBigInteger('site_id')->nullable()->index();
                $t->foreignId('user_id')->constrained()->cascadeOnDelete();
                $t->unsignedBigInteger('order_id')->nullable()->index();
                // credit|debit ; amount is always positive, type gives the sign.
                $t->string('type', 20)->index();
                $t->unsignedBigInteger('amount');
                $t->bigInteger('balance_after')->default(0);
                // Idempotency key (e.g. order:123:wallet); unique when present.
                $t->string('reference', 120)->nullable()->unique();
                $t->string('description')->nullable();
                $t->json('meta')->nullable();
                $t->timestamps();
                $t->index(['user_id', 'created_at'], 'v5_wallet_user_date_idx');
                $t->index(['site_id', 'type', 'created_at'], 'v5_wallet_site_type_date_idx');
            });
        }
        if (!Schema::hasTable('loyalty_points')) {
            Schema::create('loyalty_points', function (Blueprint $t): void {
                $t->id();
                $t->unsignedBigInteger('site_id')->nullable()->index();
                $t->foreignId('user_id')->constrained()->cascadeOnDelete();
                $t->unsignedBigInteger('order_id')->nullable()->index();
                // earn|redeem|adjust|expire|refund ; points is signed.
                $t->string('type', 20)->index();
                $t->bigInteger('points');
                $t->bigInteger('balance_after')->default(0);
                $t->string('reference', 120)->nullable()->unique();
                $t->timestamp('expires_at')->nullable()->index();
                $t->string('description')->nullable();
                $t->json('meta')->nullable();
                $t->timestamps();
                $t->index(['user_id', 'created_at'], 'v5_loyalty_user_date_idx');
                $t->index(['site_id', 'type', 'created_at'], 'v5_loyalty_site_type_date_idx');
            });
        }
        if (!Schema::hasTable('gift_cards')) {
            Schema::create('gift_cards', function (Blueprint $t): void {
                $t->id();
                $t->unsignedBigInteger('site_id')->nullable()->index();
                // Stored normalised (upper-case, no spaces); shown grouped.
                $t->string('code', 40)->unique();
                $t->unsignedBigInteger('initial_amount');
                $t->unsignedBigInteger('balance');
                // active|disabled|used|expired
                $t->string('status', 20)->default('active')->index();
                $t->unsignedBigInteger('purchaser_user_id')->nullable()->index();
                $t->unsignedBigInteger('order_id')->nullable()->index();
                $t->string('recipient_name')->nullable();
                $t->string('recipient_email')->nullable()->index();
                $t->text('message')->nullable();
                $t->timestamp('expires_at')->nullable()->index();
                $t->timestamp('last_used_at')->nullable();
                $t->json('meta')->nullable();
                $t->timestamps();
                $t->index(['site_id', 'status', 'expires_at'], 'v5_gift_site_status_exp_idx');
            });
        }
        if (!Schema::hasTable('gift_card_redemptions')) {
            Schema::create('gift_card_redemptions', function (Blueprint $t): void {
                $t->id();
                $t->foreignId('gift_card_id')->constrained()->cascadeOnDelete();
                $t->unsignedBigInteger('order_id')->nullable()->index();
                $t->unsignedBigInteger('user_id')->nullable()->index();
                $t->unsignedBigInteger('amount');
                $t->unsignedBigInteger('balance_after')->default(0);
                $t->string('reference', 120)->nullable()->unique();
                $t->timestamps();
                $t->index(['gift_card_id', 'created_at'], 'v5_gift_red_card_date_idx');
            });
        }
    }

    /** @param array<int,string> $columns */
    private function addIndex(string $table, array $columns, string $name): void
    {
        if (!Schema::hasTable($table)) return;
        foreach ($columns as $column) {
            if (!Schema::hasColumn($table, $column)) return;
        }
        try {
            Schema::table($table, fn (Blueprint $t) => $t->index($columns, $name));
        } catch (Throwable) {
            // Duplicate index (same name, or an equivalent one) — not an error.
        }
    }
};
