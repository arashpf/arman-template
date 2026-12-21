<?php
namespace App\Filament\Pages;

use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

/**
 * Panel inbox for new order/lead/booking notifications (v6).
 * Works without Filament's databaseNotifications() bell; enabling the
 * bell in AdminPanelProvider is optional coordinator wiring.
 * A user only ever sees and marks their own notifications.
 */
class AdminNotifications extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-bell';
    protected static ?string $navigationLabel = 'اعلان‌ها';
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    protected static ?string $title = 'اعلان‌های پنل';
    protected static ?int $navigationSort = 2;
    protected string $view = 'filament.pages.admin-notifications';

    public static function canAccess(): bool
    {
        $user = Auth::user();
        return $user !== null && $user->canAccessPanel(\Filament\Facades\Filament::getPanel('admin'));
    }

    public static function getNavigationBadge(): ?string
    {
        try {
            $user = Auth::user();
            if (!$user || !Schema::hasTable('notifications')) return null;
            $count = $user->unreadNotifications()->count();
            return $count > 0 ? (string) $count : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public function mount(): void { abort_unless(static::canAccess(), 403); }

    public function getViewData(): array
    {
        $user = Auth::user();
        return [
            'migrated' => Schema::hasTable('notifications'),
            'notifications' => Schema::hasTable('notifications')
                ? $user->notifications()->latest()->limit(50)->get()
                : collect(),
            'unread' => Schema::hasTable('notifications')
                ? $user->unreadNotifications()->count() : 0,
        ];
    }

    public function markRead(string $id): void
    {
        abort_unless(static::canAccess(), 403);
        Auth::user()->notifications()->where('id', $id)->first()?->markAsRead();
    }

    public function markAllRead(): void
    {
        abort_unless(static::canAccess(), 403);
        Auth::user()->unreadNotifications->markAsRead();
        Notification::make()->success()->title('همه اعلان‌ها خوانده شدند')->send();
    }

    /** Scan now instead of waiting for the scheduler (super admin). */
    public function scanNow(): void
    {
        abort_unless(Auth::user()?->is_admin === true, 403);
        $created = \App\Support\AdminNotifier::scanRecent();
        Notification::make()->success()
            ->title("{$created} اعلان جدید ساخته شد")->send();
    }
}
