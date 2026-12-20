<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Arman v8 (front/search): per-user saved search filters.
 * Guarded + re-runnable like the v7 migrations; no FK constraints,
 * matching the existing schema style (unsignedBigInteger + index).
 * Additive only — nothing existing is altered, so rollback is a drop.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('saved_searches')) {
            Schema::create('saved_searches', function (Blueprint $t): void {
                $t->id();
                $t->unsignedBigInteger('site_id')->nullable()->index();
                $t->unsignedBigInteger('user_id')->index();
                $t->string('name', 190);
                $t->string('query', 500)->default('');
                // Whitelisted filter set (category, price range, type, ...)
                // validated in SavedSearchService before it is stored.
                $t->json('filters')->nullable();
                $t->string('locale', 10)->default('fa');
                $t->timestamps();
                $t->index(['user_id', 'site_id', 'created_at'], 'saved_searches_owner_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_searches');
    }
};
