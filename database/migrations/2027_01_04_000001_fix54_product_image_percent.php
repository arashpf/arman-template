<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** fix54: per-product image size as percent of its column (30-100). */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('products', 'image_size_percent')) {
            Schema::table('products', function (Blueprint $table) {
                $table->unsignedTinyInteger('image_size_percent')->nullable();
            });
        }
        // Map legacy fix53 values: small=60, medium=80, large=100.
        if (Schema::hasColumn('products', 'image_size')) {
            foreach (['small' => 60, 'medium' => 80, 'large' => 100] as $name => $percent) {
                DB::table('products')
                    ->where('image_size', $name)
                    ->whereNull('image_size_percent')
                    ->update(['image_size_percent' => $percent]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('products', 'image_size_percent')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('image_size_percent');
            });
        }
    }
};
