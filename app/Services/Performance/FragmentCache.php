<?php
namespace App\Services\Performance;

use Closure;

/**
 * Page-builder fragment cache (v8) on top of PublicPageCache.
 *
 * Each block fragment is cached under a precise key
 * (site + locale + page + block id + content hash) inside the group
 * "builder:page:{id}", so editing one block changes only its hash (the
 * old fragment simply expires) and invalidatePage() drops exactly one
 * page's fragments in O(1) via the group version — never the whole site.
 * Fragments containing personalised data must NOT be cached here; the
 * caller decides, this class only stores what it is given.
 */
class FragmentCache
{
    public static function group(int|string $pageId): string
    {
        return 'builder:page:'.$pageId;
    }

    public static function remember(
        int|string $pageId, string $blockId, array $blockData,
        Closure $render, ?int $ttl = null,
    ): mixed {
        $hash = substr(hash('sha256', json_encode($blockData, JSON_UNESCAPED_UNICODE) ?: ''), 0, 16);
        $path = 'fragment:page:'.$pageId.':block:'.$blockId.':'.$hash;
        return PublicPageCache::remember(
            self::group($pageId), $render, $path,
            $ttl ?? (int) config('arman.v8.performance.fragment_cache_ttl', 600));
    }

    /** Invalidate exactly one page's builder fragments. */
    public static function invalidatePage(int|string $pageId): void
    {
        PublicPageCache::invalidateGroup(self::group($pageId));
    }

    /** Invalidate several pages (e.g. after a menu/settings change). */
    public static function invalidatePages(array $pageIds): void
    {
        foreach ($pageIds as $pageId) self::invalidatePage($pageId);
    }
}
