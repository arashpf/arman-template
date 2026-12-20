<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Arman v6 (section A) — controlled ZIP module loader bookkeeping:
 * tree checksum recorded at quarantine/activation (tamper detection),
 * who confirmed trust, and the last loader/activation error so a broken
 * module is visible in the panel instead of failing silently.
 * Idempotent guards, like the v3-v5 migrations.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('installed_modules')) {
            Schema::table('installed_modules', function (Blueprint $t) {
                if (!Schema::hasColumn('installed_modules', 'checksum')) {
                    $t->string('checksum', 64)->nullable();
                }
                if (!Schema::hasColumn('installed_modules', 'activated_by')) {
                    $t->foreignId('activated_by')->nullable()->constrained('users')->nullOnDelete();
                }
                if (!Schema::hasColumn('installed_modules', 'trust_confirmed_at')) {
                    $t->timestamp('trust_confirmed_at')->nullable();
                }
                if (!Schema::hasColumn('installed_modules', 'last_error')) {
                    $t->text('last_error')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('installed_modules')) {
            Schema::table('installed_modules', function (Blueprint $t) {
                foreach (['checksum', 'trust_confirmed_at', 'last_error'] as $column) {
                    if (Schema::hasColumn('installed_modules', $column)) $t->dropColumn($column);
                }
                if (Schema::hasColumn('installed_modules', 'activated_by')) {
                    $t->dropConstrainedForeignId('activated_by');
                }
            });
        }
    }
};
