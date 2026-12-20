<?php
namespace App\Support;
use Illuminate\Database\Eloquent\Model;
/**
 * Minimal fa/en core i18n. Persian is the default locale and lives in the
 * base columns; English overrides live in the `translations` JSON column.
 * No locale-prefixed routes: locale comes from session / ?lang= (SetLocale
 * middleware), so every existing URL keeps working.
 */
class I18n
{
    public const LOCALES = ['fa', 'en'];
    public const DEFAULT_LOCALE = 'fa';
    public const LABELS = ['fa' => 'فارسی', 'en' => 'English'];

    public static function normalize(?string $locale): string
    {
        $locale = strtolower(trim((string) $locale));
        $locale = substr($locale, 0, 2);
        return in_array($locale, self::LOCALES, true) ? $locale : self::DEFAULT_LOCALE;
    }

    public static function isSupported(?string $locale): bool
    {
        return in_array(strtolower(trim((string) $locale)), self::LOCALES, true);
    }

    public static function current(): string
    {
        try {
            return self::normalize(app()->getLocale());
        } catch (\Throwable) {
            return self::DEFAULT_LOCALE;
        }
    }

    public static function dir(?string $locale = null): string
    {
        return self::normalize($locale ?? self::current()) === 'fa' ? 'rtl' : 'ltr';
    }

    /**
     * Translated attribute of any model with a `translations` JSON column
     * (Page/Article/ContentEntry via HasTranslations, Product directly).
     * Falls back to the base column when no translation exists.
     */
    public static function translated(Model $model, string $field, ?string $locale = null): mixed
    {
        $locale = self::normalize($locale ?? self::current());
        if ($locale !== self::DEFAULT_LOCALE) {
            $translations = $model->getAttribute('translations');
            if (is_string($translations)) $translations = json_decode($translations, true);
            $value = is_array($translations) ? data_get($translations, "{$locale}.{$field}") : null;
            if (filled($value)) return $value;
        }
        return $model->getAttribute($field);
    }

    /** URL of $url in $locale (adds/replaces ?lang=, fa stays clean). */
    public static function urlFor(string $url, string $locale): string
    {
        $locale = self::normalize($locale);
        $parts = parse_url($url) ?: [];
        parse_str($parts['query'] ?? '', $query);
        unset($query['lang']);
        if ($locale !== self::DEFAULT_LOCALE) $query['lang'] = $locale;
        $base = ($parts['scheme'] ?? null ? $parts['scheme'].'://' : '')
            .($parts['host'] ?? '')
            .(isset($parts['port']) ? ':'.$parts['port'] : '')
            .($parts['path'] ?? '/');
        return $base.($query ? '?'.http_build_query($query) : '');
    }

    /**
     * hreflang alternates: ['fa' => url, 'en' => url?lang=en, 'x-default' => url]
     * @param string[] $locales locales that actually have a translation
     */
    public static function hreflangUrls(string $url, array $locales = self::LOCALES): array
    {
        $urls = [];
        foreach (self::LOCALES as $locale) {
            if (in_array($locale, $locales, true)) $urls[$locale] = self::urlFor($url, $locale);
        }
        $urls['x-default'] = self::urlFor($url, self::DEFAULT_LOCALE);
        return $urls;
    }

    /** <link rel="alternate" hreflang="..."> tags for a layout <head>. */
    public static function hreflangTags(string $url, array $locales = self::LOCALES): string
    {
        $tags = [];
        foreach (self::hreflangUrls($url, $locales) as $locale => $href) {
            $tags[] = '<link rel="alternate" hreflang="'.e($locale).'" href="'.e($href).'">';
        }
        return implode("\n", $tags);
    }
}
