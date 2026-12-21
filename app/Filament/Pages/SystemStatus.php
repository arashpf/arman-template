<?php
namespace App\Filament\Pages;
use App\Services\BackupService;
use App\Services\UpdateChecker;
use App\Support\Operations\BackupManager;
use App\Support\Operations\HealthChecker;
use App\Support\Operations\SafeLogReader;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * System status, deep health, safe error log and backups (v6).
 * Super admin only (is_admin): backup download and error logs are too
 * sensitive for a plain "admin" role. Restore stays CLI-only.
 */
class SystemStatus extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-server-stack';
    protected static ?string $navigationLabel = 'وضعیت سیستم و بکاپ';
    protected static ?string $title = 'وضعیت سیستم، سلامت، به‌روزرسانی و بکاپ';
    protected static string|\UnitEnum|null $navigationGroup = 'تنظیمات';
    protected static ?int $navigationSort = 51;
    protected string $view = 'filament.pages.system-status';

    public static function canAccess(): bool { return Auth::user()?->is_admin === true; }
    public function mount(): void { abort_unless(static::canAccess(), 403); }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('backup')->label('ساخت بکاپ')->icon('heroicon-o-archive-box')
                ->action(function (): void {
                    abort_unless(static::canAccess(), 403);
                    $path = BackupManager::create();
                    \App\Support\ActivityLogger::log('backup.created', null, basename($path));
                    Notification::make()->title('بکاپ با checksum ساخته شد: '.basename($path))->success()->send();
                }),
            Action::make('checkUpdate')->label('بررسی به‌روزرسانی')->icon('heroicon-o-arrow-path')
                ->action(function (): void {
                    abort_unless(static::canAccess(), 403);
                    $latest = UpdateChecker::latestVersion(fresh: true);
                    Notification::make()
                        ->title($latest ? 'آخرین نسخه: '.$latest : 'دسترسی به GitHub ممکن نشد')
                        ->info()->send();
                }),
        ];
    }

    public function getViewData(): array
    {
        return [
            'currentVersion' => UpdateChecker::currentVersion(),
            'latestVersion' => UpdateChecker::latestVersion(),
            'updateAvailable' => UpdateChecker::updateAvailable(),
            'backups' => BackupManager::list(),
            'phpVersion' => PHP_VERSION,
            'laravelVersion' => app()->version(),
            'health' => HealthChecker::run(),
            'errors' => SafeLogReader::recentErrors(15),
        ];
    }

    public function downloadBackup(string $name): BinaryFileResponse
    {
        abort_unless(static::canAccess(), 403);
        $path = BackupService::pathFor($name);
        abort_if($path === null, 404);
        \App\Support\ActivityLogger::log('backup.downloaded', null, $name);
        return response()->download($path);
    }

    public function verifyBackup(string $name): void
    {
        abort_unless(static::canAccess(), 403);
        $result = BackupManager::verify($name);
        \App\Support\ActivityLogger::log('backup.verified', null, $name);
        Notification::make()
            ->title($result['ok'] ? 'بکاپ سالم است' : 'بکاپ مشکل دارد')
            ->body(implode(' ', $result['problems']) ?: 'checksum، مانیفست و دیتابیس سالم‌اند.')
            ->{$result['ok'] ? 'success' : 'danger'}()->send();
    }

    public function testRestoreBackup(string $name): void
    {
        abort_unless(static::canAccess(), 403);
        $result = BackupManager::testRestore($name);
        \App\Support\ActivityLogger::log('backup.test_restored', null, $name);
        Notification::make()
            ->title($result['ok'] ? 'بازگردانی آزمایشی موفق بود' : 'بازگردانی آزمایشی ناموفق بود')
            ->body("{$result['files']} فایل، ".($result['tables'] ?? '—').' جدول. '
                .implode(' ', $result['problems']))
            ->{$result['ok'] ? 'success' : 'danger'}()->send();
    }
}
