<?php
namespace App\Filament\Pages;

use App\Models\NotificationLog;
use App\Models\NotificationTemplate;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Throwable;

/** Unified notifications page (v8): templates, delivery log, channel state. */
class NotificationsHub extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-bell-alert';
    protected static ?string $navigationLabel = 'اعلان یکپارچه';
    protected static ?string $title = 'اعلان یکپارچه (پیامک/ایمیل/پنل/Push)';
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    /** v17: hidden from the builder menu to keep it clean; route still works. */
    public static function shouldRegisterNavigation(): bool { return false; }
    protected static ?int $navigationSort = 53;
    protected string $view = 'filament.pages.v8-notifications';

    public string $templateKey = '';
    public string $templateChannel = 'sms';
    public string $templateSubject = '';
    public string $templateBody = '';

    public static function canAccess(): bool
    {
        return Auth::user()?->can('viewAny', NotificationTemplate::class) === true;
    }

    public function mount(): void { abort_unless(static::canAccess(), 403); }

    public function getViewData(): array
    {
        return [
            'migrated' => Schema::hasTable('notification_logs'),
            'config' => (array) config('arman.v8.notifications', []),
            'templates' => Schema::hasTable('notification_templates')
                ? NotificationTemplate::withoutGlobalScopes()->latest('id')->limit(50)->get()
                : collect(),
            'logs' => Schema::hasTable('notification_logs')
                ? NotificationLog::withoutGlobalScopes()->latest('id')->limit(50)->get()
                : collect(),
            'defaults' => \App\Services\Notifications\NotificationHub::defaults(),
        ];
    }

    public function saveTemplate(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->validate([
            'templateKey' => ['required', 'string', 'max:80'],
            'templateChannel' => ['required', 'in:sms,email,panel,push'],
            'templateSubject' => ['nullable', 'string', 'max:190'],
            'templateBody' => ['required', 'string', 'max:2000'],
        ]);
        try {
            NotificationTemplate::withoutGlobalScopes()->updateOrCreate(
                ['site_id' => \App\Support\CurrentSite::id(),
                    'key' => $this->templateKey, 'channel' => $this->templateChannel],
                ['subject' => $this->templateSubject ?: null,
                    'body' => $this->templateBody, 'is_active' => true]);
            Notification::make()->title('قالب اعلان ذخیره شد')->success()->send();
            $this->templateBody = '';
        } catch (Throwable $e) {
            Notification::make()->title('ذخیره قالب انجام نشد')->body($e->getMessage())->danger()->send();
        }
    }
}
