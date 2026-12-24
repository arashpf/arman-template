<?php
namespace App\Filament\Pages;
use App\Services\Performance\PerformanceHealth as Health;
use App\Services\Performance\PublicPageCache;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

/**
 * Performance-health page (v5): record counts, cache/queue/upload status
 * and one-click public-page cache invalidation. Admin-only; all probes
 * are cheap indexed counts (see App\Services\Performance\PerformanceHealth).
 */
class PerformanceHealth extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-bolt';
    protected static ?string $navigationLabel = 'سلامت عملکرد';
    protected static ?string $title = 'سلامت عملکرد و کش';
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    /** v17: hidden from the builder menu to keep it clean; route still works. */
    public static function shouldRegisterNavigation(): bool { return false; }
    protected static ?int $navigationSort = 52;
    protected string $view = 'filament.pages.performance-health';

    public static function canAccess(): bool { return Auth::user()?->isAdmin() === true; }
    public function mount(): void { abort_unless(static::canAccess(), 403); }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('invalidateCache')->label('پاک‌کردن کش صفحات عمومی')
                ->icon('heroicon-o-trash')->color('warning')
                ->requiresConfirmation()
                ->modalHeading('کش صفحات عمومی پاک شود؟')
                ->modalDescription('نسخه کش عوض می‌شود و صفحات عمومی در بازدید بعدی دوباره ساخته می‌شوند.')
                ->action(function (): void {
                    PublicPageCache::invalidateAll();
                    if (class_exists(\App\Http\Middleware\GuestPageCache::class)) {
                        \App\Http\Middleware\GuestPageCache::invalidate();
                    }
                    \App\Support\ActivityLogger::log('cache.invalidated', null, 'public page cache');
                    Notification::make()->title('کش صفحات عمومی پاک شد.')->success()->send();
                }),
        ];
    }

    public function getViewData(): array
    {
        return ['snapshot' => Health::snapshot()];
    }
}
