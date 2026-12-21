<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Arman v9 (client-site production): custom themes built in the Theme
 * Studio. Additive and guarded like the v7/v8 migrations — re-running
 * is safe, rollback is a drop, and no existing table is altered.
 * Slug is globally unique (short index name for MySQL) because the
 * active_theme setting references themes by slug across sites.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('custom_themes')) {
            Schema::create('custom_themes', function (Blueprint $t): void {
                $t->id();
                $t->unsignedBigInteger('site_id')->nullable()->index();
                $t->string('name', 120);
                $t->string('slug', 60)->unique('custom_themes_slug_uq');
                $t->string('base_theme', 60)->default('corporate');
                $t->string('industry', 60)->nullable();
                $t->string('notes', 500)->nullable();
                $t->string('primary_color', 7)->nullable();
                $t->string('secondary_color', 7)->nullable();
                $t->string('accent_color', 7)->nullable();
                $t->string('surface_color', 7)->nullable();
                $t->string('background_color', 7)->nullable();
                $t->string('text_color', 7)->nullable();
                $t->string('header_layout', 30)->nullable();
                $t->string('footer_layout', 30)->nullable();
                $t->string('hero_layout', 30)->nullable();
                $t->string('radius_scale', 30)->nullable();
                $t->string('spacing_scale', 30)->nullable();
                $t->string('font_scale', 30)->nullable();
                $t->string('card_style', 30)->nullable();
                $t->string('button_style', 30)->nullable();
                $t->string('color_mode', 30)->nullable();
                $t->text('custom_css')->nullable();
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('custom_themes');
    }
};
