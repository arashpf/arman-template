<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
/** v13: per-record custom HTML/CSS/JS (admin only, PHP never executed). Idempotent. */
return new class extends Migration {
    public function up(): void
    {
        foreach (['pages','products','articles'] as $table) {
            if (Schema::hasTable($table) && !Schema::hasColumn($table, 'custom_code')) {
                Schema::table($table, fn (Blueprint $t) => $t->longText('custom_code')->nullable());
            }
        }
        if (Schema::hasTable('pages') && !Schema::hasColumn('pages', 'custom_code_mode')) {
            Schema::table('pages', fn (Blueprint $t) => $t->string('custom_code_mode', 20)->default('inject'));
        }
    }
    public function down(): void
    {
        foreach (['pages','products','articles'] as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'custom_code')) {
                Schema::table($table, fn (Blueprint $t) => $t->dropColumn('custom_code'));
            }
        }
        if (Schema::hasTable('pages') && Schema::hasColumn('pages', 'custom_code_mode')) {
            Schema::table('pages', fn (Blueprint $t) => $t->dropColumn('custom_code_mode'));
        }
    }
};
