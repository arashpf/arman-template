<?php
namespace App\Support;
use App\Models\Setting;
use Illuminate\Support\Facades\Schema;
use Throwable;
class Design
{
    public static function settings(): array
    {
        $values = [];
        try {
            if (!Schema::hasTable('settings')) return $values;
            foreach (config('site_settings', []) as $fields) {
                foreach (array_keys($fields) as $key) {
                    if (!in_array($key, Setting::ENCRYPTED_KEYS, true)) $values[$key] = Setting::get($key);
                }
            }
        } catch (Throwable) {}
        return $values;
    }
    public static function variables(?array $settings = null): array
    {
        $settings ??= self::settings();
        $paletteKey = $settings['color_palette'] ?? 'blue';
        $palette = config("themes.palettes.{$paletteKey}", config('themes.palettes.blue', []));
        $theme = Theme::meta();
        // v9: an active custom theme's own colours win over the palette
        // (except during an admin preview draft, where the draft rules).
        $customColors = [];
        if (!Theme::previewing()) {
            $customTheme = Theme::custom(Theme::active());
            if ($customTheme) $customColors = $customTheme->colors();
        }
        $pick = function (string $key, string $paletteKeyName, string $fallback) use ($settings, $palette): string {
            $custom = $settings[$key] ?? null;
            if (($settings['color_palette'] ?? null) === 'custom' && self::isColor($custom)) return $custom;
            if (self::isColor($palette[$paletteKeyName] ?? null)) return $palette[$paletteKeyName];
            return self::isColor($custom) ? $custom : $fallback;
        };
        $dark = ($settings['color_mode'] ?? 'light') === 'dark' || $paletteKey === 'dark';
        $custom = fn (string $key, string $fallback): string =>
            self::isColor($customColors[$key] ?? null) ? $customColors[$key] : $fallback;
        return [
            '--primary' => $custom('primary_color', $pick('primary_color','primary',$theme['primary'] ?? '#2563eb')),
            '--secondary' => $custom('secondary_color', $pick('secondary_color','secondary',$theme['secondary'] ?? '#0f172a')),
            '--accent' => $custom('accent_color', $pick('accent_color','accent','#38bdf8')),
            '--surface' => $custom('surface_color', $dark ? '#111827' : $pick('surface_color','surface','#ffffff')),
            '--background' => $custom('background_color', $dark ? '#030712' : $pick('background_color','background','#f8fafc')),
            '--text' => $custom('text_color', $dark ? '#e5e7eb' : $pick('text_color','text','#1f2937')),
            '--content-width' => ['normal'=>'80rem','wide'=>'96rem','narrow'=>'56rem','full'=>'100%'][$settings['content_width'] ?? 'normal'] ?? '80rem',
            '--radius' => ['sharp'=>'0.25rem','normal'=>'0.75rem','rounded'=>'1.25rem','pill'=>'999px'][$settings['radius_scale'] ?? 'normal'] ?? '0.75rem',
            '--section-space' => ['compact'=>'2.5rem','normal'=>'4rem','airy'=>'6rem'][$settings['spacing_scale'] ?? 'normal'] ?? '4rem',
            '--font-scale' => ['compact'=>'15px','normal'=>'16px','large'=>'18px'][$settings['font_scale'] ?? 'normal'] ?? '16px',
            '--logo-height' => max(24, min(96, (int) ($settings['logo_height'] ?? 40))).'px',
        ];
    }
    public static function cssVariables(?array $settings = null): string
    {
        $out = '';
        foreach (self::variables($settings) as $key => $value) $out .= $key.':'.$value.';';
        return $out;
    }
    public static function isColor(mixed $value): bool
    {
        return is_string($value) && preg_match('/^#[0-9a-fA-F]{6}$/', $value) === 1;
    }
    public static function footerColumns(?array $settings = null): array
    {
        $settings ??= self::settings();
        $raw = $settings['footer_columns'] ?? null;
        $decoded = is_array($raw) ? $raw : json_decode((string) $raw, true);
        if (!is_array($decoded) || $decoded === []) {
            return [
                ['title'=>'درباره ما','type'=>'text','text'=>$settings['footer_text'] ?? $settings['meta_description'] ?? ''],
                ['title'=>'دسترسی سریع','type'=>'menu','menu'=>'footer'],
                ['title'=>'تماس','type'=>'contact'],
            ];
        }
        return array_values(array_filter($decoded, fn ($c) => is_array($c) && filled($c['type'] ?? null)));
    }
}
