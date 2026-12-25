<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
// fix108: comments need customer/builder approval before showing (supersedes fix107 auto-approve).
return new class extends Migration {
 public function up(): void { if (Schema::hasTable('settings')) DB::table('settings')->where('key','like','%comments_require_approval')->update(['value'=>'1']); }
 public function down(): void {}
};
