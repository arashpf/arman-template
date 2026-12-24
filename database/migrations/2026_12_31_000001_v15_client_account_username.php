<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** v15: per-site client panel username (unique login, hashed password). Idempotent. */
return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'username')) {
            Schema::table('users', function (Blueprint $t) {
                $t->string('username', 60)->nullable()->unique()->after('name');
            });
        }
    }
    public function down(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'username')) {
            Schema::table('users', fn (Blueprint $t) => $t->dropColumn('username'));
        }
    }
};
