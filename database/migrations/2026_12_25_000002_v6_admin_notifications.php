<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Arman v6 (section A) — Laravel database notifications for the admin
 * panel (new order / lead / booking). Standard notifications table;
 * App\Support\AdminNotifier writes rows, the AdminNotifications Filament
 * page reads them. Enabling Filament's own databaseNotifications() bell
 * is optional coordinator wiring (AdminPanelProvider).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $t) {
                $t->uuid('id')->primary();
                $t->string('type');
                $t->morphs('notifiable');
                $t->text('data');
                $t->timestamp('read_at')->nullable();
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
