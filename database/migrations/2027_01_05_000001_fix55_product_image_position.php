<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** fix55: per-product image placement (right/left/center, null = right). */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('products', 'image_position')) {
            Schema::table('products', function (Blueprint $table) {
                $table->string('image_position', 20)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('products', 'image_position')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('image_position');
            });
        }
    }
};
