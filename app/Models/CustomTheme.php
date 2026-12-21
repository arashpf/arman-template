<?php
namespace App\Models;

use App\Support\Theme;
use Illuminate\Database\Eloquent\Model;

/**
 * A custom theme built in the Theme Studio (v9). It inherits views from
 * a ready base theme; colours/layouts are stored here and written into
 * the normal settings keys when the theme is applied, so the existing
 * customizer keeps working on top of it.
 */
class CustomTheme extends Model
{
    protected $fillable = [
        'site_id', 'name', 'slug', 'base_theme', 'industry', 'notes',
        'primary_color', 'secondary_color', 'accent_color', 'surface_color',
        'background_color', 'text_color',
        'header_layout', 'footer_layout', 'hero_layout',
        'radius_scale', 'spacing_scale', 'font_scale', 'card_style',
        'button_style', 'color_mode', 'custom_css',
    ];

    protected $casts = ['site_id' => 'integer'];

    public const COLOR_FIELDS = [
        'primary_color', 'secondary_color', 'accent_color',
        'surface_color', 'background_color', 'text_color',
    ];

    /** Meta array shaped like a config/themes.php entry. */
    public function toMeta(): array
    {
        $base = (array) config('themes.'.$this->base_theme, []);
        return [
            'name' => $this->name,
            'description' => $this->notes ?: ($base['description'] ?? ''),
            'primary' => $this->primary_color ?: ($base['primary'] ?? '#2563eb'),
            'secondary' => $this->secondary_color ?: ($base['secondary'] ?? '#0f172a'),
            'palette' => 'custom',
            'base_theme' => $this->base_theme,
            'custom' => true,
            'defaults' => $this->defaults(),
            'industries' => $this->industry ? [$this->industry] : ($base['industries'] ?? []),
        ];
    }

    /** Customizer defaults this theme applies (only filled values). */
    public function defaults(): array
    {
        $defaults = [];
        foreach (['header_layout', 'footer_layout', 'hero_layout', 'radius_scale',
                  'spacing_scale', 'font_scale', 'card_style', 'button_style', 'color_mode'] as $key) {
            if (filled($this->{$key})) $defaults[$key] = $this->{$key};
        }
        return $defaults;
    }

    /** Filled colour values keyed by settings key. */
    public function colors(): array
    {
        $colors = [];
        foreach (self::COLOR_FIELDS as $key) {
            if (filled($this->{$key})) $colors[$key] = $this->{$key};
        }
        return $colors;
    }

    public function isActive(): bool
    {
        try {
            return Setting::get('active_theme') === $this->slug;
        } catch (\Throwable) {
            return false;
        }
    }

    protected static function booted(): void
    {
        static::saved(fn () => Theme::flushCache());
        static::deleted(function (CustomTheme $theme): void {
            Theme::flushCache();
            // Never leave the site pointing at a deleted theme.
            try {
                if (Setting::get('active_theme') === $theme->slug) {
                    Setting::set('active_theme', Theme::isReady($theme->base_theme) ? $theme->base_theme : 'corporate', 'theme');
                }
            } catch (\Throwable) {
            }
        });
    }
}
