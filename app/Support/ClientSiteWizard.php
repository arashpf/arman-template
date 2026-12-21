<?php
namespace App\Support;

use App\Models\Article;
use App\Models\Category;
use App\Models\Menu;
use App\Models\Page;
use App\Models\Product;
use App\Models\Setting;
use App\Models\ShowcaseItem;
use App\Models\Site;
use App\Models\User;
use App\Services\ProfileApplier;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

/**
 * Multi-step client-site setup from the central panel (v6).
 *
 * preview() never writes: it reports what would change and warns about
 * existing data. apply() is super-admin only, runs in a transaction,
 * never deletes existing content, and only replaces menu items when the
 * operator explicitly confirmed overwrite. Settings for a non-primary
 * site are stored as site:{id}:{key} overrides (Setting::get honours
 * them when multisite is on) so setting up client B never rebrands
 * client A; the primary site keeps the plain global keys.
 */
class ClientSiteWizard
{
    public static function profiles(): array { return config('profiles', []); }
    /**
     * Ready themes + Theme Studio custom themes (v9) + the operator's
     * saved "my themes" from fix-7 (legacy custom:{id} keys), so themes
     * saved before v9 stay selectable and are never lost in the merge.
     */
    public static function themes(): array
    {
        $options = Theme::options();
        foreach (ThemeLibrary::customThemes() as $theme) {
            $options[ThemeLibrary::CUSTOM_PREFIX.$theme['id']] = '★ '.$theme['name'].' (قالب من)';
        }
        return $options;
    }

    /** A theme key the wizard can apply: ready, studio custom, or fix-7 saved. */
    public static function themeExists(?string $theme): bool
    {
        return Theme::exists($theme)
            || (is_string($theme) && ThemeLibrary::isCustomKey($theme) && ThemeLibrary::exists($theme));
    }

    /** Design settings for any wizard theme key (see themes()). */
    public static function themeSettings(string $theme): array
    {
        return ThemeLibrary::isCustomKey($theme)
            ? ThemeLibrary::settingsFor($theme)
            : ThemeStudio::settingsFor($theme);
    }
    public static function palettes(): array
    {
        return collect(config('themes.palettes', []))->map(fn ($p) => $p['name'] ?? '')->all();
    }

    /** Normalise + validate a domain (no scheme/port/path). */
    public static function normalizeDomain(?string $domain): ?string
    {
        $domain = strtolower(trim((string) $domain));
        $domain = preg_replace('#^https?://#', '', $domain);
        $domain = explode('/', $domain)[0];
        $domain = explode(':', $domain)[0];
        if ($domain === '') return null;
        if (!preg_match('/^(?=.{1,190}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,}$/', $domain)) {
            throw new InvalidArgumentException('دامنه معتبر نیست؛ فقط نام دامنه را وارد کنید، مثل shop.example.com');
        }
        return $domain;
    }

    /**
     * @param array $data wizard form state
     * @return array{warnings:string[],summary:array<string,mixed>,checklist:array}
     */
    public static function preview(array $data): array
    {
        $warnings = [];
        $domain = null;
        try {
            $domain = self::normalizeDomain($data['domain'] ?? null);
        } catch (InvalidArgumentException $e) {
            $warnings[] = $e->getMessage();
        }
        $existing = $domain && Schema::hasTable('sites')
            ? Site::where('domain', $domain)->first() : null;
        if ($existing) {
            $warnings[] = "سایتی با دامنه {$domain} از قبل وجود دارد («{$existing->name}»)؛ تنظیمات آن به‌روز می‌شود و محتوای موجود حذف نمی‌شود.";
            $pages = Page::withoutGlobalScope('site')->where('site_id', $existing->id)->count();
            $menuItems = Menu::withoutGlobalScope('site')->where('site_id', $existing->id)
                ->withCount('items')->get()->sum('items_count');
            if ($pages > 0) $warnings[] = "این سایت {$pages} برگه دارد؛ برگه‌های پروفایل فقط وقتی ساخته می‌شوند که وجود نداشته باشند.";
            if ($menuItems > 0 && !empty($data['create_menu'])) {
                $warnings[] = empty($data['confirm_overwrite'])
                    ? 'منوی موجود دست نمی‌خورد (برای جایگزینی، تأیید بازنویسی را روشن کنید).'
                    : '⚠️ منوی موجود با تأیید شما جایگزین می‌شود.';
            }
        }
        $profile = self::profiles()[$data['profile'] ?? ''] ?? null;
        if (!$profile) $warnings[] = 'پروفایل انتخاب‌شده وجود ندارد.';
        if (empty($data['site_name'])) $warnings[] = 'نام سایت خالی است.';
        if (!empty($data['demo_content'])) {
            $warnings[] = 'محتوای نمونه (برگه/محصول/مقاله نمایشی پروفایل) ساخته می‌شود؛ پیش از تحویل به مشتری آن‌ها را ویرایش یا حذف کنید.';
        }
        if (!empty($data['maintenance'])) {
            $warnings[] = 'حالت تعمیرات روشن می‌شود؛ مشتری تا خاموش‌کردن آن صفحه «به‌زودی» می‌بیند.';
        }
        return [
            'warnings' => $warnings,
            'summary' => [
                'site_name' => $data['site_name'] ?? '',
                'domain' => $domain,
                'existing_site' => $existing?->name,
                'profile' => $profile['name'] ?? ($data['profile'] ?? ''),
                'theme' => self::themes()[$data['theme'] ?? ''] ?? ($data['theme'] ?? ''),
                'palette' => self::palettes()[$data['palette'] ?? ''] ?? ($data['palette'] ?? ''),
                'pages' => !empty($data['create_pages']) ? count($profile['pages'] ?? []) : 0,
                'menu_items' => !empty($data['create_menu']) ? count($profile['menu'] ?? []) : 0,
                'demo' => !empty($data['demo_content']),
                'pwa' => !empty($data['pwa_enabled']),
            ],
            'checklist' => self::deliveryChecklist($existing),
        ];
    }

