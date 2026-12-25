<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
/** fix79: per-product toggles + custom code for price note / RFQ / related sections. */
return new class extends Migration {
    private array $columns = [
        'price_note_enabled' => 'string',
        'rfq_enabled' => 'string',
        'rfq_custom_code' => 'text',
        'related_enabled' => 'string',
        'related_custom_code' => 'text',
    ];
    public function up(): void {
        if (!Schema::hasTable('products')) return;
        foreach ($this->columns as $column => $type) {
            if (Schema::hasColumn('products', $column)) continue;
            Schema::table('products', fn(Blueprint $t) => $t->{$type}($column)->nullable());
        }
    }
    public function down(): void {
        if (!Schema::hasTable('products')) return;
        foreach (array_keys($this->columns) as $column) {
            if (Schema::hasColumn('products', $column)) {
                Schema::table('products', fn(Blueprint $t) => $t->dropColumn($column));
            }
        }
    }
};
