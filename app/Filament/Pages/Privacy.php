<?php
namespace App\Filament\Pages;

use App\Models\PrivacyRequest;
use App\Services\Privacy\CustomerDataService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Throwable;

/** Privacy page (v8): export/delete requests + retention cleanup. */
class Privacy extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shield-check';
    protected static ?string $navigationLabel = 'حریم خصوصی';
    protected static ?string $title = 'حریم خصوصی و نگهداری داده';
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    /** v17: hidden from the builder menu to keep it clean; route still works. */
    public static function shouldRegisterNavigation(): bool { return false; }
    protected static ?int $navigationSort = 55;
    protected string $view = 'filament.pages.v8-privacy';

    /** @var array<string,int>|null */
    public ?array $retentionPreview = null;

    public static function canAccess(): bool
    {
        // Privacy requests are personal data: super admin only.
        return Auth::user()?->isSuperAdmin() === true;
    }

    public function mount(): void { abort_unless(static::canAccess(), 403); }

    public function getViewData(): array
    {
        return [
            'migrated' => Schema::hasTable('privacy_requests'),
            'policy' => CustomerDataService::retentionPolicy(),
            'requests' => Schema::hasTable('privacy_requests')
                ? PrivacyRequest::withoutGlobalScopes()->with('user')->latest('id')->limit(50)->get()
                : collect(),
            'retentionPreview' => $this->retentionPreview,
        ];
    }

    public function previewRetention(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->retentionPreview = CustomerDataService::runRetention(dryRun: true);
        Notification::make()->title('پیش‌نمایش پاک‌سازی آماده شد (چیزی حذف نشد)')->info()->send();
    }

    public function runRetention(): void
    {
        abort_unless(static::canAccess(), 403);
        try {
            $report = CustomerDataService::runRetention();
            $this->retentionPreview = $report;
            Notification::make()->title('پاک‌سازی نگهداری انجام شد')
                ->body(collect($report)->map(fn ($count, $table) => "{$table}: {$count}")->implode('، '))
                ->success()->send();
        } catch (Throwable $e) {
            Notification::make()->title('پاک‌سازی انجام نشد')->body($e->getMessage())->danger()->send();
        }
    }
}
