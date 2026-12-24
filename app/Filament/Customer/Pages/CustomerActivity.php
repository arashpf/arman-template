<?php
namespace App\Filament\Customer\Pages;
use App\Support\ClientPermissions;
use Filament\Pages\Page;
use App\Models\ActivityLog;
use Illuminate\Support\Facades\Schema;
/** v19 PDF-model customer page: آخرین فعالیت‌ها. Real data, own site only. */
class CustomerActivity extends Page
{
    use ClientSite;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clock';
    protected static ?string $navigationLabel = 'آخرین فعالیت‌ها';
    protected static ?string $title = 'آخرین فعالیت‌ها';
    protected static string|\UnitEnum|null $navigationGroup = 'فعالیت‌ها';
    protected static ?int $navigationSort = 1;
    protected string $view = 'filament.customer.simple-list';
    public static function canAccess(): bool { return ClientPermissions::currentClientCan('activity', 'view'); }
    public static function shouldRegisterNavigation(): bool { return static::canAccess(); }
    public function mount(): void { abort_unless(static::canAccess(), 403); $this->clientSite(); }
    protected function scopeSite($q, string $table)
    {
        $site = $this->clientSite();
        if (!$site) return $q->whereRaw('1 = 0');
        return $site->is_primary
            ? $q->where(fn ($w) => $w->whereNull("{$table}.site_id")->orWhere("{$table}.site_id", $site->id))
            : $q->where("{$table}.site_id", $site->id);
    }
    public function getRows(): array
    {
        if (!Schema::hasTable('activity_logs')) return ['columns' => [], 'rows' => []];
        $rows = $this->scopeSite(ActivityLog::query()->with('user'), 'activity_logs')
            ->latest('id')->limit(100)->get()
            ->map(fn ($a) => [$a->user?->name ?? '—', $a->action, $a->description ?? '—',
                optional($a->created_at)->format('Y-m-d H:i')])->all();
        return ['columns' => ['کاربر', 'فعالیت', 'توضیح', 'تاریخ'], 'rows' => $rows];
    }
}
