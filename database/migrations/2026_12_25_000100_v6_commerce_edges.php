<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Arman v6 (section B): commerce edges, paid courses, table payment,
 * HTML campaigns with privacy stats, loyalty expiry lots, WordPress import.
 * Every change is guarded so the migration is safe on partially migrated
 * installs and re-runnable after a failure halfway through.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->addColumns('orders', function (Blueprint $t): void {
            if (!Schema::hasColumn('orders', 'idempotency_key')) $t->string('idempotency_key', 120)->nullable()->unique();
            if (!Schema::hasColumn('orders', 'invoice_number')) $t->string('invoice_number', 40)->nullable()->unique();
            if (!Schema::hasColumn('orders', 'purpose')) $t->string('purpose', 30)->default('shop')->index();
            if (!Schema::hasColumn('orders', 'purpose_id')) $t->unsignedBigInteger('purpose_id')->nullable()->index();
            if (!Schema::hasColumn('orders', 'refund_amount')) $t->unsignedBigInteger('refund_amount')->default(0);
            if (!Schema::hasColumn('orders', 'refunded_at')) $t->timestamp('refunded_at')->nullable();
            if (!Schema::hasColumn('orders', 'cancelled_at')) $t->timestamp('cancelled_at')->nullable();
        });

        $this->addColumns('payments', function (Blueprint $t): void {
            if (!Schema::hasColumn('payments', 'idempotency_key')) $t->string('idempotency_key', 160)->nullable()->unique();
            if (!Schema::hasColumn('payments', 'verified_at')) $t->timestamp('verified_at')->nullable();
            if (!Schema::hasColumn('payments', 'refunded_at')) $t->timestamp('refunded_at')->nullable();
        });
        // One gateway authority = one payment row (duplicate callbacks and
        // double submits can never create a second charge record).
        try {
            Schema::table('payments', fn (Blueprint $t) => $t->unique(['gateway', 'authority'], 'payments_gateway_authority_unique'));
        } catch (Throwable) {
            // Pre-existing duplicates: reconciliation report surfaces them.
        }

        if (!Schema::hasTable('invoice_sequences')) {
            Schema::create('invoice_sequences', function (Blueprint $t): void {
                $t->id();
                $t->string('site_key', 40)->default('main');
                $t->string('prefix', 20)->default('INV');
                $t->string('period', 10); // e.g. 2026
                $t->unsignedBigInteger('last_number')->default(0);
                $t->timestamps();
                $t->unique(['site_key', 'prefix', 'period']);
            });
        }

        if (!Schema::hasTable('payment_reconciliation_issues')) {
            Schema::create('payment_reconciliation_issues', function (Blueprint $t): void {
                $t->id();
                $t->unsignedBigInteger('site_id')->nullable()->index();
                $t->unsignedBigInteger('order_id')->nullable()->index();
                $t->unsignedBigInteger('payment_id')->nullable()->index();
                $t->string('type', 60)->index();
                $t->string('severity', 20)->default('warning')->index();
                $t->string('fingerprint', 80)->unique();
                $t->text('message');
                $t->json('details')->nullable();
                $t->string('status', 20)->default('open')->index(); // open|resolved|ignored
                $t->timestamp('resolved_at')->nullable();
                $t->unsignedBigInteger('resolved_by')->nullable();
                $t->timestamps();
            });
        }

        $this->addColumns('course_enrollments', function (Blueprint $t): void {
            if (!Schema::hasColumn('course_enrollments', 'status')) $t->string('status', 30)->default('active')->index();
            if (!Schema::hasColumn('course_enrollments', 'source')) $t->string('source', 20)->default('free')->index();
            if (!Schema::hasColumn('course_enrollments', 'order_id')) $t->unsignedBigInteger('order_id')->nullable()->index();
            if (!Schema::hasColumn('course_enrollments', 'paid_at')) $t->timestamp('paid_at')->nullable();
            if (!Schema::hasColumn('course_enrollments', 'granted_by')) $t->unsignedBigInteger('granted_by')->nullable();
        });

        $this->addColumns('table_orders', function (Blueprint $t): void {
            if (!Schema::hasColumn('table_orders', 'access_token')) $t->string('access_token', 64)->nullable()->unique();
            if (!Schema::hasColumn('table_orders', 'payment_status')) $t->string('payment_status', 30)->default('unpaid')->index();
            if (!Schema::hasColumn('table_orders', 'payment_method')) $t->string('payment_method', 30)->nullable();
            if (!Schema::hasColumn('table_orders', 'paid_amount')) $t->unsignedBigInteger('paid_amount')->default(0);
            if (!Schema::hasColumn('table_orders', 'order_id')) $t->unsignedBigInteger('order_id')->nullable()->index();
            if (!Schema::hasColumn('table_orders', 'preparing_at')) $t->timestamp('preparing_at')->nullable();
            if (!Schema::hasColumn('table_orders', 'ready_at')) $t->timestamp('ready_at')->nullable();
            if (!Schema::hasColumn('table_orders', 'served_at')) $t->timestamp('served_at')->nullable();
        });

        $this->addColumns('email_campaigns', function (Blueprint $t): void {
            if (!Schema::hasColumn('email_campaigns', 'body_html')) $t->longText('body_html')->nullable();
            if (!Schema::hasColumn('email_campaigns', 'opens_count')) $t->unsignedInteger('opens_count')->default(0);
            if (!Schema::hasColumn('email_campaigns', 'clicks_count')) $t->unsignedInteger('clicks_count')->default(0);
        });

        $this->addColumns('email_campaign_recipients', function (Blueprint $t): void {
            // Anonymous tracking token: not the email, not the unsubscribe
            // token; no IP / user-agent is ever stored with open/click stats.
            if (!Schema::hasColumn('email_campaign_recipients', 'tracking_token')) $t->string('tracking_token', 64)->nullable()->unique();
            if (!Schema::hasColumn('email_campaign_recipients', 'opened_at')) $t->timestamp('opened_at')->nullable();
            if (!Schema::hasColumn('email_campaign_recipients', 'open_count')) $t->unsignedInteger('open_count')->default(0);
            if (!Schema::hasColumn('email_campaign_recipients', 'click_count')) $t->unsignedInteger('click_count')->default(0);
            if (!Schema::hasColumn('email_campaign_recipients', 'last_clicked_at')) $t->timestamp('last_clicked_at')->nullable();
        });

        $this->addColumns('loyalty_points', function (Blueprint $t): void {
            // Remaining unspent points of an earn lot (FIFO consumption), so
            // expiry only removes points that were never spent.
            if (!Schema::hasColumn('loyalty_points', 'remaining_points')) $t->integer('remaining_points')->nullable();
            if (!Schema::hasColumn('loyalty_points', 'expired_at')) $t->timestamp('expired_at')->nullable()->index();
        });
        if (Schema::hasTable('loyalty_points') && Schema::hasColumn('loyalty_points', 'remaining_points')) {
            DB::table('loyalty_points')->whereNull('remaining_points')->where('points', '>', 0)
                ->update(['remaining_points' => DB::raw('points')]);
        }

        $this->addColumns('gift_card_redemptions', function (Blueprint $t): void {
            if (!Schema::hasColumn('gift_card_redemptions', 'refunded_at')) $t->timestamp('refunded_at')->nullable();
        });

        if (!Schema::hasTable('wordpress_import_records')) {
            Schema::create('wordpress_import_records', function (Blueprint $t): void {
                $t->id();
                $t->string('site_key', 40)->default('main');
                $t->unsignedBigInteger('site_id')->nullable()->index();
                $t->string('source_type', 30)->index(); // post|page|category|attachment
                $t->string('source_wp_id', 40);
                $t->string('source_guid')->nullable();
                $t->string('local_type', 30)->nullable(); // article|page|category|media
                $t->unsignedBigInteger('local_id')->nullable()->index();
                $t->string('title')->nullable();
                $t->string('status', 20)->default('imported')->index();
                $t->json('report')->nullable();
                $t->timestamps();
                $t->unique(['site_key', 'source_type', 'source_wp_id'], 'wp_import_source_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('wordpress_import_records');
        Schema::dropIfExists('payment_reconciliation_issues');
        Schema::dropIfExists('invoice_sequences');
        $this->dropColumns('orders', ['idempotency_key', 'invoice_number', 'purpose', 'purpose_id', 'refund_amount', 'refunded_at', 'cancelled_at']);
        $this->dropColumns('payments', ['idempotency_key', 'verified_at', 'refunded_at']);
        $this->dropColumns('course_enrollments', ['status', 'source', 'order_id', 'paid_at', 'granted_by']);
        $this->dropColumns('table_orders', ['access_token', 'payment_status', 'payment_method', 'paid_amount', 'order_id', 'preparing_at', 'ready_at', 'served_at']);
        $this->dropColumns('email_campaigns', ['body_html', 'opens_count', 'clicks_count']);
        $this->dropColumns('email_campaign_recipients', ['tracking_token', 'opened_at', 'open_count', 'click_count', 'last_clicked_at']);
        $this->dropColumns('loyalty_points', ['remaining_points', 'expired_at']);
        $this->dropColumns('gift_card_redemptions', ['refunded_at']);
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
