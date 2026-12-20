<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Arman v7: API token scope/revocation, security events, inbound webhooks, read indexes. Every change is guarded (hasTable/hasColumn) so the migration is
 * safe on partially migrated installs and re-runnable after a failure.
 * No foreign-key constraints: matches the existing schema style
 * (unsignedBigInteger + index), so table creation order never matters. */
return new class extends Migration
{
    public function up(): void
    {
        // API tokens gain site scope + revocation (abilities already = scopes,
        // expires_at already existed). All nullable: old tokens keep working.
        $this->addColumns('api_tokens', function (Blueprint $t): void {
            if (!Schema::hasColumn('api_tokens', 'site_id')) $t->unsignedBigInteger('site_id')->nullable()->index();
            if (!Schema::hasColumn('api_tokens', 'revoked_at')) $t->timestamp('revoked_at')->nullable()->index();
            if (!Schema::hasColumn('api_tokens', 'last_used_ip')) $t->string('last_used_ip', 64)->nullable();
        });

        $this->create('security_events', function (Blueprint $t): void {
            $t->id();
            $t->unsignedBigInteger('site_id')->nullable()->index();
            $t->unsignedBigInteger('user_id')->nullable()->index();
            $t->string('type', 80)->index();
            $t->string('severity', 20)->default('warning')->index();
            $t->string('ip_address', 64)->nullable()->index();
            $t->string('user_agent', 500)->nullable();
            $t->string('path', 500)->nullable();
            $t->json('context')->nullable();
            $t->timestamp('alerted_at')->nullable();
            $t->timestamp('acknowledged_at')->nullable()->index();
            $t->unsignedBigInteger('acknowledged_by')->nullable();
            $t->timestamps();
            $t->index(['type', 'ip_address', 'created_at'], 'security_events_throttle_idx');
        });

        $this->create('inbound_webhook_endpoints', function (Blueprint $t): void {
            $t->id();
            $t->unsignedBigInteger('site_id')->nullable()->index();
            $t->string('name', 190);
            // Globally unique slug: the public URL carries no site segment.
            $t->string('slug', 191)->unique();
            $t->text('secret'); // encrypted cast
            $t->json('events')->nullable();
            $t->boolean('is_active')->default(true)->index();
            $t->timestamp('last_received_at')->nullable();
            $t->timestamps();
        });

        $this->create('inbound_webhook_events', function (Blueprint $t): void {
            $t->id();
            $t->unsignedBigInteger('site_id')->nullable()->index();
            $t->unsignedBigInteger('endpoint_id')->index();
            $t->string('event_id', 160);
            $t->string('event_type', 120)->index();
            $t->json('payload')->nullable();
            $t->boolean('signature_valid')->default(false);
            $t->string('status', 20)->default('received')->index();
            $t->string('ip_address', 64)->nullable();
            $t->timestamp('processed_at')->nullable();
            $t->timestamps();
            // Replay guard: the same signed event can be stored only once.
            $t->unique(['endpoint_id', 'event_id'], 'inbound_webhook_events_replay_unique');
        });

        // Read-path indexes on existing tables. Plain indexes only (never a
        // new unique over legacy data); each is try/catch so a duplicate
        // index name or a missing column can never break the upgrade.
        $indexes = [
            ['orders', ['site_id', 'status', 'created_at'], 'v7_orders_site_status_created_idx'],
            ['orders', ['user_id', 'status'], 'v7_orders_user_status_idx'],
            ['order_items', ['order_id', 'product_id'], 'v7_order_items_order_product_idx'],
            ['payments', ['order_id', 'status'], 'v7_payments_order_status_idx'],
            ['products', ['site_id', 'is_published', 'category_id'], 'v7_products_site_pub_cat_idx'],
            ['leads', ['site_id', 'status', 'created_at'], 'v7_leads_site_status_created_idx'],
            ['calendar_bookings', ['site_id', 'status', 'date'], 'v7_calendar_bookings_site_status_date_idx'],
            ['table_orders', ['site_id', 'status'], 'v7_table_orders_site_status_idx'],
        ];
        foreach ($indexes as [$table, $columns, $name]) {
            if (!Schema::hasTable($table)) continue;
            foreach ($columns as $column) {
                if (!Schema::hasColumn($table, $column)) continue 2;
            }
            try {
                Schema::table($table, fn (Blueprint $t) => $t->index($columns, $name));
            } catch (Throwable) {
                // Index already exists (re-run) — nothing to do.
            }
        }
    }

    public function down(): void
    {
        foreach (['inbound_webhook_events', 'inbound_webhook_endpoints', 'security_events'] as $table) {
            Schema::dropIfExists($table);
        }
        $this->dropColumns('api_tokens', ['site_id', 'revoked_at', 'last_used_ip']);
        // v7_* read indexes are left in place on rollback: dropping them is
        // optional and keeping them cannot break older code.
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
