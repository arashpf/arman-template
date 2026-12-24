<?php
namespace App\Filament\Pages;

use App\Models\Redirect;
use App\Models\SeoBacklink;
use App\Models\SeoChecklistItem;
use App\Models\SeoKeyword;
use App\Models\Setting;
use App\Support\CurrentSite;
use App\Support\SeoAudit;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

/** v16: professional SEO center for the current site (builder admin only). */
class SeoCenter extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';
    protected static ?string $navigationLabel = 'سئو حرفه‌ای';
    protected static ?string $title = 'مرکز سئو حرفه‌ای سایت';
    protected static string|\UnitEnum|null $navigationGroup = 'محتوا و سئو';
    protected static ?int $navigationSort = 39;
    protected string $view = 'filament.pages.seo-center';

    public string $tab = 'dashboard';
    // keyword form
    public string $kw_keyword = ''; public string $kw_target = '';
    public ?int $kw_volume = null; public ?int $kw_position = null;
    // backlink form
    public string $bl_source = ''; public string $bl_target = ''; public string $bl_anchor = '';
    public string $bl_rel = 'dofollow'; public string $bl_status = 'active';
    // redirect form
    public string $rd_source = ''; public string $rd_destination = '';
    // connections
    public string $analytics_id = ''; public string $search_console_id = '';

    public static function canAccess(): bool
    {
        return Auth::user()?->hasRole('admin', 'editor') === true;
    }
    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->analytics_id = (string) (Setting::get('analytics_id') ?? '');
        $this->search_console_id = (string) (Setting::get('search_console_id') ?? '');
    }
    public function setTab(string $tab): void { $this->tab = $tab; }

    public function addKeyword(): void
    {
        $this->validate(['kw_keyword' => 'required|string|max:190', 'kw_target' => 'nullable|string|max:500']);
        SeoKeyword::create(['site_id' => CurrentSite::id(), 'keyword' => trim($this->kw_keyword),
            'target_url' => trim($this->kw_target) ?: null, 'search_volume' => $this->kw_volume,
            'current_position' => $this->kw_position, 'status' => 'tracking']);
        $this->reset(['kw_keyword', 'kw_target', 'kw_volume', 'kw_position']);
        Notification::make()->title('کلمه کلیدی ثبت شد')->success()->send();
    }
    public function deleteKeyword(int $id): void
    {
        SeoKeyword::where('site_id', CurrentSite::id())->whereKey($id)->delete();
    }
    public function addBacklink(): void
    {
        $this->validate(['bl_source' => 'required|url|max:1000', 'bl_target' => 'required|string|max:1000',
            'bl_anchor' => 'nullable|string|max:190']);
        SeoBacklink::create(['site_id' => CurrentSite::id(), 'source_url' => trim($this->bl_source),
            'target_url' => trim($this->bl_target), 'anchor_text' => trim($this->bl_anchor) ?: null,
            'rel' => in_array($this->bl_rel, ['dofollow', 'nofollow', 'sponsored', 'ugc'], true) ? $this->bl_rel : 'dofollow',
            'status' => in_array($this->bl_status, ['active', 'pending', 'lost'], true) ? $this->bl_status : 'active',
            'acquired_at' => now()->toDateString(), 'checked_at' => now()->toDateString()]);
        $this->reset(['bl_source', 'bl_target', 'bl_anchor']);
        Notification::make()->title('بک‌لینک ثبت شد')->success()->send();
    }
    public function deleteBacklink(int $id): void
    {
        SeoBacklink::where('site_id', CurrentSite::id())->whereKey($id)->delete();
    }
    public function addRedirect(): void
    {
        $this->validate(['rd_source' => 'required|string|max:500', 'rd_destination' => 'required|string|max:1000']);
        Redirect::updateOrCreate(['source' => '/'.ltrim(trim($this->rd_source), '/')],
            ['destination' => trim($this->rd_destination), 'status_code' => 301, 'is_active' => true]);
        $this->reset(['rd_source', 'rd_destination']);
        Notification::make()->title('ریدایرکت ۳۰۱ ثبت شد')->success()->send();
    }
    public function toggleChecklist(string $key): void
    {
        if (!array_key_exists($key, SeoAudit::CHECKLIST)) return;
        $item = SeoChecklistItem::firstOrNew(['site_id' => CurrentSite::id(), 'item_key' => $key]);
        $item->is_done = !$item->is_done;
        $item->save();
    }
    public function saveConnections(): void
    {
        $this->validate(['analytics_id' => ['nullable', 'regex:/^G-[A-Z0-9-]{4,30}$/'],
            'search_console_id' => 'nullable|string|max:190']);
        $prefix = CurrentSite::id() ? 'site:'.CurrentSite::id().':' : '';
        Setting::set($prefix.'analytics_id', trim($this->analytics_id), 'seo');
        Setting::set($prefix.'search_console_id', trim($this->search_console_id), 'seo');
        Notification::make()->title('اتصال‌ها ذخیره شد')->success()->send();
    }
    public function getViewData(): array { return SeoAudit::report(); }
}
