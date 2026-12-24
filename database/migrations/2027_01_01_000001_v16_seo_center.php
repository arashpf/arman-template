<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        if (!Schema::hasTable('seo_keywords')) Schema::create('seo_keywords', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('site_id')->nullable()->index();
            $t->string('keyword'); $t->string('target_url')->nullable();
            $t->unsignedInteger('search_volume')->nullable(); $t->unsignedTinyInteger('difficulty')->nullable();
            $t->unsignedInteger('current_position')->nullable(); $t->unsignedInteger('previous_position')->nullable();
            $t->string('status')->default('tracking'); $t->text('notes')->nullable(); $t->timestamps();
        });
        if (!Schema::hasTable('seo_backlinks')) Schema::create('seo_backlinks', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('site_id')->nullable()->index();
            $t->string('source_url'); $t->string('target_url'); $t->string('anchor_text')->nullable();
            $t->string('rel')->default('dofollow'); $t->string('status')->default('active');
            $t->date('acquired_at')->nullable(); $t->date('checked_at')->nullable();
            $t->unsignedTinyInteger('authority')->nullable(); $t->text('notes')->nullable(); $t->timestamps();
        });
        if (!Schema::hasTable('seo_checklist_items')) Schema::create('seo_checklist_items', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('site_id')->nullable()->index();
            $t->string('item_key'); $t->boolean('is_done')->default(false); $t->timestamps();
            $t->unique(['site_id','item_key'],'seo_checklist_site_key_unique');
        });
    }
    public function down(): void {
        Schema::dropIfExists('seo_checklist_items');
        Schema::dropIfExists('seo_backlinks');
        Schema::dropIfExists('seo_keywords');
    }
};
