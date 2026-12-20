<?php
namespace App\Filament\Pages;
use App\Services\SiteHealth;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
class SiteSetup extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-rocket-launch';
    protected static ?string $navigationLabel = 'شروع سریع و سلامت سایت';
    protected static ?string $title = 'چک‌لیست راه‌اندازی و سلامت سایت';
    protected static string|\UnitEnum|null $navigationGroup = 'راه‌اندازی سایت';
    protected static ?int $navigationSort = 0;
    protected string $view = 'filament.pages.site-setup';
    public static function canAccess(): bool { return Auth::user()?->isAdmin() === true; }
    public function mount(): void { abort_unless(static::canAccess(), 403); }
    protected function getHeaderActions(): array
    {
        return [Action::make('clearCache')->label('پاک‌سازی کش')->icon('heroicon-o-arrow-path')
            ->action(function (): void {
                Artisan::call('cache:clear');
                Artisan::call('view:clear');
                Notification::make()->title('کش پاک شد')->success()->send();
            })];
    }
    public function getViewData(): array
    {
        $checklist = SiteHealth::checklist();
        return [
            'checklist'=>$checklist,
            'done'=>collect($checklist)->where('done', true)->count(),
            'total'=>count($checklist),
            'version'=>config('arman.version'),
            'profile'=>\App\Models\Setting::get('site_profile'),
            'commerceMode'=>\App\Support\Commerce::mode(),
            'activeModules'=>collect(\App\Support\Modules::all())
                ->filter(fn ($meta, $key) => \App\Support\Modules::enabled($key))
                ->map(fn ($meta) => $meta['name'])->values()->all(),
            'uploadSize'=>SiteHealth::uploadSize(),
            'lastBackup'=>SiteHealth::lastBackup(),
            'errors'=>collect(\App\Support\Operations\SafeLogReader::recentErrors(5))->map(fn ($e) => '['.$e['time'].'] '.$e['level'].': '.$e['message'])->all(),
        ];
    }
}
