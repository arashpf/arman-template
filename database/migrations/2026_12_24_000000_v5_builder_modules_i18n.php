<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Arman v5 (builder / module packages / i18n prefix / multisite / security):
 * - installed_modules: ZIP module packages kept in quarantine until a super
 *   admin activates them (code is never auto-included by the installer).
 * - site_user: per-site membership + role (owner/admin/editor/shop_manager/
 *   author), deeper than the single users.site_id column from earlier versions.
 * Sessions reuse Laravel's existing `sessions` table (no new table here).
 * Idempotent guards, like the v3/v4 migrations.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('installed_modules')) {
            Schema::create('installed_modules', function (Blueprint $t) {
                $t->id();
                $t->string('name');
                $t->string('slug')->unique();
                $t->string('version', 32);
                $t->string('core_version', 64)->nullable();
                // quarantined|active|disabled
                $t->string('status', 20)->default('quarantined')->index();
                // Path relative to storage/app (modules-quarantine/{slug} or modules/{slug}).
                $t->string('path', 500);
                $t->json('manifest')->nullable();
                $t->json('scan_report')->nullable();
                $t->foreignId('installed_by')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamp('activated_at')->nullable();
                $t->timestamps();
            });
        }

        if (!Schema::hasTable('site_user')) {
            Schema::create('site_user', function (Blueprint $t) {
                $t->id();
                $t->foreignId('site_id')->constrained('sites')->cascadeOnDelete();
                $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                // owner|admin|editor|shop_manager|author
                $t->string('role', 20)->default('editor')->index();
                $t->timestamps();
                $t->unique(['site_id', 'user_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('site_user');
        Schema::dropIfExists('installed_modules');
    }
};
