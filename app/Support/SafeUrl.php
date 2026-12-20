<?php
namespace App\Support;

/**
 * URL safety for admin-entered links (menu items, redirects, CTA buttons).
 * v5 accepted protocol-relative "//evil.example" hrefs and arbitrary
 * redirect destinations; both are open-redirect / phishing vectors when a
 * lower-privileged editor or an imported site JSON supplies the value.
 */
class SafeUrl
{
    /**
     * A link that is safe to render in an href: local path, fragment,
     * http(s), mailto or tel. Anything else (javascript:, data:,
     * protocol-relative, control characters, backslash tricks) becomes '#'
     * or a local path.
     */
    public static function href(?string $url, string $fallback = '#'): string
    {
        $url = trim((string) $url);
        if ($url === '') return $fallback;
        if (preg_match('/[\x00-\x20\x7f\\\\]/', $url)) return $fallback;
        if (str_starts_with($url, '#')) return $url;
        if (str_starts_with($url, '/')) {
            return str_starts_with($url, '//') ? $fallback : $url;
        }
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        if (in_array($scheme, ['http', 'https', 'mailto', 'tel'], true)) return $url;
        if ($scheme === '') return '/'.ltrim($url, '/');
        return $fallback;
    }

    /**
     * Redirect destination: local path or absolute http(s) URL with a real
     * host. Returns null when the destination must not be followed.
     */
    public static function redirectDestination(?string $url): ?string
    {
        $url = trim((string) $url);
        if ($url === '' || preg_match('/[\x00-\x20\x7f\\\\]/', $url)) return null;
        if (str_starts_with($url, '/')) {
            return str_starts_with($url, '//') ? null : $url;
        }
        $parts = parse_url($url);
        if (!$parts) return null;
        $scheme = strtolower($parts['scheme'] ?? '');
        if (!in_array($scheme, ['http', 'https'], true)) return null;
        if (empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) return null;
        return $url;
    }

    public static function isLocalPath(?string $url): bool
    {
        $url = trim((string) $url);
        return str_starts_with($url, '/') && !str_starts_with($url, '//')
            && !preg_match('/[\x00-\x20\x7f\\\\]/', $url);
    }
}
