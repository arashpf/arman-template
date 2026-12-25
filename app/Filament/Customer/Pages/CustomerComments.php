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
        $rows = $this->scopeSite(Comment::query()->with('commentable')->topLevel(), 'comments')
            ->latest('id')->limit(100)->get()
            ->map(fn ($c) => [$c->commentable?->title ?? '—', $c->name, \Illuminate\Support\Str::limit(strip_tags((string) $c->body), 90),
                ['pending'=>'در انتظار تأیید','approved'=>'تأییدشده','rejected'=>'ردشده','spam'=>'اسپم'][$c->status] ?? $c->status, optional($c->created_at)->format('Y-m-d')])->all();
        return ['columns' => ['محصول / مقاله', 'نام', 'نظر', 'وضعیت', 'تاریخ'], 'rows' => $rows,
            'note' => 'نظرات محصولات و مقالات سایت شما. برای تأیید، رد یا پاسخ، از بخش «نظرهای محصولات» استفاده کنید.'];
    }
}
