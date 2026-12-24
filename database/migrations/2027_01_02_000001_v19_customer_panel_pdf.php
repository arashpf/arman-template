<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * v19: site-scope comments, contact/support messages and activity logs so
 * the PDF-model customer panel can show each customer only their own
 * site's records. Existing rows keep site_id = null (primary site).
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['comments', 'contact_messages', 'activity_logs'] as $table) {
            if (Schema::hasTable($table) && !Schema::hasColumn($table, 'site_id')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->unsignedBigInteger('site_id')->nullable()->index();
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['comments', 'contact_messages', 'activity_logs'] as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'site_id')) {
                Schema::table($table, fn (Blueprint $t) => $t->dropColumn('site_id'));
            }
        }
    }
};
