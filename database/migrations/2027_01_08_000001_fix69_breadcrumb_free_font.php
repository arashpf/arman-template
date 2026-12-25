<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
/** fix69: free breadcrumb place (X/Y %), font percent, font family per page. */
return new class extends Migration {
    private array $tables = ['products','articles','pages'];
    public function up(): void {
        foreach ($this->tables as $table) {
            if (!Schema::hasTable($table)) continue;
            Schema::table($table, function (Blueprint $t) use ($table) {
                if (!Schema::hasColumn($table,'breadcrumb_x_percent')) $t->unsignedTinyInteger('breadcrumb_x_percent')->nullable();
                if (!Schema::hasColumn($table,'breadcrumb_y_percent')) $t->unsignedTinyInteger('breadcrumb_y_percent')->nullable();
                if (!Schema::hasColumn($table,'breadcrumb_font_percent')) $t->unsignedSmallInteger('breadcrumb_font_percent')->nullable();
                if (!Schema::hasColumn($table,'breadcrumb_font_family')) $t->string('breadcrumb_font_family',32)->nullable();
            });
        }
    }
    public function down(): void {
        foreach ($this->tables as $table) {
            foreach (['breadcrumb_x_percent','breadcrumb_y_percent','breadcrumb_font_percent','breadcrumb_font_family'] as $c) {
                if (Schema::hasTable($table) && Schema::hasColumn($table,$c)) Schema::table($table, fn(Blueprint $t)=>$t->dropColumn($c));
            }
        }
    }
};
