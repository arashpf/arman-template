<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
/** v14: full-replace custom code for products/articles. Idempotent. */
return new class extends Migration {
    public function up(): void
    {
        foreach (['products','articles'] as $table) {
            if (Schema::hasTable($table) && !Schema::hasColumn($table, 'custom_code_mode')) {
                Schema::table($table, fn (Blueprint $t) => $t->string('custom_code_mode', 20)->default('inject'));
            }
        }
    }
    public function down(): void
    {
        foreach (['products','articles'] as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'custom_code_mode')) {
                Schema::table($table, fn (Blueprint $t) => $t->dropColumn('custom_code_mode'));
            }
        }
    }
};
