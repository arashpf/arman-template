<?php
namespace App\Services;
use App\Models\Media;
use App\Models\Menu;
use App\Models\Page;
use App\Models\Setting;
use App\Support\CurrentSite;
use App\Support\Modules;
use InvalidArgumentException;
/**
 * Export/import a site's configuration and pages as JSON so a finished site
 * can be cloned for the next client. Secrets and executable code are never
 * exported: encrypted settings, custom CSS and head/footer scripts are
 * excluded on export and ignored on import.
 */
class SiteTransfer
{
    public const EXCLUDED_KEYS = ['zibal_merchant','commerce_offline_account_info','custom_css','head_scripts','footer_scripts'];
    public static function export(): array
    {
        $settings = [];
        foreach (config('site_settings', []) as $fields) {
            foreach (array_keys($fields) as $key) {
                if (in_array($key, self::EXCLUDED_KEYS, true) || in_array($key, Setting::ENCRYPTED_KEYS, true)) continue;
                $value = Setting::get($key);
                if ($value !== null && $value !== '') $settings[$key] = $value;
            }
        }
        $modules = [];
        foreach (array_keys(Modules::all()) as $key) $modules[$key] = Modules::enabled($key);
        $pages = Page::published()->get()->map(fn (Page $p) => [
            'title'=>$p->title,'slug'=>$p->slug,'excerpt'=>$p->excerpt,'body'=>$p->body,
            'blocks'=>$p->blocks,'template'=>$p->template,'is_home'=>$p->is_home,
            'meta_title'=>$p->meta_title,'meta_description'=>$p->meta_description,
            'cover_filename'=>$p->cover?->filename,
        ])->all();
        $menus = Menu::where('is_active', true)->with('items')->get()->map(fn (Menu $m) => [
            'name'=>$m->name,'location'=>$m->location,
            'items'=>$m->items->whereNull('parent_id')->map(fn ($item) => [
                'title'=>$item->title,'url'=>$item->url,'target'=>$item->target,
                'sort_order'=>$item->sort_order,'is_active'=>$item->is_active,
                'children'=>$item->children->map(fn ($c) => [
                    'title'=>$c->title,'url'=>$c->url,'target'=>$c->target,
                    'sort_order'=>$c->sort_order,'is_active'=>$c->is_active,
                ])->values()->all(),
            ])->values()->all(),
        ])->all();
        return [
            'format'=>'arman-site','version'=>4,'exported_at'=>now()->toIso8601String(),
            'profile'=>Setting::get('site_profile'),'settings'=>$settings,
            'modules'=>$modules,'pages'=>$pages,'menus'=>$menus,
        ];
    }
    public static function import(array $data, bool $force = false): array
    {
        if (($data['format'] ?? null) !== 'arman-site') {
            throw new InvalidArgumentException('قالب فایل خروجی آرمان نیست.');
        }
        $summary = ['settings'=>0,'modules'=>0,'pages'=>0,'menus'=>0];
        $known = [];
        foreach (config('site_settings', []) as $group => $fields) {
            foreach (array_keys($fields) as $key) $known[$key] = $group;
        }
        foreach ((array) ($data['settings'] ?? []) as $key => $value) {
            if (!isset($known[$key]) || in_array($key, self::EXCLUDED_KEYS, true)
                || in_array($key, Setting::ENCRYPTED_KEYS, true) || !is_scalar($value)) continue;
            Setting::set($key, $value, $known[$key]);
            $summary['settings']++;
        }
        foreach ((array) ($data['modules'] ?? []) as $key => $enabled) {
            if (!array_key_exists($key, Modules::all())) continue;
            Modules::setEnabled($key, (bool) $enabled);
            $summary['modules']++;
        }
        $siteId = CurrentSite::id();
        foreach ((array) ($data['pages'] ?? []) as $page) {
            if (!is_array($page) || empty($page['slug']) || empty($page['title'])) continue;
            $values = [
                'title'=>mb_substr((string) $page['title'], 0, 190),
                'excerpt'=>$page['excerpt'] ?? null,'body'=>$page['body'] ?? null,
                'blocks'=>is_array($page['blocks'] ?? null) ? $page['blocks'] : null,
                'template'=>in_array($page['template'] ?? 'default', ['default','full-width','landing'], true) ? $page['template'] : 'default',
                'is_home'=>(bool) ($page['is_home'] ?? false),'is_published'=>true,
                'meta_title'=>$page['meta_title'] ?? null,'meta_description'=>$page['meta_description'] ?? null,
                'cover_media_id'=>!empty($page['cover_filename'])
                    ? Media::where('filename', $page['cover_filename'])->value('id') : null,
            ];
            $existing = Page::withoutGlobalScope('site')->where('site_id', $siteId)->where('slug', $page['slug'])->first();
            if (!$existing) { Page::create([...$values,'slug'=>$page['slug'],'site_id'=>$siteId]); $summary['pages']++; }
            elseif ($force) { $existing->update($values); $summary['pages']++; }
        }
        foreach ((array) ($data['menus'] ?? []) as $menuData) {
            if (!is_array($menuData) || empty($menuData['location'])) continue;
            $menu = Menu::withoutGlobalScope('site')->firstOrCreate(
                ['site_id'=>$siteId,'location'=>mb_substr((string) $menuData['location'], 0, 60)],
                ['name'=>$menuData['name'] ?? 'منو','is_active'=>true]
            );
            if ($menu->items()->exists() && !$force) continue;
            if ($force) $menu->items()->delete();
            foreach ((array) ($menuData['items'] ?? []) as $i => $item) {
                if (!is_array($item) || empty($item['title']) || empty($item['url'])) continue;
                $parent = $menu->items()->create([
                    'title'=>mb_substr((string) $item['title'], 0, 120),
                    'url'=>mb_substr((string) $item['url'], 0, 500),
                    'target'=>($item['target'] ?? '_self') === '_blank' ? '_blank' : '_self',
                    'sort_order'=>(int) ($item['sort_order'] ?? $i),'is_active'=>(bool) ($item['is_active'] ?? true),
                ]);
                foreach ((array) ($item['children'] ?? []) as $j => $child) {
                    if (!is_array($child) || empty($child['title']) || empty($child['url'])) continue;
                    $menu->items()->create([
                        'parent_id'=>$parent->id,
                        'title'=>mb_substr((string) $child['title'], 0, 120),
                        'url'=>mb_substr((string) $child['url'], 0, 500),
                        'target'=>($child['target'] ?? '_self') === '_blank' ? '_blank' : '_self',
                        'sort_order'=>(int) ($child['sort_order'] ?? $j),'is_active'=>(bool) ($child['is_active'] ?? true),
                    ]);
                }
            }
            $summary['menus']++;
        }
        return $summary;
    }
}
