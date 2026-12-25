<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * fix53: per-product image size/fit override.
 * Null means "use the site customizer setting" (fix52), so existing
 * products keep their current look without any data change.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('products')) return;
        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'image_size')) {
                $table->string('image_size', 20)->nullable();
            }
            if (!Schema::hasColumn('products', 'image_fit')) {
                $table->string('image_fit', 20)->nullable();
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('products')) return;
        Schema::table('products', function (Blueprint $table) {
            foreach (['image_size', 'image_fit'] as $column) {
                if (Schema::hasColumn('products', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
