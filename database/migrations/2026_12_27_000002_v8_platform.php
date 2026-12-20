<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Arman v8 (section A): double-entry accounting, unified notifications
 * (templates/preferences/logs/push subscriptions), feature flags +
 * privacy-preserving experiment aggregates, privacy requests, and the
 * remaining guarded read indexes. Same guarded style as v7 migrations.
 */
return new class extends Migration
{
    public function up(): void
    {
        // 5) Double-entry accounting: accounts, journal entries, lines.
        //    reference is the idempotency key (unique) for auto-postings.
        $this->create('accounting_accounts', function (Blueprint $t): void {
            $t->id();
            $t->unsignedBigInteger('site_id')->nullable()->index();
            $t->string('code', 20)->index();
            $t->string('name', 190);
            $t->string('type', 20)->default('asset')->index(); // asset|liability|equity|revenue|expense
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->unique(['site_id', 'code'], 'v8_account_site_code_unique');
        });
        $this->create('accounting_entries', function (Blueprint $t): void {
            $t->id();
            $t->unsignedBigInteger('site_id')->nullable()->index();
            $t->string('reference', 160)->unique(); // idempotency key
            $t->string('source_type', 60)->nullable()->index();
            $t->unsignedBigInteger('source_id')->nullable()->index();
            $t->string('description', 500)->nullable();
            $t->string('status', 20)->default('posted')->index(); // posted|reversed
            $t->date('entry_date')->nullable()->index();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
        });
        $this->create('accounting_lines', function (Blueprint $t): void {
            $t->id();
            $t->unsignedBigInteger('accounting_entry_id')->index();
            $t->unsignedBigInteger('accounting_account_id')->index();
            $t->unsignedBigInteger('debit')->default(0);
            $t->unsignedBigInteger('credit')->default(0);
            $t->string('memo', 500)->nullable();
            $t->timestamps();
            $t->index(['accounting_account_id', 'id'], 'v8_acct_lines_account_idx');
        });

        // 8) Unified notifications.
        $this->create('notification_templates', function (Blueprint $t): void {
            $t->id();
            $t->unsignedBigInteger('site_id')->nullable()->index();
            $t->string('key', 80)->index();
            $t->string('channel', 20)->default('sms')->index(); // sms|email|panel|push
            $t->string('subject', 190)->nullable();
            $t->text('body');
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->unique(['site_id', 'key', 'channel'], 'v8_notif_tpl_unique');
        });
        $this->create('notification_preferences', function (Blueprint $t): void {
            $t->id();
            $t->unsignedBigInteger('user_id')->index();
            $t->string('channel', 20)->index();
            $t->string('topic', 60)->default('*');
            $t->boolean('enabled')->default(true);
            $t->timestamps();
            $t->unique(['user_id', 'channel', 'topic'], 'v8_notif_pref_unique');
        });
        $this->create('notification_logs', function (Blueprint $t): void {
            $t->id();
            $t->unsignedBigInteger('site_id')->nullable()->index();
            $t->unsignedBigInteger('user_id')->nullable()->index();
            $t->string('channel', 20)->index();
            $t->string('topic', 60)->nullable()->index();
            $t->string('recipient_hash', 64)->nullable()->index(); // sha256, never the raw address
            $t->string('recipient_hint', 40)->nullable(); // masked, e.g. 0912***6789
            $t->string('status', 20)->default('sent')->index(); // sent|failed|skipped|rate_limited|opted_out
            $t->string('provider', 60)->nullable();
            $t->string('error', 500)->nullable();
            $t->json('meta')->nullable();
            $t->timestamps();
            $t->index(['channel', 'created_at'], 'v8_notif_log_channel_idx');
        });
        $this->create('push_subscriptions', function (Blueprint $t): void {
            $t->id();
            $t->unsignedBigInteger('site_id')->nullable()->index();
            $t->unsignedBigInteger('user_id')->index();
            $t->string('endpoint_hash', 64)->unique();
            $t->text('endpoint'); // encrypted cast
            $t->text('public_key')->nullable(); // encrypted cast (p256dh)
            $t->text('auth_secret')->nullable(); // encrypted cast
            $t->string('user_agent', 500)->nullable();
            $t->timestamp('last_used_at')->nullable();
            $t->timestamps();
        });

        // 9) Feature flags + A/B experiments. Conversion stats are daily
        //    aggregates only — no user id, no IP, no cookie id stored.
        $this->create('feature_flags', function (Blueprint $t): void {
            $t->id();
            $t->unsignedBigInteger('site_id')->nullable()->index();
            $t->string('key', 80)->index();
            $t->string('name', 190)->nullable();
            $t->boolean('is_enabled')->default(false);
            $t->unsignedInteger('rollout_percent')->default(0); // 0..100, stable hash bucket
            $t->json('site_ids')->nullable();
            $t->json('user_ids')->nullable();
            $t->timestamps();
            $t->unique(['site_id', 'key'], 'v8_flag_site_key_unique');
        });
        $this->create('experiments', function (Blueprint $t): void {
            $t->id();
            $t->unsignedBigInteger('site_id')->nullable()->index();
            $t->string('key', 80)->index();
            $t->string('name', 190);
            $t->string('kind', 24)->default('headline'); // headline|button|landing|other
            $t->json('variants'); // [{key,label,weight,payload}]
            $t->boolean('is_active')->default(false)->index();
            $t->timestamp('starts_at')->nullable();
            $t->timestamp('ends_at')->nullable();
            $t->timestamps();
            $t->unique(['site_id', 'key'], 'v8_experiment_site_key_unique');
        });
        $this->create('experiment_events', function (Blueprint $t): void {
            $t->id();
            $t->unsignedBigInteger('experiment_id')->index();
            $t->string('variant_key', 60)->index();
            $t->string('event', 40)->index(); // exposure|conversion
            $t->date('day')->index();
            $t->unsignedInteger('count')->default(0);
            $t->timestamps();
            $t->unique(['experiment_id', 'variant_key', 'event', 'day'], 'v8_exp_event_unique');
        });

        // 11) Privacy requests (export/delete) with an audit trail.
        $this->create('privacy_requests', function (Blueprint $t): void {
            $t->id();
            $t->unsignedBigInteger('site_id')->nullable()->index();
            $t->unsignedBigInteger('user_id')->index();
            $t->string('type', 20)->index(); // export|delete
            $t->string('status', 20)->default('pending')->index(); // pending|processing|done|rejected
            $t->string('note', 500)->nullable();
            $t->timestamp('processed_at')->nullable();
            $t->unsignedBigInteger('processed_by')->nullable();
            $t->timestamps();
        });

        // 10) Remaining read indexes (plain only, try/catch per index).
        $indexes = [
            ['payments', ['gateway', 'status', 'created_at'], 'v8_payments_gateway_status_idx'],
            ['wallet_transactions', ['user_id', 'created_at'], 'v8_wallet_user_created_idx'],
            ['vendor_commissions', ['vendor_id', 'status', 'created_at'], 'v8_vendor_comm_created_idx'],
            ['order_items', ['dynamic_price_rule_id'], 'v8_order_items_dyn_rule_idx'],
            ['notifications', ['notifiable_type', 'notifiable_id', 'read_at'], 'v8_notifications_unread_idx'],
            ['page_views', ['created_at'], 'v8_page_views_created_idx'],
            ['abandoned_carts', ['last_activity_at'], 'v8_abandoned_carts_activity_idx'],
            ['login_attempts', ['created_at'], 'v8_login_attempts_created_idx'],
            ['user_subscriptions', ['status', 'next_charge_at'], 'v8_subscriptions_charge_idx'],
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
        foreach (['privacy_requests', 'experiment_events', 'experiments', 'feature_flags',
                  'push_subscriptions', 'notification_logs', 'notification_preferences',
                  'notification_templates', 'accounting_lines', 'accounting_entries',
                  'accounting_accounts'] as $table) {
            Schema::dropIfExists($table);
        }
        // v8_* read indexes are left in place on rollback (harmless).
    }

    private function create(string $table, callable $callback): void
    {
        if (!Schema::hasTable($table)) Schema::create($table, $callback);
    }
};
