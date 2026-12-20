<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'is_admin')) {
            Schema::table('users', fn (Blueprint $t) => $t->boolean('is_admin')->default(false)->index());
        }
        Schema::create('categories', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->string('slug')->unique();
            $table->string('type')->default('both')->index(); $table->text('description')->nullable();
            $table->integer('sort_order')->default(0); $table->boolean('is_active')->default(true); $table->timestamps();
        });
        Schema::create('pages', function (Blueprint $table) {
            $table->id(); $table->string('title'); $table->string('slug')->unique();
            $table->text('excerpt')->nullable(); $table->longText('body')->nullable();
            $table->foreignId('cover_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('meta_title')->nullable(); $table->text('meta_description')->nullable();
            $table->string('template')->default('default'); $table->boolean('is_published')->default(false);
            $table->integer('sort_order')->default(0); $table->timestamps();
        });
        Schema::create('menus', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->string('location')->unique()->index();
            $table->boolean('is_active')->default(true); $table->timestamps();
        });
        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('menu_items')->cascadeOnDelete();
            $table->string('title'); $table->string('url')->nullable(); $table->string('target')->default('_self');
            $table->integer('sort_order')->default(0); $table->boolean('is_active')->default(true); $table->timestamps();
        });
        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->string('email')->nullable();
            $table->string('phone')->nullable(); $table->string('subject')->nullable();
            $table->text('message'); $table->string('ip_address', 45)->nullable();
            $table->boolean('is_read')->default(false)->index(); $table->timestamps();
        });
        foreach (['articles','products'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (!Schema::hasColumn($tableName, 'category_id')) {
                    // SQLite cannot add a foreign key to an existing table.
                    if (Schema::getConnection()->getDriverName() === 'sqlite') $table->unsignedBigInteger('category_id')->nullable()->index();
                    else $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
                }
                if (!Schema::hasColumn($tableName, 'meta_title')) $table->string('meta_title')->nullable();
                if (!Schema::hasColumn($tableName, 'meta_description')) $table->text('meta_description')->nullable();
            });
        }
    }
    public function down(): void
    {
        foreach (['articles','products'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (Schema::hasColumn($tableName, 'category_id')) {
                    if (Schema::getConnection()->getDriverName() === 'sqlite') $table->dropColumn('category_id');
                    else $table->dropConstrainedForeignId('category_id');
                }
                foreach (['meta_title','meta_description'] as $col) if (Schema::hasColumn($tableName, $col)) $table->dropColumn($col);
            });
        }
        Schema::dropIfExists('contact_messages'); Schema::dropIfExists('menu_items');
        Schema::dropIfExists('menus'); Schema::dropIfExists('pages'); Schema::dropIfExists('categories');
        if (Schema::hasColumn('users', 'is_admin')) Schema::table('users', fn (Blueprint $t) => $t->dropColumn('is_admin'));
    }
};
