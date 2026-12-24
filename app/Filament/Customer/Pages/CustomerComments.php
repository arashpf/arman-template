<?php
namespace App\Filament\Customer\Pages;
use App\Support\ClientPermissions;
use Filament\Pages\Page;
use App\Models\Article;
use App\Models\Comment;
use Illuminate\Support\Facades\Schema;
/** v19 PDF-model customer page: نظرات. Real data, own site only. */
class CustomerComments extends Page
{
    use ClientSite;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-left-right';
    protected static ?string $navigationLabel = 'نظرات';
    protected static ?string $title = 'نظرات';
    protected static string|\UnitEnum|null $navigationGroup = 'محتوا';
    protected static ?int $navigationSort = 2;
    protected string $view = 'filament.customer.simple-list';
    public static function canAccess(): bool { return ClientPermissions::currentClientCan('reviews', 'view'); }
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
        if (!Schema::hasTable('comments')) return ['columns' => [], 'rows' => []];
        $rows = $this->scopeSite(Comment::query()->where('commentable_type', Article::class), 'comments')
            ->latest('id')->limit(100)->get()
            ->map(fn ($c) => [$c->name, \Illuminate\Support\Str::limit(strip_tags((string) $c->body), 90),
                $c->status, optional($c->created_at)->format('Y-m-d')])->all();
        return ['columns' => ['نام', 'نظر', 'وضعیت', 'تاریخ'], 'rows' => $rows,
            'note' => 'نظرات مقالات وبلاگ. نظرهای محصولات در بخش «نظرهای محصولات» مدیریت می‌شود.'];
    }
}
