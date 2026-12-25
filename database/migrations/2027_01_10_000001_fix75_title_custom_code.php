<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
/** fix75: per-page custom code for the title/excerpt/CTA section. */
return new class extends Migration {
    private array $tables = ['products','articles','pages'];
    public function up(): void {
        foreach ($this->tables as $table) {
            if (!Schema::hasTable($table) || Schema::hasColumn($table,'title_custom_code')) continue;
            Schema::table($table, fn(Blueprint $t) => $t->text('title_custom_code')->nullable());
        }
    }
    public function down(): void {
        foreach ($this->tables as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table,'title_custom_code')) {
                Schema::table($table, fn(Blueprint $t) => $t->dropColumn('title_custom_code'));
            }
        }
    }
};