    /**
     * Apply the wizard. Super admin only.
     * @return array{site:Site,created:bool,summary:array,checklist:array}
     */
    public static function apply(array $data, ?User $actor): array
    {
        if (!$actor || $actor->is_admin !== true) {
            throw new InvalidArgumentException('فقط مدیر ارشد می‌تواند سایت مشتری راه‌اندازی کند.');
        }
        $profileKey = (string) ($data['profile'] ?? '');
        $profile = self::profiles()[$profileKey] ?? null;
        if (!$profile) throw new InvalidArgumentException('پروفایل انتخاب‌شده وجود ندارد.');
        $siteName = trim((string) ($data['site_name'] ?? ''));
        if ($siteName === '') throw new InvalidArgumentException('نام سایت لازم است.');
        $domain = self::normalizeDomain($data['domain'] ?? null);
        $theme = self::themeExists($data['theme'] ?? null) ? $data['theme'] : ($profile['theme'] ?? 'corporate');
        $palette = array_key_exists($data['palette'] ?? '', self::palettes()) ? $data['palette'] : ($profile['palette'] ?? 'blue');

        return DB::transaction(function () use ($data, $actor, $profileKey, $profile, $siteName, $domain, $theme, $palette) {
            $site = $domain ? Site::where('domain', $domain)->first() : Site::primary();
            $created = false;
            if (!$site) {
                $site = Site::create([
                    'name' => $siteName, 'domain' => $domain,
                    'is_primary' => false, 'is_active' => true,
                ]);
                $created = true;
            } else {
                $site->forceFill(['name' => $siteName, 'is_active' => true])->save();
            }
            if (Schema::hasTable('site_user')) {
                $site->users()->syncWithoutDetaching([$actor->id => ['role' => 'owner']]);
            }
            if (!$site->is_primary) Modules::setEnabled('multisite', true);

            $previousSite = CurrentSite::get();
            CurrentSite::set($site);
            try {
                $summary = ['pages' => 0, 'menus' => 0, 'products' => 0, 'articles' => 0, 'showcase' => 0];
                if ($site->is_primary) {
                    // Primary site: reuse the battle-tested profile applier
                    // (global settings). Demo flag maps to its content step;
                    // pages/menu toggles are honoured by the manual path
                    // below when demo is off.
                    if (!empty($data['demo_content']) || !empty($data['create_pages'])) {
                        $summary = ProfileApplier::apply($profileKey, true, !empty($data['confirm_overwrite']));
                    } else {
                        ProfileApplier::apply($profileKey, false, false);
                    }
                } else {
                    $summary = self::applyScoped($site, $profileKey, $profile, $data);
                }
                self::applyBrand($site, $data, $theme, $palette, $profileKey);
            } finally {
                CurrentSite::set($previousSite);
            }

            ActivityLogger::log('site.wizard_applied', $site,
                "راه‌اندازی سایت «{$siteName}» با پروفایل {$profile['name']}");
            $summary['theme'] = ThemeLibrary::isCustomKey($theme)
                ? ThemeLibrary::name($theme)
                : (Theme::meta($theme)['name'] ?? $theme);
            $summary['report'] = [
                ($created ? 'سایت مشتری ساخته شد' : 'سایت مشتری به‌روز شد').': '.$siteName,
                'پروفایل: '.$profile['name'].' — قالب: '.$summary['theme'],
                'برگه جدید: '.($summary['pages'] ?? 0).' — منو: '.($summary['menus'] ?? 0)
                    .' — محصول نمونه: '.($summary['products'] ?? 0).' — مقاله نمونه: '.($summary['articles'] ?? 0),
                'اجرای دوباره ویزارد برگه و منوی تکراری نمی‌سازد.',
            ];
            return [
                'site' => $site->fresh(), 'created' => $created,
                'summary' => $summary,
                'checklist' => self::deliveryChecklist($site),
            ];
        });
    }

