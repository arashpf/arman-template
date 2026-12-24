<?php
namespace App\Support;

use App\Models\CustomTheme;
use App\Models\Setting;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Throwable;

/**
 * Theme resolution (v9): ready themes live in config/themes.php, custom
 * themes built in the Theme Studio live in the custom_themes table and
 * inherit their views from a ready "base" theme. Everything is guarded
 * so a fresh install / pre-migration database renders with 'corporate'
 * instead of 500-ing, and nothing here calls back into Modules/Setting
 * in a way that can recurse (see the v8 fix-5 incident).
 */
class Theme
{
    /** @var array<string, ?CustomTheme> per-request cache */
    private static array $customCache = [];
    private static ?array $previewSettingsCache = null;
    private static ?string $previewSettingsCacheKey = null;
    private static bool $resolvingPreview = false;

    /** Ready (built-in) theme keys from config, palettes excluded. */
    public static function ready(): array
    {
        return array_values(array_diff(array_keys(config('themes', [])), ['palettes']));
    }

    public static function isReady(?string $slug): bool
    {
        return is_string($slug) && in_array($slug, self::ready(), true);
    }

    /** Custom theme row by slug, or null (missing table = null). */
    public static function custom(?string $slug): ?CustomTheme
    {
        if (!is_string($slug) || $slug === '' || self::isReady($slug)) return null;
        if (array_key_exists($slug, self::$customCache)) return self::$customCache[$slug];
        $theme = null;
        try {
            if (Schema::hasTable('custom_themes')) {
                $theme = CustomTheme::where('slug', $slug)->first();
            }
        } catch (Throwable) {
            $theme = null;
        }
        return self::$customCache[$slug] = $theme;
    }

    public static function exists(?string $slug): bool
    {
        return self::isReady($slug) || self::custom($slug) !== null;
    }

    /** Forget the per-request cache (after create/update/delete). */
    public static function flushCache(): void
    {
        self::$customCache = [];
    }

    /**
     * Active theme slug. An admin-only preview draft (session
     * arman_preview_theme + ?arman_preview=1) wins for that admin only;
     * guests and non-admins never see it and nothing is written.
     */
    /**
     * Theme key requested for an admin-only live preview, from
     * ?arman_preview_theme={key} (fix-10: lets every wizard card iframe
     * preview a different theme at once, which the single session draft
     * cannot) or the older session draft. Ready, studio and saved
     * "custom:{id}" keys are accepted; anything else is ignored.
     */
    public static function previewKey(): ?string
    {
        try {
            if ((!request()?->boolean('arman_preview') && !request()?->query('arman_preview_theme')) || !auth()->user()?->isAdmin()) return null;
            $key = request()?->query('arman_preview_theme');
            if (!is_string($key) || $key === '') $key = session('arman_preview_theme');
            if (!is_string($key) || $key === '') return null;
            if (self::exists($key)) return $key;
            if (ThemeLibrary::isCustomKey($key) && ThemeLibrary::exists($key)) return $key;
        } catch (Throwable) {
        }
        return null;
    }

    /**
     * Design settings the previewed theme would apply, derived without
     * writing anything. Query-key previews derive from the theme itself;
     * the session draft (customizer) still wins when no key is given.
     * Guarded against re-entry: resolving a saved theme reads settings.
     */
    public static function previewSettings(): array
    {
        // The cache is keyed by everything the preview depends on, so a
        // plain request earlier in the same process (tests, Octane)
        // cannot poison a later admin preview request with [].
        $cacheKey = self::previewCacheKey();
        if (self::$previewSettingsCache !== null
            && self::$previewSettingsCacheKey === $cacheKey) {
            return self::$previewSettingsCache;
        }
        self::$previewSettingsCacheKey = $cacheKey;
        if (self::$resolvingPreview) return [];
        $key = self::previewKey();
        if ($key === null) {
            try {
                $draft = (request()?->boolean('arman_preview') && auth()->user()?->isAdmin())
                    ? session('arman_preview_settings', []) : [];
            } catch (Throwable) {
                $draft = [];
            }
            return self::$previewSettingsCache = is_array($draft) ? $draft : [];
        }
        self::$resolvingPreview = true;
        try {
            $settings = ThemeLibrary::isCustomKey($key)
                ? ThemeLibrary::settingsFor($key)
                : ThemeStudio::settingsFor($key);
        } catch (Throwable) {
            $settings = [];
        } finally {
            self::$resolvingPreview = false;
        }
        return self::$previewSettingsCache = $settings;
    }

    private static function previewCacheKey(): string
    {
        try {
            return implode('|', [
                (string) (request()?->fullUrl() ?? ''),
                (string) (auth()->id() ?? 'guest'),
                (string) (session('arman_preview_theme') ?? ''),
                md5(json_encode(session('arman_preview_settings', [])) ?: ''),
            ]);
        } catch (Throwable) {
            return 'no-request';
        }
    }

    public static function active(): string
    {
        $preview = self::previewKey();
        if ($preview !== null) {
            // Saved themes render through their base theme's views.
            return ThemeLibrary::isCustomKey($preview)
                ? (string) (ThemeLibrary::findCustom($preview)['base_theme'] ?? 'corporate')
                : $preview;
        }
        try {
            $theme = Schema::hasTable('settings') ? Setting::get('active_theme', 'corporate') : 'corporate';
        } catch (Throwable) {
            $theme = 'corporate';
        }
        return is_string($theme) && self::exists($theme) ? $theme : 'corporate';
    }

    /** True while the current request is an admin theme preview. */
    public static function previewing(): bool
    {
        return self::previewKey() !== null || self::previewSettings() !== [];
    }

    /** Ready theme a slug inherits views from (itself when ready). */
    public static function base(?string $slug = null): string
    {
        $slug ??= self::active();
        if (self::isReady($slug)) return $slug;
        $base = self::custom($slug)?->base_theme;
        return self::isReady($base) ? $base : 'corporate';
    }

    /** Display meta for a ready or custom theme (name/primary/...). */
    public static function meta(?string $slug = null): array
    {
        $slug ??= self::active();
        if (self::isReady($slug)) return (array) config('themes.'.$slug, []);
        $custom = self::custom($slug);
        if ($custom) return $custom->toMeta();
        return (array) config('themes.corporate', []);
    }

    /** Select options: ready themes + custom themes from the studio. */
    public static function options(): array
    {
        $options = [];
        foreach (self::ready() as $key) {
            $options[$key] = config('themes.'.$key.'.name', $key);
        }
        try {
            if (Schema::hasTable('custom_themes')) {
                foreach (CustomTheme::orderBy('name')->get(['slug', 'name']) as $theme) {
                    $options[$theme->slug] = $theme->name.' (سفارشی)';
                }
            }
        } catch (Throwable) {
        }
        return $options;
    }

    /** Resolve a front view: active theme, then its base, then front/. */
    public static function view(string $name): string
    {
        $active = self::active();
        $themed = 'themes.'.$active.'.'.$name;
        if (View::exists($themed)) return $themed;
        $base = self::base($active);
        if ($base !== $active) {
            $baseView = 'themes.'.$base.'.'.$name;
            if (View::exists($baseView)) return $baseView;
        }
        return 'front.'.$name;
    }

    public static function layout(): string
    {
        // Ready and custom themes share the customizer-aware front layout
        // and differ by palette/defaults, home view and data-theme CSS.
        // A file-based theme outside the registry may still override it.
        $active = self::active();
        if (self::exists($active)) return 'front.layouts.app';
        $themed = 'themes.'.$active.'.layouts.app';
        return View::exists($themed) ? $themed : 'front.layouts.app';
    }
}
