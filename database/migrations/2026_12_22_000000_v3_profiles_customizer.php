<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
return new class extends Migration
{
    public function up(): void
    {
        $primaryId = Schema::hasTable('sites')
            ? (DB::table('sites')->where('is_primary', true)->value('id') ?? DB::table('sites')->orderBy('id')->value('id'))
            : null;

        // ---- Site ownership for media/forms/customers (multisite hardening) ----
        foreach (['media','custom_forms','users'] as $table) {
            if (Schema::hasTable($table) && !Schema::hasColumn($table, 'site_id')) {
                Schema::table($table, fn (Blueprint $t) => $t->unsignedBigInteger('site_id')->nullable()->index());
            }
            if ($primaryId && Schema::hasTable($table) && Schema::hasColumn($table, 'site_id')) {
                DB::table($table)->whereNull('site_id')->update(['site_id' => $primaryId]);
            }
        }
        foreach (['pages','articles','products','categories','menus'] as $table) {
            if ($primaryId && Schema::hasTable($table) && Schema::hasColumn($table, 'site_id')) {
                DB::table($table)->whereNull('site_id')->update(['site_id' => $primaryId]);
            }
        }

        // ---- Slug/location uniqueness per site instead of globally ----
        foreach (['pages','articles','products','categories','custom_forms'] as $table) {
            if (!Schema::hasTable($table) || !Schema::hasColumn($table, 'site_id')) continue;
            try { Schema::table($table, fn (Blueprint $t) => $t->dropUnique(['slug'])); } catch (Throwable) {}
            try { Schema::table($table, fn (Blueprint $t) => $t->unique(['site_id','slug'])); } catch (Throwable) {}
        }
        if (Schema::hasTable('menus') && Schema::hasColumn('menus', 'site_id')) {
            try { Schema::table('menus', fn (Blueprint $t) => $t->dropUnique(['location'])); } catch (Throwable) {}
            try { Schema::table('menus', fn (Blueprint $t) => $t->unique(['site_id','location'])); } catch (Throwable) {}
        }

        // ---- Product catalog / RFQ fields ----
        if (Schema::hasTable('products')) {
            Schema::table('products', function (Blueprint $t) {
                if (!Schema::hasColumn('products', 'specs')) $t->json('specs')->nullable();
                if (!Schema::hasColumn('products', 'catalog_media_id')) $t->unsignedBigInteger('catalog_media_id')->nullable()->index();
                if (!Schema::hasColumn('products', 'quote_enabled')) $t->boolean('quote_enabled')->default(true);
                if (!Schema::hasColumn('products', 'price_label')) $t->string('price_label')->nullable();
            });
        }

        if (!Schema::hasTable('showcase_items')) {
            Schema::create('showcase_items', function (Blueprint $t) {
                $t->id(); $t->unsignedBigInteger('site_id')->nullable()->index();
                $t->string('type')->index(); $t->string('title'); $t->string('slug');
                $t->unique(['site_id','slug']);
                $t->text('excerpt')->nullable(); $t->longText('body')->nullable();
                $t->unsignedBigInteger('cover_media_id')->nullable()->index();
                $t->json('meta')->nullable(); $t->integer('sort_order')->default(0);
                $t->boolean('is_published')->default(true)->index(); $t->timestamps();
            });
        }
        if (!Schema::hasTable('reusable_blocks')) {
            Schema::create('reusable_blocks', function (Blueprint $t) {
                $t->id(); $t->unsignedBigInteger('site_id')->nullable()->index();
                $t->string('title'); $t->string('slug'); $t->unique(['site_id','slug']);
                $t->json('blocks')->nullable(); $t->boolean('is_active')->default(true); $t->timestamps();
            });
        }
        if (!Schema::hasTable('product_quotes')) {
            Schema::create('product_quotes', function (Blueprint $t) {
                $t->id(); $t->unsignedBigInteger('site_id')->nullable()->index();
                $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
                $t->string('name'); $t->string('company')->nullable();
                $t->string('phone'); $t->string('email')->nullable();
                $t->integer('quantity')->nullable(); $t->text('message')->nullable();
                $t->string('status')->default('new')->index(); $t->text('admin_note')->nullable();
                $t->string('ip_address', 45)->nullable(); $t->timestamps();
            });
        }
        if (!Schema::hasTable('booking_requests')) {
            Schema::create('booking_requests', function (Blueprint $t) {
                $t->id(); $t->unsignedBigInteger('site_id')->nullable()->index();
                $t->string('name'); $t->string('phone'); $t->string('email')->nullable();
                $t->string('service')->nullable(); $t->date('preferred_date')->nullable();
                $t->string('preferred_time', 30)->nullable(); $t->integer('guests')->nullable();
                $t->text('message')->nullable(); $t->string('status')->default('new')->index();
                $t->text('admin_note')->nullable(); $t->string('ip_address', 45)->nullable(); $t->timestamps();
            });
        }
        if (!Schema::hasTable('content_types')) {
            Schema::create('content_types', function (Blueprint $t) {
                $t->id(); $t->unsignedBigInteger('site_id')->nullable()->index();
                $t->string('name'); $t->string('slug'); $t->unique(['site_id','slug']);
                $t->text('description')->nullable(); $t->json('fields')->nullable();
                $t->boolean('is_active')->default(true)->index(); $t->timestamps();
            });
        }
        if (!Schema::hasTable('content_entries')) {
            Schema::create('content_entries', function (Blueprint $t) {
                $t->id(); $t->unsignedBigInteger('site_id')->nullable()->index();
                $t->foreignId('content_type_id')->constrained()->cascadeOnDelete();
                $t->string('title'); $t->string('slug'); $t->unique(['site_id','slug']);
                $t->text('excerpt')->nullable(); $t->longText('body')->nullable();
                $t->unsignedBigInteger('cover_media_id')->nullable()->index();
                $t->json('data')->nullable(); $t->string('meta_title')->nullable();
                $t->string('meta_description', 320)->nullable();
                $t->integer('sort_order')->default(0);
                $t->boolean('is_published')->default(false)->index(); $t->timestamps();
            });
        }
    }
    public function down(): void
    {
        foreach (['content_entries','content_types','booking_requests','product_quotes','reusable_blocks','showcase_items'] as $table) {
            Schema::dropIfExists($table);
        }
        if (Schema::hasTable('products')) {
            foreach (['specs','catalog_media_id','quote_enabled','price_label'] as $col) {
                if (Schema::hasColumn('products', $col)) Schema::table('products', fn (Blueprint $t) => $t->dropColumn($col));
            }
        }
        foreach (['media','custom_forms','users'] as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'site_id')) {
                Schema::table($table, fn (Blueprint $t) => $t->dropColumn('site_id'));
            }
        }
        // Per-site unique indexes are intentionally not reverted to global ones:
        // data created under v3 may legitimately reuse a slug on another site.
    }
};
