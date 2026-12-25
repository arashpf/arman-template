<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
/** fix72: per-page custom breadcrumb template code (HTML/CSS). */
return new class extends Migration {
    private array $tables = ['products','articles','pages'];
    public function up(): void {
        foreach ($this->tables as $table) {
            if (!Schema::hasTable($table) || Schema::hasColumn($table,'breadcrumb_custom_code')) continue;
            Schema::table($table, fn(Blueprint $t) => $t->text('breadcrumb_custom_code')->nullable());
        }
    }
    public function down(): void {
        foreach ($this->tables as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table,'breadcrumb_custom_code')) {
                Schema::table($table, fn(Blueprint $t) => $t->dropColumn('breadcrumb_custom_code'));
            }
        }
    }
};
