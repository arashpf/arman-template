<?php
namespace App\Support;
use App\Models\Setting;
use App\Models\Site;
use Illuminate\Support\Facades\Schema;
use Throwable;
/** fix103: design zoom lock is a per-site stored setting (like WordPress),
 * set in builder panel, applied on front for ALL visitors/browsers.
 * Stored in settings: design_zoom_percent + design_zoom_locked,
 * per-site override site:{id}:... for non-primary sites (exporter
 * already carries those into customer zip as base keys). */
class DesignZoomLock
{
    public const PERCENT_KEY='design_zoom_percent';
    public const LOCKED_KEY='design_zoom_locked';
    public static function clamp(mixed $v): int { $v=(int)$v; return max(50,min(125,$v?:100)); }
    private static function prefix(?Site $site): string { return ($site && !$site->is_primary) ? "site:{$site->id}:" : ''; }
    public static function forSite(?Site $site): array
    {
        $percent=100; $locked=false;
        try {
            if (Schema::hasTable('settings')) {
                $p=self::prefix($site);
                $row=Setting::where('key',$p.self::PERCENT_KEY)->value('value');
                if ($row===null && $p!=='') $row=Setting::where('key',self::PERCENT_KEY)->value('value');
                if ($row!==null) $percent=self::clamp($row);
                $l=Setting::where('key',$p.self::LOCKED_KEY)->value('value');
                if ($l===null && $p!=='') $l=Setting::where('key',self::LOCKED_KEY)->value('value');
                $locked=filter_var($l,FILTER_VALIDATE_BOOLEAN);
            }
        } catch (Throwable) {}
        return ['percent'=>$percent,'locked'=>$locked];
    }
    public static function current(): array
    {
        $site=CurrentSite::get();
        if (!$site) { try { $site=Site::primary(); } catch (Throwable) {} }
        return self::forSite($site) + ['site' => $site?->name ?? ''];
    }
    /** Site the builder is editing (session), else primary. */
    public static function builderSite(): ?Site
    {
        try { $id=session('arman_current_site_id'); if ($id && ($s=Site::find($id))) return $s; return Site::primary(); }
        catch (Throwable) { return null; }
    }
    public static function saveForBuilder(int $percent,bool $locked): array
    {
        $site=self::builderSite(); $p=self::prefix($site);
        Setting::set($p.self::PERCENT_KEY,(string)self::clamp($percent),'design');
        Setting::set($p.self::LOCKED_KEY,$locked?'1':'0','design');
        return self::forSite($site);
    }
}