    /** Profile content + settings scoped to a non-primary site. */
    private static function applyScoped(Site $site, string $profileKey, array $profile, array $data): array
    {
        $summary = ['pages' => 0, 'menus' => 0, 'products' => 0, 'articles' => 0, 'showcase' => 0];
        $set = fn (string $key, mixed $value, string $group = 'general') =>
            Setting::set("site:{$site->id}:{$key}", $value, $group);

        $set('site_profile', $profileKey);
        $set('active_theme', $profile['theme'] ?? 'corporate', 'theme');
        $set('commerce_mode', $profile['commerce_mode'] ?? 'catalog', 'commerce');
        foreach ((array) ($profile['capabilities'] ?? []) as $key => $enabled) {
            $set($key, $enabled ? '1' : '0', 'commerce');
        }
        foreach ((array) ($profile['settings'] ?? []) as $key => $value) $set($key, $value);

        $demo = !empty($data['demo_content']);
        if (empty($data['create_pages']) && empty($data['create_menu']) && !$demo) return $summary;

        $categoryIds = [];
        if ($demo) {
            foreach ((array) ($profile['categories'] ?? []) as $category) {
                $row = Category::withoutGlobalScope('site')->firstOrCreate(
                    ['site_id' => $site->id, 'slug' => $category['slug']],
                    ['name' => $category['name'], 'type' => $category['type'] ?? 'both', 'is_active' => true]
                );
                $categoryIds[$category['type'] ?? 'both'] = $row->id;
            }
        }
        if (!empty($data['create_pages']) || $demo) {
            foreach ((array) ($profile['pages'] ?? []) as $page) {
                $exists = Page::withoutGlobalScope('site')
                    ->where('site_id', $site->id)->where('slug', $page['slug'])->exists();
                if ($exists) continue; // never overwrite client content
                Page::create([
                    'title' => $page['title'], 'slug' => $page['slug'],
                    'excerpt' => $page['excerpt'] ?? null, 'body' => $page['body'] ?? null,
                    'blocks' => $page['blocks'] ?? null,
                    'template' => $page['template'] ?? 'default',
                    'is_home' => (bool) ($page['is_home'] ?? false),
                    'is_published' => true, 'site_id' => $site->id,
                ]);
                $summary['pages']++;
            }
        }
        if (!empty($data['create_menu'])) {
            foreach (['header' => 'منوی اصلی', 'footer' => 'منوی فوتر'] as $location => $name) {
                $menu = Menu::withoutGlobalScope('site')->firstOrCreate(
                    ['site_id' => $site->id, 'location' => $location],
                    ['name' => $name, 'is_active' => true]
                );
                if ($menu->items()->exists() && empty($data['confirm_overwrite'])) continue;
                if (!empty($data['confirm_overwrite'])) $menu->items()->delete();
                foreach ((array) ($profile['menu'] ?? []) as $i => $item) {
                    $menu->items()->create([
                        'title' => $item['title'],
                        'url' => SafeUrl::href($item['url'] ?? '/'),
                        'sort_order' => $i, 'is_active' => true,
                    ]);
                }
                $summary['menus']++;
            }
        }
        if ($demo) {
            foreach ((array) ($profile['products'] ?? []) as $product) {
                if (Product::withoutGlobalScope('site')->where('site_id', $site->id)
                    ->where('slug', $product['slug'])->exists()) continue;
                Product::create([
                    'title' => $product['title'], 'slug' => $product['slug'],
                    'excerpt' => $product['excerpt'] ?? null,
                    'description' => $product['description'] ?? '<p>توضیحات را از پنل ویرایش کنید.</p>',
                    'price' => $product['price'] ?? null, 'sale_price' => $product['sale_price'] ?? null,
                    'stock' => $product['stock'] ?? null,
                    'manage_stock' => (bool) ($product['manage_stock'] ?? false),
                    'specs' => $product['specs'] ?? null, 'is_published' => true,
                    'category_id' => $categoryIds['product'] ?? $categoryIds['both'] ?? null,
                    'site_id' => $site->id,
                ]);
                $summary['products']++;
            }
            foreach ((array) ($profile['articles'] ?? []) as $article) {
                if (Article::withoutGlobalScope('site')->where('site_id', $site->id)
                    ->where('slug', $article['slug'])->exists()) continue;
                Article::create([...$article, 'is_published' => true,
                    'published_at' => now(), 'site_id' => $site->id,
                    'category_id' => $categoryIds['article'] ?? $categoryIds['both'] ?? null]);
                $summary['articles']++;
            }
            foreach ((array) ($profile['showcase'] ?? []) as $item) {
                if (ShowcaseItem::withoutGlobalScope('site')->where('site_id', $site->id)
                    ->where('slug', $item['slug'])->exists()) continue;
                ShowcaseItem::create([...$item, 'is_published' => true, 'site_id' => $site->id]);
                $summary['showcase']++;
            }
        }
        return $summary;
    }

