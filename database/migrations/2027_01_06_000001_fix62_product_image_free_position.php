<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** fix62: free-placement product image coordinates (percent, nullable). */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['image_x_percent', 'image_y_percent'] as $column) {
            if (!Schema::hasColumn('products', $column)) {
                Schema::table('products', function (Blueprint $table) use ($column) {
                    $table->unsignedTinyInteger($column)->nullable();
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['image_x_percent', 'image_y_percent'] as $column) {
            if (Schema::hasColumn('products', $column)) {
                Schema::table('products', function (Blueprint $table) use ($column) {
                    $table->dropColumn($column);
                });
            }
        }
    }
};
