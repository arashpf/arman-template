<?php
namespace App\Services\Performance;
use App\Support\CurrentSite;
use App\Support\I18n;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Versioned public-page cache (v5).
 *
 * Keys are scoped by site + locale + path (+ whitelisted query), and every
 * key embeds a per-group version counter. Invalidating a group is therefore
 * O(1) on any cache store (file/database/redis) — no tag support required:
 * bump the version and every old entry becomes unreachable (it expires by
 * TTL). Groups: "all" (everything), "site:{id}", or any caller-defined group
 * such as "products" / "articles" / "pages" / "menus" / "settings".
 *
 * This complements App\Http\Middleware\GuestPageCache (which caches whole
 * guest HTML responses); use PublicPageCache for expensive fragments/data
 * (home blocks, menu trees, sitemap payloads, product listings) and call
 * invalidateGroup() from model observers / admin actions after changes.
 * All cache failures degrade to "no cache" instead of breaking the page.
 */
class PublicPageCache
{
    public const DEFAULT_TTL = 600;
    private const PREFIX = 'arman.v5.page';
    private const VERSION_PREFIX = 'arman.v5.page.version';

    /**
     * Remember a value for the current site/locale/path.
     * $path defaults to the current request path; pass an explicit path for
     * fragments that are shared across pages (e.g. "fragment:header-menu").
     */
    public static function remember(string $group, Closure $callback, ?string $path = null, int $ttl = self::DEFAULT_TTL, ?string $locale = null, ?int $siteId = null): mixed
    {
        $key = self::key($group, $path, $locale, $siteId);
        try {
            $cached = Cache::get($key);
            if ($cached !== null) return $cached;
        } catch (Throwable) {
            return $callback();
        }
        $value = $callback();
        if ($value !== null) {
            try {
                Cache::put($key, $value, max(1, $ttl));
            } catch (Throwable) {
            }
        }
        return $value;
    }

    public static function get(string $group, ?string $path = null, ?string $locale = null, ?int $siteId = null): mixed
    {
        try {
            return Cache::get(self::key($group, $path, $locale, $siteId));
        } catch (Throwable) {
            return null;
        }
    }

    public static function put(string $group, mixed $value, ?string $path = null, int $ttl = self::DEFAULT_TTL, ?string $locale = null, ?int $siteId = null): void
    {
        try {
            Cache::put(self::key($group, $path, $locale, $siteId), $value, max(1, $ttl));
        } catch (Throwable) {
        }
    }

    public static function forget(string $group, ?string $path = null, ?string $locale = null, ?int $siteId = null): void
    {
        try {
            Cache::forget(self::key($group, $path, $locale, $siteId));
        } catch (Throwable) {
        }
    }

    /** Invalidate one group (all sites/locales/paths in it) in O(1). */
    public static function invalidateGroup(string $group): void
    {
        self::bump(self::VERSION_PREFIX.'.'.self::slug($group));
    }

    /** Invalidate several groups at once, e.g. after a settings save. */
    public static function invalidateGroups(array $groups): void
    {
        foreach ($groups as $group) {
            self::invalidateGroup((string) $group);
        }
    }

    /** Invalidate everything cached through this service. */
    public static function invalidateAll(): void
    {
        self::bump(self::VERSION_PREFIX.'.all');
    }

    /** Invalidate one site's entries across all groups. */
    public static function invalidateSite(?int $siteId = null): void
    {
        self::bump(self::VERSION_PREFIX.'.site.'.($siteId ?? CurrentSite::id() ?? 'main'));
    }

    public static function key(string $group, ?string $path = null, ?string $locale = null, ?int $siteId = null): string
    {
        $site = $siteId ?? CurrentSite::id() ?? 'main';
        $locale = I18n::normalize($locale ?? I18n::current());
        $path = $path ?? self::currentPath();
        return self::PREFIX.'.'.sha1(implode('|', [
            self::version('all'),
            self::version($group),
            self::version('site.'.$site),
            $group, $site, $locale, trim($path, '/'),
        ]));
    }

    /** Current version counters, for the performance-health dashboard. */
    public static function versions(array $groups = ['all', 'products', 'articles', 'pages', 'menus', 'settings']): array
    {
        $out = [];
        foreach ($groups as $group) {
            $out[$group] = self::version($group);
        }
        return $out;
    }

    private static function version(string $group): int
    {
        try {
            return max(1, (int) Cache::get(self::VERSION_PREFIX.'.'.self::slug($group), 1));
        } catch (Throwable) {
            return 1;
        }
    }

    private static function bump(string $key): void
    {
        try {
            // add() seeds the counter atomically when missing; increment()
            // is atomic on redis/memcached/database stores.
            if (!Cache::add($key, 2)) {
                Cache::increment($key);
            }
        } catch (Throwable) {
            try {
                Cache::forever($key, (int) Cache::get($key, 1) + 1);
            } catch (Throwable) {
            }
        }
    }

    private static function currentPath(): string
    {
        try {
            $request = request();
            if ($request instanceof Request) {
                $query = array_intersect_key($request->query(), array_flip(['lang', 'page']));
                ksort($query);
                return $request->path().($query ? '?'.http_build_query($query) : '');
            }
        } catch (Throwable) {
        }
        return '/';
    }

    private static function slug(string $group): string
    {
        return preg_replace('/[^a-z0-9_.-]+/i', '-', trim($group)) ?: 'all';
    }
}
