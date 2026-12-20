<?php
namespace App\Support;
use Illuminate\Http\Request;

/**
 * URL-prefix localization helpers (v5): fa lives at /path, en at /en/path.
 * Complements I18n (which uses ?lang=); use this for prefix-based links,
 * the language switcher and hreflang tags. Query string is preserved,
 * the legacy ?lang= parameter is dropped.
 */
class LocalizedUrl
{
    /** Locale implied by a path: 'en' for /en..., otherwise 'fa'. */
    public static function localeOfPath(string $path): string
    {
        $path = '/'.ltrim($path, '/');
        return $path === '/en' || str_starts_with($path, '/en/') ? 'en' : I18n::DEFAULT_LOCALE;
    }

    /** Strip the /en prefix, returning the canonical fa path. */
    public static function stripPrefix(string $path): string
    {
        $path = '/'.ltrim($path, '/');
        if ($path === '/en') return '/';
        return str_starts_with($path, '/en/') ? substr($path, 3) : $path;
    }

    /** Same URL in $locale (absolute URL or path in, same form out). */
    public static function forLocale(string $url, string $locale): string
    {
        $locale = I18n::normalize($locale);
        $parts = parse_url($url) ?: [];
        $path = self::stripPrefix($parts['path'] ?? '/');
        if ($locale === 'en') $path = '/en'.($path === '/' ? '' : $path);
        parse_str($parts['query'] ?? '', $query);
        unset($query['lang']);
        $base = ($parts['scheme'] ?? null ? $parts['scheme'].'://' : '')
            .($parts['host'] ?? '')
            .(isset($parts['port']) ? ':'.$parts['port'] : '')
            .$path;
        return $base.($query ? '?'.http_build_query($query) : '');
    }

    /** URL of the current request in $locale, preserving path + query. */
    public static function current(string $locale, ?Request $request = null): string
    {
        $request ??= request();
        return self::forLocale($request->fullUrl(), $locale);
    }

    public static function currentLocale(?Request $request = null): string
    {
        $request ??= request();
        return self::localeOfPath($request->path() === '/' ? '/' : '/'.$request->path());
    }

    /**
     * hreflang alternates for a URL: ['fa'=>..., 'en'=>..., 'x-default'=>fa].
     * @param string[] $locales locales that actually have a translation
     */
    public static function hreflangUrls(?string $url = null, array $locales = I18n::LOCALES): array
    {
        $url ??= request()->fullUrl();
        $urls = [];
        foreach (I18n::LOCALES as $locale) {
            if (in_array($locale, $locales, true)) $urls[$locale] = self::forLocale($url, $locale);
        }
        $urls['x-default'] = self::forLocale($url, I18n::DEFAULT_LOCALE);
        return $urls;
    }

    /** <link rel="alternate" hreflang="..."> tags for a layout <head>. */
    public static function hreflangTags(?string $url = null, array $locales = I18n::LOCALES): string
    {
        $tags = [];
        foreach (self::hreflangUrls($url, $locales) as $locale => $href) {
            $tags[] = '<link rel="alternate" hreflang="'.e($locale).'" href="'.e($href).'">';
        }
        return implode("\n", $tags);
    }
}
