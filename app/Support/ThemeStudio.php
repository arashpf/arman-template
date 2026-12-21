<?php
namespace App\Support;

use App\Models\CustomTheme;
use App\Models\Setting;
use InvalidArgumentException;

/**
 * Theme Studio engine (v9): validation, clone, apply, preview and
 * JSON export/import for custom themes. Import is data-only — every
 * field is whitelisted and re-validated, CSS goes through CssSanitizer,
 * and nothing imported is ever executed.
 */
class ThemeStudio
{
    /** Layout option whitelists (mirror config/site_settings.php). */
    public const OPTIONS = [
        'header_layout' => ['default', 'centered', 'minimal', 'industrial', 'shop', 'transparent'],
        'footer_layout' => ['columns', 'simple', 'industrial', 'minimal'],
        'hero_layout' => ['centered', 'split', 'full', 'minimal'],
        'radius_scale' => ['sharp', 'normal', 'rounded', 'pill'],
        'spacing_scale' => ['compact', 'normal', 'airy'],
        'font_scale' => ['compact', 'normal', 'large'],
        'card_style' => ['shadow', 'bordered', 'soft', 'flat'],
        'button_style' => ['sharp', 'rounded', 'pill', 'outline'],
        'color_mode' => ['light', 'dark', 'auto'],
    ];

    public const RESERVED_SLUGS = ['palettes', 'front', 'admin', 'custom', 'default'];

