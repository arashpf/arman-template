<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
return new class extends Migration
{
    public function up(): void
    {
        // ---- Roles (phase 3) ----
        if (!Schema::hasColumn('users', 'role')) {
            Schema::table('users', fn (Blueprint $t) => $t->string('role')->default('customer')->index());
            // Backfill: existing admins keep full access.
            DB::table('users')->where('is_admin', true)->update(['role' => 'admin']);
        }
        if (!Schema::hasColumn('users', 'phone')) {
            Schema::table('users', fn (Blueprint $t) => $t->string('phone')->nullable());
        }

        // ---- Multisite (phase 4) ----
        if (!Schema::hasTable('sites')) {
            Schema::create('sites', function (Blueprint $t) {
                $t->id(); $t->string('name'); $t->string('domain')->nullable()->unique();
                $t->boolean('is_primary')->default(false)->index();
                $t->boolean('is_active')->default(true);
                $t->json('settings')->nullable(); $t->timestamps();
            });
            DB::table('sites')->insert([
                'name' => 'سایت اصلی', 'domain' => null, 'is_primary' => true, 'is_active' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        foreach (['pages','articles','products','categories','menus'] as $table) {
            if (Schema::hasTable($table) && !Schema::hasColumn($table, 'site_id')) {
                Schema::table($table, fn (Blueprint $t) => $t->unsignedBigInteger('site_id')->nullable()->index());
            }
        }

        // ---- Page builder + homepage blocks (phase 2) ----
        if (Schema::hasTable('pages') && !Schema::hasColumn('pages', 'blocks')) {
            Schema::table('pages', function (Blueprint $t) {
                $t->json('blocks')->nullable();
                $t->boolean('is_home')->default(false)->index();
            });
        }

        // ---- Media folders (phase 2) ----
        if (!Schema::hasTable('media_folders')) {
            Schema::create('media_folders', function (Blueprint $t) {
                $t->id(); $t->string('name');
                $t->unsignedBigInteger('parent_id')->nullable()->index();
                $t->integer('sort_order')->default(0); $t->timestamps();
            });
        }
        if (Schema::hasTable('media')) {
            Schema::table('media', function (Blueprint $t) {
                if (!Schema::hasColumn('media', 'folder_id')) $t->unsignedBigInteger('folder_id')->nullable()->index();
                if (!Schema::hasColumn('media', 'title')) $t->string('title')->nullable();
                if (!Schema::hasColumn('media', 'caption')) $t->text('caption')->nullable();
            });
        }

        // ---- Shop (phase 3) ----
        if (Schema::hasTable('products')) {
            Schema::table('products', function (Blueprint $t) {
                if (!Schema::hasColumn('products', 'sku')) $t->string('sku')->nullable()->index();
                if (!Schema::hasColumn('products', 'stock')) $t->integer('stock')->nullable();
                if (!Schema::hasColumn('products', 'manage_stock')) $t->boolean('manage_stock')->default(false);
                if (!Schema::hasColumn('products', 'sale_price')) $t->unsignedBigInteger('sale_price')->nullable();
            });
        }
        if (!Schema::hasTable('coupons')) {
            Schema::create('coupons', function (Blueprint $t) {
                $t->id(); $t->string('code')->unique(); $t->string('type')->default('percent');
                $t->integer('value')->default(0); $t->unsignedBigInteger('min_total')->default(0);
                $t->integer('max_uses')->nullable(); $t->integer('used_count')->default(0);
                $t->timestamp('starts_at')->nullable(); $t->timestamp('expires_at')->nullable();
                $t->boolean('is_active')->default(true); $t->timestamps();
            });
        }
        if (!Schema::hasTable('shipping_methods')) {
            Schema::create('shipping_methods', function (Blueprint $t) {
                $t->id(); $t->string('title'); $t->unsignedBigInteger('cost')->default(0);
                $t->unsignedBigInteger('free_over')->nullable();
                $t->boolean('is_active')->default(true); $t->integer('sort_order')->default(0);
                $t->timestamps();
            });
            // No seeded shipping method (fix-14): an active free method
            // was auto-selected at checkout and silently overrode the
            // paid methods the admin added later. The admin creates the
            // real methods in the panel; checkout asks for one first.
        }
        if (!Schema::hasTable('orders')) {
            Schema::create('orders', function (Blueprint $t) {
                $t->id(); $t->unsignedBigInteger('user_id')->nullable()->index();
                $t->unsignedBigInteger('site_id')->nullable()->index();
                $t->string('number')->unique(); $t->string('status')->default('pending')->index();
                $t->string('customer_name'); $t->string('customer_email')->nullable();
                $t->string('customer_phone')->nullable(); $t->text('address')->nullable();
                $t->text('note')->nullable();
                $t->unsignedBigInteger('subtotal')->default(0);
                $t->unsignedBigInteger('discount_total')->default(0);
                $t->unsignedBigInteger('shipping_total')->default(0);
                $t->unsignedBigInteger('total')->default(0);
                $t->string('coupon_code')->nullable();
                $t->unsignedBigInteger('shipping_method_id')->nullable();
                $t->timestamp('paid_at')->nullable(); $t->timestamps();
            });
        }
        if (!Schema::hasTable('order_items')) {
            Schema::create('order_items', function (Blueprint $t) {
                $t->id(); $t->foreignId('order_id')->constrained()->cascadeOnDelete();
                $t->unsignedBigInteger('product_id')->nullable()->index();
                $t->string('title'); $t->unsignedBigInteger('price')->default(0);
                $t->integer('quantity')->default(1); $t->unsignedBigInteger('total')->default(0);
                $t->timestamps();
            });
        }
        if (!Schema::hasTable('payments')) {
            Schema::create('payments', function (Blueprint $t) {
                $t->id(); $t->foreignId('order_id')->constrained()->cascadeOnDelete();
                $t->string('gateway')->default('zibal');
                $t->unsignedBigInteger('amount')->default(0);
                $t->string('status')->default('pending')->index();
                $t->string('authority')->nullable()->index();
                $t->string('ref_id')->nullable(); $t->json('payload')->nullable();
                $t->timestamps();
            });
        }

        // ---- Forms, newsletter, comments (phase 3) ----
        if (!Schema::hasTable('custom_forms')) {
            Schema::create('custom_forms', function (Blueprint $t) {
                $t->id(); $t->string('title'); $t->string('slug')->unique();
                $t->text('description')->nullable(); $t->json('fields')->nullable();
                $t->boolean('is_active')->default(true);
                $t->string('success_message')->nullable(); $t->timestamps();
            });
        }
        if (!Schema::hasTable('form_submissions')) {
            Schema::create('form_submissions', function (Blueprint $t) {
                $t->id(); $t->foreignId('custom_form_id')->constrained()->cascadeOnDelete();
                $t->json('data')->nullable(); $t->string('ip_address', 45)->nullable();
                $t->boolean('is_read')->default(false)->index(); $t->timestamps();
            });
        }
        if (!Schema::hasTable('newsletter_subscribers')) {
            Schema::create('newsletter_subscribers', function (Blueprint $t) {
                $t->id(); $t->string('email')->unique(); $t->string('name')->nullable();
                $t->string('token', 64)->index();
                $t->timestamp('confirmed_at')->nullable();
                $t->timestamp('unsubscribed_at')->nullable(); $t->timestamps();
            });
        }
        if (!Schema::hasTable('comments')) {
            Schema::create('comments', function (Blueprint $t) {
                $t->id(); $t->string('commentable_type'); $t->unsignedBigInteger('commentable_id');
                $t->index(['commentable_type', 'commentable_id']);
                $t->unsignedBigInteger('user_id')->nullable()->index();
                $t->string('name'); $t->string('email')->nullable(); $t->text('body');
                $t->string('status')->default('pending')->index();
                $t->string('ip_address', 45)->nullable(); $t->timestamps();
            });
        }

        // ---- Redirects, activity, API tokens (phase 4) ----
        if (!Schema::hasTable('redirects')) {
            Schema::create('redirects', function (Blueprint $t) {
                $t->id(); $t->string('source')->unique(); $t->string('destination');
                $t->integer('status_code')->default(301);
                $t->boolean('is_active')->default(true);
                $t->unsignedBigInteger('hits')->default(0); $t->timestamps();
            });
        }
        if (!Schema::hasTable('activity_logs')) {
            Schema::create('activity_logs', function (Blueprint $t) {
                $t->id(); $t->unsignedBigInteger('user_id')->nullable()->index();
                $t->string('action')->index(); $t->string('subject_type')->nullable();
                $t->unsignedBigInteger('subject_id')->nullable();
                $t->text('description')->nullable(); $t->string('ip_address', 45)->nullable();
                $t->timestamps();
            });
        }
        if (!Schema::hasTable('api_tokens')) {
            Schema::create('api_tokens', function (Blueprint $t) {
                $t->id(); $t->unsignedBigInteger('user_id')->index();
                $t->string('name'); $t->string('token_hash', 64)->unique();
                $t->json('abilities')->nullable();
                $t->timestamp('last_used_at')->nullable();
                $t->timestamp('expires_at')->nullable(); $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        foreach (['api_tokens','activity_logs','redirects','comments','newsletter_subscribers',
                  'form_submissions','custom_forms','payments','order_items','orders',
                  'shipping_methods','coupons','media_folders','sites'] as $table) {
            Schema::dropIfExists($table);
        }
        $columns = [
            'users' => ['role','phone'],
            'pages' => ['blocks','is_home','site_id'],
            'articles' => ['site_id'], 'products' => ['site_id','sku','stock','manage_stock','sale_price'],
            'categories' => ['site_id'], 'menus' => ['site_id'],
            'media' => ['folder_id','title','caption'],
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
};
