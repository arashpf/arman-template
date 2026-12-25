<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
/** fix76: per-product/article custom code for the comments section. */
return new class extends Migration {
    private array $tables = ['products','articles'];
    public function up(): void {
        foreach ($this->tables as $table) {
            if (!Schema::hasTable($table) || Schema::hasColumn($table,'comments_custom_code')) continue;
            Schema::table($table, fn(Blueprint $t) => $t->text('comments_custom_code')->nullable());
        }
    }
    public function down(): void {
        foreach ($this->tables as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table,'comments_custom_code')) {
                Schema::table($table, fn(Blueprint $t) => $t->dropColumn('comments_custom_code'));
            }
        }
    }
};
