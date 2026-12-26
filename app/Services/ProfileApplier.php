<?php
namespace App\Services;
use App\Models\Article;
use App\Models\Category;
use App\Models\Menu;
use App\Models\Page;
use App\Models\Product;
use App\Models\Setting;
use App\Models\ShowcaseItem;
use App\Support\ActivityLogger;
use App\Support\CurrentSite;
use App\Support\Modules;
use InvalidArgumentException;
/**
 * Applies a business profile (industrial, shop, clinic, ...) in one click.
 * Settings/modules/theme always follow the profile because that is the point
 * of applying it; content is only created when missing unless $force is set,
 * and nothing is ever deleted.
 */
class ProfileApplier
{
    public static function profiles(): array { return config('profiles', []); }
    public static function apply(string $key, bool $withDemo = true, bool $force = false): array
    {
        $profile = self::profiles()[$key] ?? null;
        if (!$profile) throw new InvalidArgumentException("پروفایل «{$key}» وجود ندارد.");
        // Console/installer runs have no resolved site; demo content then
        // belongs to the primary site (HasUniqueSlug stamps that site_id
        // on create), so the existence checks below must look there too.
        // With a null $siteId they searched site_id IS NULL, missed the
        // rows just created, and re-running a kit duplicated products.
        $siteId = CurrentSite::id();
        if ($siteId === null) {
            try { $siteId = \App\Models\Site::primary()?->id; } catch (\Throwable) { $siteId = null; }
        }
        $summary = ['profile'=>$key,'pages'=>0,'menus'=>0,'products'=>0,'articles'=>0,'showcase'=>0];

        Setting::set('site_profile', $key, 'general');
        // fix-7 merge: apply the theme's full design defaults (palette,
        // colours, header/footer/hero), not only its name.
        try {
            foreach (\App\Support\ThemeStudio::settingsFor($profile['theme'] ?? 'corporate') as $k => $v) {
                Setting::set($k, $v, 'theme');
            }
        } catch (\Throwable) {
            Setting::set('active_theme', $profile['theme'] ?? 'corporate', 'theme');
        }
        $mode = $profile['commerce_mode'] ?? 'catalog';
        Setting::set('commerce_mode', $mode, 'commerce');
        Setting::set('shop_enabled', $mode === 'direct' ? '1' : '0', 'commerce');
        // V4: a profile only supplies commerce *defaults*. Capabilities are
        // independent switches, so an industrial/medical/education site can
        // later enable cart, quote, booking or online payment from the
        // Commerce settings page without changing profile or losing data.
        $capabilityDefaults = [
            'commerce_cart_enabled' => $mode === 'direct',
            'commerce_quote_enabled' => $mode === 'quote',
            'commerce_booking_enabled' => (bool) ($profile['modules']['booking'] ?? false),
            'commerce_show_prices' => in_array($mode, ['direct', 'showcase_price'], true),
            'commerce_online_payment_enabled' => $mode === 'direct',
        ];
        foreach (array_merge($capabilityDefaults, (array) ($profile['capabilities'] ?? [])) as $capability => $enabled) {
            Setting::set($capability, $enabled ? '1' : '0', 'commerce');
        }
        if (!empty($profile['palette'])) Setting::set('color_palette', $profile['palette'], 'theme');
        foreach ((array) ($profile['settings'] ?? []) as $settingKey => $value) {
            Setting::set($settingKey, $value, self::groupFor($settingKey));
        }
        foreach ((array) ($profile['modules'] ?? []) as $module => $enabled) {
            if (array_key_exists($module, Modules::all())) Modules::setEnabled($module, (bool) $enabled);
        }

        if (!$withDemo) {
            ActivityLogger::log('profile.applied', null, "پروفایل {$profile['name']} اعمال شد");
            return $summary;
        }

        $categoryIds = [];
        foreach ((array) ($profile['categories'] ?? []) as $category) {
            $row = Category::withoutGlobalScope('site')->firstOrCreate(
                ['site_id'=>$siteId,'slug'=>$category['slug']],
                ['name'=>$category['name'],'type'=>$category['type'] ?? 'both','is_active'=>true]
            );
            $categoryIds[$category['type'] ?? 'both'] = $row->id;
        }
        foreach ((array) ($profile['pages'] ?? []) as $page) {
            if (!$force && self::demoDeleted('page', (string) $page['slug'], $siteId)) continue;
            $values = [
                'title'=>$page['title'],'excerpt'=>$page['excerpt'] ?? null,
                'body'=>$page['body'] ?? null,'blocks'=>$page['blocks'] ?? null,
                'template'=>$page['template'] ?? 'default','is_home'=>(bool) ($page['is_home'] ?? false),
                'is_published'=>true,
            ];
            $existing = Page::withoutGlobalScope('site')->where('site_id', $siteId)->where('slug', $page['slug'])->first();
            if (!$existing) { Page::create([...$values,'slug'=>$page['slug'],'site_id'=>$siteId]); $summary['pages']++; }
            elseif ($force) { $existing->update($values); $summary['pages']++; }
        }
        foreach (['header'=>'منوی اصلی','footer'=>'منوی فوتر'] as $location => $name) {
            $menu = Menu::withoutGlobalScope('site')->firstOrCreate(
                ['site_id'=>$siteId,'location'=>$location],
                ['name'=>$name,'is_active'=>true]
            );
            if ($menu->items()->doesntExist() || $force) {
                if ($force) $menu->items()->delete();
                foreach ((array) ($profile['menu'] ?? []) as $i => $item) {
                    $menu->items()->create([...$item,'sort_order'=>$i,'is_active'=>true]);
                }
                $summary['menus']++;
            }
        }
        foreach ((array) ($profile['products'] ?? []) as $product) {
            if (!$force && self::demoDeleted('product', (string) $product['slug'], $siteId)) continue;
            $values = [
                'title'=>$product['title'],'excerpt'=>$product['excerpt'] ?? null,
                'description'=>$product['description'] ?? '<p>توضیحات را از پنل مدیریت ویرایش کنید.</p>',
                'price'=>$product['price'] ?? null,'sale_price'=>$product['sale_price'] ?? null,
                'stock'=>$product['stock'] ?? null,'manage_stock'=>(bool) ($product['manage_stock'] ?? false),
                'specs'=>$product['specs'] ?? null,'is_published'=>true,
                'product_type'=>$product['product_type'] ?? 'physical','purchase_mode'=>$product['purchase_mode'] ?? 'inherit',
                'category_id'=>$categoryIds['product'] ?? $categoryIds['both'] ?? null,
            ];
            $existing = Product::withoutGlobalScope('site')->where('site_id', $siteId)->where('slug', $product['slug'])->first();
            if (!$existing) { Product::create([...$values,'slug'=>$product['slug'],'site_id'=>$siteId]); $summary['products']++; }
            elseif ($force) { $existing->update($values); $summary['products']++; }
        }
        foreach ((array) ($profile['articles'] ?? []) as $article) {
            if (!$force && self::demoDeleted('article', (string) $article['slug'], $siteId)) continue;
            $existing = Article::withoutGlobalScope('site')->where('site_id', $siteId)->where('slug', $article['slug'])->first();
            if (!$existing) {
                Article::create([...$article,'is_published'=>true,'published_at'=>now(),'site_id'=>$siteId,
                    'category_id'=>$categoryIds['article'] ?? $categoryIds['both'] ?? null]);
                $summary['articles']++;
            }
        }
        foreach ((array) ($profile['showcase'] ?? []) as $item) {
            if (!$force && self::demoDeleted('showcase', (string) $item['slug'], $siteId)) continue;
            $existing = ShowcaseItem::withoutGlobalScope('site')->where('site_id', $siteId)->where('slug', $item['slug'])->first();
            if (!$existing) {
                ShowcaseItem::create([...$item,'is_published'=>true,'site_id'=>$siteId]);
                $summary['showcase']++;
            } elseif ($force) { $existing->update($item); $summary['showcase']++; }
        }
        ActivityLogger::log('profile.applied', null, "پروفایل {$profile['name']} با محتوای نمونه اعمال شد");
        return $summary;
    }
    /** fix-110: demo content deleted in the delivery checklist stays deleted. */
    private static function demoDeleted(string $type, string $slug, ?int $siteId): bool
    {
        try {
            $keys = ["demo_deleted_{$type}_{$slug}"];
            if ($siteId) $keys[] = "site:{$siteId}:demo_deleted_{$type}_{$slug}";
            return Setting::whereIn('key', $keys)->where('value', '1')->exists();
        } catch (\Throwable) {
            return false;
        }
    }
    private static function groupFor(string $key): string
    {
        foreach (config('site_settings', []) as $group => $fields) {
            if (array_key_exists($key, $fields)) return $group;
        }
        return 'general';
    }
}
