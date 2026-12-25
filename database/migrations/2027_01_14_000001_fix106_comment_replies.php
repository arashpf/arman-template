<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
 public function up(): void { if (Schema::hasTable('settings')) DB::table('settings')->where('key','comments_require_approval')->update(['value'=>'0']); if (!Schema::hasColumn('comments','parent_id')) Schema::table('comments', fn (Blueprint $t) => $t->foreignId('parent_id')->nullable()->constrained('comments')->nullOnDelete()); }
 public function down(): void { if (Schema::hasColumn('comments','parent_id')) Schema::table('comments', function (Blueprint $t) { $t->dropForeign(['parent_id']); $t->dropColumn('parent_id'); }); }
};