    public static function slugIsValid(?string $slug): bool
    {
        return is_string($slug)
            && preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $slug) === 1
            && strlen($slug) <= 60
            && !in_array($slug, self::RESERVED_SLUGS, true)
            && !Theme::isReady($slug);
    }

    /** Free slug: appends -2, -3, ... until unused. */
    public static function uniqueSlug(string $slug): string
    {
        $base = $slug;
        $i = 2;
        while (CustomTheme::where('slug', $slug)->exists() || !self::slugIsValid($slug)) {
            $slug = $base.'-'.$i++;
            if ($i > 200) throw new InvalidArgumentException('نامک آزاد پیدا نشد.');
        }
        return $slug;
    }

    /**
     * Validate + normalise raw theme data (form or imported JSON).
     * @throws InvalidArgumentException with a Persian message
     */
    public static function validate(array $data, ?int $ignoreId = null): array
    {
        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 120) {
            throw new InvalidArgumentException('نام قالب لازم است (حداکثر ۱۲۰ نویسه).');
        }
        $slug = strtolower(trim((string) ($data['slug'] ?? '')));
        if (!self::slugIsValid($slug)) {
            throw new InvalidArgumentException('نامک قالب معتبر نیست؛ فقط حروف کوچک انگلیسی، عدد و خط تیره (و نباید نام یک قالب آماده باشد).');
        }
        $taken = CustomTheme::where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists();
        if ($taken) throw new InvalidArgumentException('این نامک قبلاً برای یک قالب سفارشی استفاده شده است.');

        $base = (string) ($data['base_theme'] ?? 'corporate');
        if (!Theme::isReady($base)) {
            throw new InvalidArgumentException('قالب پایه باید یکی از قالب‌های آماده باشد.');
        }

        $clean = [
            'name' => $name,
            'slug' => $slug,
            'base_theme' => $base,
            'industry' => filled($data['industry'] ?? null) ? mb_substr(trim((string) $data['industry']), 0, 60) : null,
            'notes' => filled($data['notes'] ?? null) ? mb_substr(trim((string) $data['notes']), 0, 500) : null,
        ];
        foreach (CustomTheme::COLOR_FIELDS as $field) {
            $value = $data[$field] ?? null;
            if (blank($value)) { $clean[$field] = null; continue; }
            if (!Design::isColor($value)) {
                throw new InvalidArgumentException('رنگ «'.$field.'» معتبر نیست؛ قالب درست: #2563eb');
            }
            $clean[$field] = strtolower($value);
        }
        foreach (self::OPTIONS as $field => $allowed) {
            $value = $data[$field] ?? null;
            if (blank($value)) { $clean[$field] = null; continue; }
            if (!in_array($value, $allowed, true)) {
                throw new InvalidArgumentException('مقدار «'.$field.'» مجاز نیست.');
            }
            $clean[$field] = $value;
        }
        $css = (string) ($data['custom_css'] ?? '');
        if (strlen($css) > 20000) {
            throw new InvalidArgumentException('CSS سفارشی بیش از حد طولانی است (حداکثر ۲۰KB).');
        }
        $clean['custom_css'] = $css === '' ? null : CssSanitizer::clean($css);
        return $clean;
    }

    public static function create(array $data): CustomTheme
    {
        $theme = CustomTheme::create(self::validate($data));
        ActivityLogger::log('theme_studio.created', $theme, 'قالب سفارشی «'.$theme->name.'» ساخته شد');
        return $theme;
    }

    public static function update(CustomTheme $theme, array $data): CustomTheme
    {
        $theme->fill(self::validate($data, $theme->id))->save();
        ActivityLogger::log('theme_studio.updated', $theme, 'قالب سفارشی «'.$theme->name.'» ویرایش شد');
        return $theme;
    }

    /** Clone a ready theme into an editable custom theme. */
    public static function cloneReady(string $readySlug, ?string $name = null): CustomTheme
    {
        if (!Theme::isReady($readySlug)) {
            throw new InvalidArgumentException('قالب آماده انتخاب‌شده وجود ندارد.');
        }
        $meta = (array) config('themes.'.$readySlug, []);
        $palette = (array) config('themes.palettes.'.($meta['palette'] ?? 'blue'), []);
        $data = [
            'name' => $name ?: (($meta['name'] ?? $readySlug).' (نسخه من)'),
            'slug' => self::uniqueSlug($readySlug.'-custom'),
            'base_theme' => $readySlug,
            'industry' => $meta['industries'][0] ?? null,
            'notes' => $meta['description'] ?? null,
            'primary_color' => $palette['primary'] ?? ($meta['primary'] ?? null),
            'secondary_color' => $palette['secondary'] ?? ($meta['secondary'] ?? null),
            'accent_color' => $palette['accent'] ?? null,
            'surface_color' => $palette['surface'] ?? null,
            'background_color' => $palette['background'] ?? null,
            'text_color' => $palette['text'] ?? null,
        ];
        foreach ((array) ($meta['defaults'] ?? []) as $key => $value) {
            if (isset(self::OPTIONS[$key])) $data[$key] = $value;
        }
        return self::create($data);
    }

    public static function cloneCustom(CustomTheme $theme, ?string $name = null): CustomTheme
    {
        $data = $theme->only(array_merge(
            ['base_theme', 'industry', 'notes', 'custom_css'],
            CustomTheme::COLOR_FIELDS,
            array_keys(self::OPTIONS)
        ));
        $data['name'] = $name ?: ($theme->name.' (کپی)');
        $data['slug'] = self::uniqueSlug($theme->slug.'-copy');
        return self::create($data);
    }

    /**
     * Settings a theme writes when applied / previewed. Ready themes
     * write their palette + defaults; custom themes write palette
     * 'custom' + their own colours so Design variables follow them.
     */
    public static function settingsFor(string $slug): array
    {
        if (Theme::isReady($slug)) {
            $meta = (array) config('themes.'.$slug, []);
            $settings = ['active_theme' => $slug];
            if (!empty($meta['palette'])) $settings['color_palette'] = $meta['palette'];
            // fix-7 merge: applying a ready theme also applies its colours.
            if (Design::isColor($meta['primary'] ?? null)) $settings['primary_color'] = $meta['primary'];
            if (Design::isColor($meta['secondary'] ?? null)) $settings['secondary_color'] = $meta['secondary'];
            foreach ((array) ($meta['defaults'] ?? []) as $key => $value) {
                $settings[$key] = $value;
            }
            return $settings;
        }
        $theme = Theme::custom($slug);
        if (!$theme) throw new InvalidArgumentException('قالب انتخاب‌شده وجود ندارد.');
        $settings = ['active_theme' => $theme->slug, 'color_palette' => 'custom'];
        foreach ($theme->colors() as $key => $value) $settings[$key] = $value;
        foreach ($theme->defaults() as $key => $value) $settings[$key] = $value;
        if (filled($theme->custom_css)) {
            $settings['custom_css'] = CssSanitizer::clean($theme->custom_css);
        }
        return $settings;
    }

    /** Apply a ready/custom theme to the site (or a site: prefix). */
    public static function apply(string $slug, string $prefix = ''): array
    {
        $settings = self::settingsFor($slug);
        foreach ($settings as $key => $value) {
            Setting::set($prefix.$key, $value, 'theme');
        }
        ActivityLogger::log('theme_studio.applied', null, 'قالب «'.(Theme::meta($slug)['name'] ?? $slug).'» فعال شد');
        return $settings;
    }

    /**
     * Start an admin-only live preview: draft settings + theme slug in
     * the session, homepage URL with the preview flag. Writes nothing.
     */
    public static function startPreview(string $slug): string
    {
        $settings = self::settingsFor($slug);
        session([
            'arman_preview_theme' => $slug,
            'arman_preview_settings' => $settings,
        ]);
        return url('/?arman_preview=1');
    }

    /** Portable JSON payload for one custom theme (no secrets in it). */
    public static function exportArray(CustomTheme $theme): array
    {
        return [
            'arman_custom_theme' => 1,
            'core_version' => config('arman.version', '9.0.0'),
            'exported_at' => now()->toIso8601String(),
            'theme' => $theme->only(array_merge(
                ['name', 'slug', 'base_theme', 'industry', 'notes', 'custom_css'],
                CustomTheme::COLOR_FIELDS,
                array_keys(self::OPTIONS)
            )),
        ];
    }

    /** Import a theme JSON payload as a NEW custom theme. */
    public static function importJson(string $json): CustomTheme
    {
        if (strlen($json) > 102400) {
            throw new InvalidArgumentException('فایل JSON بیش از حد بزرگ است (حداکثر ۱۰۰KB).');
        }
        $decoded = json_decode($json, true);
        $data = is_array($decoded) ? ($decoded['theme'] ?? $decoded) : null;
        if (!is_array($data) || empty($data['name'])) {
            throw new InvalidArgumentException('JSON قالب معتبر نیست.');
        }
        // Only whitelisted fields survive; slug collisions get a suffix
        // instead of overwriting an existing theme.
        $allowed = array_merge(
            ['name', 'slug', 'base_theme', 'industry', 'notes', 'custom_css'],
            CustomTheme::COLOR_FIELDS,
            array_keys(self::OPTIONS)
        );
        $data = array_intersect_key($data, array_flip($allowed));
        $slug = strtolower(trim((string) ($data['slug'] ?? '')));
        if (!self::slugIsValid($slug)) $slug = 'imported-theme';
        $data['slug'] = self::uniqueSlug($slug);
        if (!Theme::isReady($data['base_theme'] ?? null)) $data['base_theme'] = 'corporate';
        return self::create($data);
    }
}
