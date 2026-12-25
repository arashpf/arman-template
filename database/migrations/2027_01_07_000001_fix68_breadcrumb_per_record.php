<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * fix68: per-page breadcrumb overrides on products/articles/pages.
 * Nullable: null = «پیش‌فرض سایت» (per-site customizer, fix66/67).
 */
return new class extends Migration
{
    private array $tables = ['products', 'articles', 'pages'];
    private array $columns = ['breadcrumb_enabled', 'breadcrumb_position', 'breadcrumb_font_size'];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            foreach ($this->columns as $column) {
                if (Schema::hasTable($table) && !Schema::hasColumn($table, $column)) {
                    Schema::table($table, function (Blueprint $t) use ($column) {
                        $t->string($column, 32)->nullable();
                    });
                }
            }
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $table) {
            foreach ($this->columns as $column) {
                if (Schema::hasTable($table) && Schema::hasColumn($table, $column)) {
                    Schema::table($table, function (Blueprint $t) use ($column) {
                        $t->dropColumn($column);
                    });
                }
            }
        }
    }
};