    private static function applyBrand(Site $site, array $data, string $theme, string $palette, string $profileKey): void
    {
        $prefix = $site->is_primary ? '' : "site:{$site->id}:";
        $set = fn (string $key, mixed $value, string $group = 'general') =>
            Setting::set($prefix.$key, $value, $group);
        $set('site_name', trim((string) $data['site_name']));
        if (filled($data['site_tagline'] ?? null)) $set('site_tagline', trim((string) $data['site_tagline']));
        // v9+fix-7 merge: one run applies the whole template — ready
        // defaults, a Theme Studio custom theme, or a saved fix-7 "my
        // theme" — colours/layout/CSS, not just the theme name. An
        // explicitly chosen palette wins only for ready themes; a saved
        // custom design keeps its own palette.
        foreach (self::themeSettings($theme) as $key => $value) $set($key, $value, 'theme');
        if (Theme::isReady($theme)) $set('color_palette', $palette, 'theme');
        if (!empty($data['primary_color']) && Design::isColor($data['primary_color'])) {
            $set('brand_primary_color', $data['primary_color'], 'brand');
            $set('primary_color', $data['primary_color'], 'theme');
        }
        if (filled($data['phone'] ?? null)) $set('phone', trim((string) $data['phone']), 'contact');
        if (filled($data['email'] ?? null) && filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $set('email', trim((string) $data['email']), 'contact');
        }
        $set('pwa_enabled', !empty($data['pwa_enabled']) ? '1' : '0', 'operations');
        $set('maintenance_enabled', !empty($data['maintenance']) ? '1' : '0', 'operations');
        $set('site_profile', $profileKey);
    }

    /** Delivery checklist for handing the site to the client. */
    public static function deliveryChecklist(?Site $site): array
    {
        $get = function (string $key) use ($site) {
            if (!Schema::hasTable('settings')) return null;
            if ($site && !$site->is_primary) {
                $override = Setting::get("site:{$site->id}:{$key}");
                if ($override !== null) return $override;
            }
            return Setting::get($key);
        };
        $hasPages = $site && Schema::hasTable('pages')
            && Page::withoutGlobalScope('site')->where('site_id', $site->id)
                ->where('is_published', true)->exists();
        $hasMenu = $site && Schema::hasTable('menus')
            && Menu::withoutGlobalScope('site')->where('site_id', $site->id)
                ->whereHas('items')->exists();
        return [
            ['label' => 'نام و برند سایت', 'done' => filled($get('site_name'))],
            ['label' => 'دامنه متصل و فعال', 'done' => $site !== null && ($site->is_primary || filled($site->domain))],
            ['label' => 'برگه‌های اصلی منتشرشده', 'done' => (bool) $hasPages],
            ['label' => 'منوی اصلی', 'done' => (bool) $hasMenu],
            ['label' => 'اطلاعات تماس (تلفن و ایمیل)', 'done' => filled($get('phone')) && filled($get('email'))],
            ['label' => 'عنوان و توضیح سئو', 'done' => filled($get('meta_title')) && filled($get('meta_description'))],
            ['label' => 'لوگو و فاوآیکون', 'done' => filled($get('site_logo'))],
            ['label' => 'حالت تعمیرات خاموش', 'done' => !filter_var($get('maintenance_enabled'), FILTER_VALIDATE_BOOLEAN)],
            ['label' => 'بکاپ قبل از تحویل', 'done' => \App\Support\Operations\BackupManager::list() !== []],
            ['label' => 'حساب مدیر مشتری ساخته و رمز تحویل داده شده', 'done' => false],
        ];
    }
}
