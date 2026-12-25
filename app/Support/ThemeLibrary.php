<?php
namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use Throwable;

/**
 * Theme library for the two operators (fix-7).
 *
 * Built-in themes live in config/themes.php. "My themes" are snapshots of
 * the design settings (colours, font, header/footer/hero layout, custom
 * CSS) taken on top of a built-in base theme, stored as JSON in the
 * `custom_themes` setting — no extra table, and they travel with the
 * normal settings backup/export. Brand identity (site name, logo,
 * favicon) is deliberately NOT part of a theme, so one saved theme can
 * be reused for the next client without leaking the previous client's
 * brand. A custom theme is referenced as "custom:{id}" wherever a theme
 * key is accepted (customizer, client-site wizard).
 */
class ThemeLibrary
{
    public const CUSTOM_PREFIX = 'custom:';
    public const MAX_CUSTOM_THEMES = 50;

    /** Design keys a theme may carry (subset of Customizer::KEYS). */
    public const DESIGN_KEYS = [
        'active_theme', 'color_palette', 'primary_color', 'secondary_color',
        'accent_color', 'surface_color', 'background_color', 'text_color',
        'font_family', 'font_scale', 'radius_scale', 'spacing_scale',
        'color_mode', 'button_style', 'card_style', 'hero_layout',
        'content_width', 'logo_height', 'custom_css', 'breadcrumb_enabled', 'breadcrumb_font_size', 'breadcrumb_position', 'breadcrumb_custom_code', 'title_custom_code', 'comments_custom_code', 'description_custom_code','product_price_note_enabled','product_rfq_enabled','rfq_custom_code','product_related_enabled','related_custom_code','product_page_custom_code',
        'header_layout', 'header_sticky', 'header_show_search',
        'header_show_phone', 'header_show_cart', 'header_cta_text',
        'header_cta_url', 'header_topbar_text',
        'footer_layout', 'footer_columns', 'footer_show_newsletter',
        'footer_show_social', 'footer_show_badges', 'copyright_text',
    ];

    /** @return array<string,array> built-in themes keyed by slug */
    public static function builtIn(): array
    {
        $themes = config('themes', []);
        unset($themes['palettes']);
        return is_array($themes) ? $themes : [];
    }

    public static function isBuiltIn(string $key): bool
    {
        return array_key_exists($key, self::builtIn());
    }

    public static function isCustomKey(string $key): bool
    {
        return str_starts_with($key, self::CUSTOM_PREFIX);
    }

    /**
     * Saved operator themes.
     * @return array<int,array{id:string,name:string,base_theme:string,description:string,settings:array<string,string>,created_at:?string}>
     */
    public static function customThemes(): array
    {
        try {
            if (!Schema::hasTable('settings')) return [];
            $raw = Setting::get('custom_themes');
        } catch (Throwable) {
            return [];
        }
        $decoded = is_array($raw) ? $raw : json_decode((string) $raw, true);
        if (!is_array($decoded)) return [];
        return array_values(array_filter($decoded, fn ($t) => is_array($t)
            && filled($t['id'] ?? null) && filled($t['name'] ?? null)
            && self::isBuiltIn((string) ($t['base_theme'] ?? ''))));
    }

    public static function findCustom(string $keyOrId): ?array
    {
        $id = self::isCustomKey($keyOrId) ? substr($keyOrId, strlen(self::CUSTOM_PREFIX)) : $keyOrId;
        foreach (self::customThemes() as $theme) {
            if ((string) $theme['id'] === $id) return $theme;
        }
        return null;
    }

    /** All selectable themes for selects/cards: built-in + "قالب‌های من". */
    public static function options(): array
    {
        $options = collect(self::builtIn())->map(fn ($t) => $t['name'] ?? '')->all();
        foreach (self::customThemes() as $theme) {
            $options[self::CUSTOM_PREFIX.$theme['id']] = '★ '.$theme['name'].' (قالب من)';
        }
        return $options;
    }

    public static function exists(string $key): bool
    {
        return self::isBuiltIn($key) || self::findCustom($key) !== null;
    }

    public static function name(string $key): string
    {
        if (self::isBuiltIn($key)) return (string) (self::builtIn()[$key]['name'] ?? $key);
        $custom = self::findCustom($key);
        return $custom ? (string) $custom['name'] : $key;
    }

