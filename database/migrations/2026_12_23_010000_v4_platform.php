<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Arman v4 platform layer: unified leads (CRM), outbound webhooks,
 * editable email templates, login-attempt lockout, TOTP two-factor,
 * fa/en translations, media image variants.
 *
 * Idempotent (hasTable/hasColumn guards) like the v3 migration, so it can
 * run on installs that partially applied it.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ---- Unified leads / CRM ----
        if (!Schema::hasTable('leads')) {
            Schema::create('leads', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('site_id')->nullable()->index();
                // contact|quote|booking|newsletter|order|form|manual|api
                $t->string('source')->default('manual')->index();
                // contact|quote|booking|subscriber|customer|other
                $t->string('type')->default('contact')->index();
                // new|contacted|qualified|won|lost|spam
                $t->string('status')->default('new')->index();
                $t->string('name')->nullable();
                $t->string('email')->nullable()->index();
                $t->string('phone', 40)->nullable()->index();
                $t->string('company')->nullable();
                $t->string('subject')->nullable();
                $t->text('message')->nullable();
                $t->json('tags')->nullable();
                $t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
                $t->text('notes')->nullable();
                $t->json('payload')->nullable();
                // Idempotency for backfill / capture from other tables.
                $t->string('source_type')->nullable();
                $t->unsignedBigInteger('source_id')->nullable();
                $t->unique(['source_type', 'source_id']);
                $t->string('ip_address', 45)->nullable();
                $t->timestamp('last_contacted_at')->nullable();
                $t->timestamps();
            });
        }

        // ---- Outbound webhooks ----
        if (!Schema::hasTable('webhooks')) {
            Schema::create('webhooks', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('site_id')->nullable()->index();
                $t->string('name');
                $t->string('url', 500);
                // Stored encrypted (model cast); never shown in the panel.
                $t->text('secret');
                $t->json('events')->nullable();
                $t->boolean('is_active')->default(true)->index();
                $t->timestamp('last_triggered_at')->nullable();
                $t->unsignedInteger('failure_count')->default(0);
                $t->timestamps();
            });
        }
        if (!Schema::hasTable('webhook_deliveries')) {
            Schema::create('webhook_deliveries', function (Blueprint $t) {
                $t->id();
                $t->foreignId('webhook_id')->constrained()->cascadeOnDelete();
                $t->string('event')->index();
                $t->json('payload')->nullable();
                // pending|delivered|failed
                $t->string('status')->default('pending')->index();
                $t->unsignedInteger('attempts')->default(0);
                $t->unsignedSmallInteger('response_code')->nullable();
                $t->text('response_body')->nullable();
                $t->text('error')->nullable();
                $t->timestamp('delivered_at')->nullable();
                $t->timestamp('next_retry_at')->nullable();
                $t->timestamps();
            });
        }

        // ---- Editable email templates ----
        if (!Schema::hasTable('email_templates')) {
            Schema::create('email_templates', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('site_id')->nullable()->index();
                $t->string('key')->index();
                $t->string('locale', 10)->default('fa');
                $t->string('subject');
                $t->longText('body');
                $t->json('variables')->nullable();
                $t->boolean('is_active')->default(true)->index();
                $t->unique(['site_id', 'key', 'locale']);
                $t->timestamps();
            });
        }

        // ---- Login attempts / temporary lockout ----
        if (!Schema::hasTable('login_attempts')) {
            Schema::create('login_attempts', function (Blueprint $t) {
                $t->id();
                $t->string('email')->index();
                $t->string('ip_address', 45)->nullable()->index();
                $t->unsignedBigInteger('user_id')->nullable()->index();
                $t->boolean('successful')->default(false)->index();
                $t->string('user_agent', 500)->nullable();
                $t->timestamp('locked_until')->nullable();
                $t->timestamps();
                $t->index(['email', 'ip_address', 'created_at']);
            });
        }

        // ---- TOTP two-factor on users (secret + recovery codes encrypted) ----
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $t) {
                if (!Schema::hasColumn('users', 'two_factor_secret')) $t->text('two_factor_secret')->nullable();
                if (!Schema::hasColumn('users', 'two_factor_recovery_codes')) $t->text('two_factor_recovery_codes')->nullable();
                if (!Schema::hasColumn('users', 'two_factor_confirmed_at')) $t->timestamp('two_factor_confirmed_at')->nullable();
            });
        }

        // ---- fa/en translations: {"en":{"title":"...","body":"..."}} ----
        foreach (['pages', 'articles', 'products', 'content_entries'] as $table) {
            if (Schema::hasTable($table) && !Schema::hasColumn($table, 'translations')) {
                Schema::table($table, fn (Blueprint $t) => $t->json('translations')->nullable());
            }
        }

        // ---- Media image variants (thumb/medium/large + WebP) ----
        if (Schema::hasTable('media')) {
            Schema::table('media', function (Blueprint $t) {
                if (!Schema::hasColumn('media', 'variants')) $t->json('variants')->nullable();
                if (!Schema::hasColumn('media', 'width')) $t->unsignedInteger('width')->nullable();
                if (!Schema::hasColumn('media', 'height')) $t->unsignedInteger('height')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['webhook_deliveries', 'webhooks', 'email_templates', 'login_attempts', 'leads'] as $table) {
            Schema::dropIfExists($table);
        }
        if (Schema::hasTable('users')) {
            foreach (['two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at'] as $col) {
                if (Schema::hasColumn('users', $col)) Schema::table('users', fn (Blueprint $t) => $t->dropColumn($col));
            }
        }
        foreach (['pages', 'articles', 'products', 'content_entries'] as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'translations')) {
                Schema::table($table, fn (Blueprint $t) => $t->dropColumn('translations'));
            }
        }
        if (Schema::hasTable('media')) {
            foreach (['variants', 'width', 'height'] as $col) {
                if (Schema::hasColumn('media', $col)) Schema::table('media', fn (Blueprint $t) => $t->dropColumn($col));
            }
        }
    }
};