    /**
     * Design settings that applying $key produces. For a built-in theme:
     * its palette, colours and layout defaults. For a custom theme: the
     * saved snapshot (active_theme points at its base theme).
     * @return array<string,string>
     */
    public static function settingsFor(string $key): array
    {
        if (self::isCustomKey($key)) {
            $custom = self::findCustom($key);
            if (!$custom) throw new InvalidArgumentException('قالب سفارشی انتخاب‌شده وجود ندارد.');
            $settings = self::sanitizeSettings((array) ($custom['settings'] ?? []));
            $settings['active_theme'] = (string) $custom['base_theme'];
            return $settings;
        }
        $meta = self::builtIn()[$key] ?? null;
        if (!$meta) throw new InvalidArgumentException('قالب انتخاب‌شده وجود ندارد.');
        $settings = ['active_theme' => $key];
        if (!empty($meta['palette'])) $settings['color_palette'] = (string) $meta['palette'];
        if (Design::isColor($meta['primary'] ?? null)) $settings['primary_color'] = $meta['primary'];
        if (Design::isColor($meta['secondary'] ?? null)) $settings['secondary_color'] = $meta['secondary'];
        foreach ((array) ($meta['defaults'] ?? []) as $k => $v) {
            if (in_array($k, self::DESIGN_KEYS, true) && is_scalar($v)) $settings[$k] = (string) $v;
        }
        return $settings;
    }

    /** Keep only design keys with scalar values; cap custom CSS. */
    public static function sanitizeSettings(array $settings): array
    {
        $out = [];
        foreach ($settings as $key => $value) {
            if (!in_array($key, self::DESIGN_KEYS, true) || !is_scalar($value)) continue;
            $value = (string) $value;
            if ($key === 'custom_css' && strlen($value) > 20000) continue;
            if ($key === 'active_theme' && !self::isBuiltIn($value)) continue;
            $out[$key] = $value;
        }
        return $out;
    }

    /**
     * Save the current design as one of "my themes" (copy of a ready
     * theme + the operator's changes). Returns the stored theme.
     */
    public static function saveCustom(string $name, string $baseTheme, array $settings, string $description = ''): array
    {
        $name = trim($name);
        if ($name === '') throw new InvalidArgumentException('نام قالب را وارد کنید.');
        if (!self::isBuiltIn($baseTheme)) throw new InvalidArgumentException('قالب پایه معتبر نیست.');
        $themes = self::customThemes();
        if (count($themes) >= self::MAX_CUSTOM_THEMES) {
            throw new InvalidArgumentException('سقف '.self::MAX_CUSTOM_THEMES.' قالب سفارشی پر شده است؛ یکی را حذف کنید.');
        }
        $clean = self::sanitizeSettings($settings);
        $clean['active_theme'] = $baseTheme;
        $theme = [
            'id' => substr(sha1($name.'|'.microtime(true).'|'.random_int(0, PHP_INT_MAX)), 0, 12),
            'name' => mb_substr($name, 0, 80),
            'base_theme' => $baseTheme,
            'description' => mb_substr(trim($description), 0, 190),
            'settings' => $clean,
            'created_at' => now()->toIso8601String(),
        ];
        $themes[] = $theme;
        Setting::set('custom_themes', json_encode($themes, JSON_UNESCAPED_UNICODE), 'theme');
        return $theme;
    }

    public static function deleteCustom(string $keyOrId): bool
    {
        $id = self::isCustomKey($keyOrId) ? substr($keyOrId, strlen(self::CUSTOM_PREFIX)) : $keyOrId;
        $themes = self::customThemes();
        $kept = array_values(array_filter($themes, fn ($t) => (string) $t['id'] !== $id));
        if (count($kept) === count($themes)) return false;
        Setting::set('custom_themes', json_encode($kept, JSON_UNESCAPED_UNICODE), 'theme');
        return true;
    }

    /** Export payload for one theme (built-in snapshot or custom theme). */
    public static function exportPayload(string $key): array
    {
        $custom = self::isCustomKey($key) ? self::findCustom($key) : null;
        return [
            'arman_theme_export' => 1,
            'name' => self::name($key),
            'base_theme' => $custom['base_theme'] ?? $key,
            'description' => $custom['description'] ?? (self::builtIn()[$key]['description'] ?? ''),
            'exported_at' => now()->toIso8601String(),
            'settings' => self::settingsFor($key),
        ];
    }

    /**
     * Import an exported payload as a new custom theme.
     * Accepts the export shape or a bare settings map.
     */
    public static function importPayload(array $payload): array
    {
        $settings = $payload['settings'] ?? $payload;
        if (!is_array($settings)) throw new InvalidArgumentException('JSON قالب معتبر نیست.');
        $base = (string) ($payload['base_theme'] ?? $settings['active_theme'] ?? 'corporate');
        if (!self::isBuiltIn($base)) $base = 'corporate';
        $name = trim((string) ($payload['name'] ?? '')) ?: 'قالب واردشده';
        return self::saveCustom($name, $base, $settings, (string) ($payload['description'] ?? ''));
    }
}
