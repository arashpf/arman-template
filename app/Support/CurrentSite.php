<?php
namespace App\Support;
use App\Models\Site;
class CurrentSite
{
    private static ?Site $site = null;
    private static bool $resolved = false;
    public static function set(?Site $site): void { self::$site = $site; self::$resolved = true; }
    public static function get(): ?Site { return self::$site; }
    public static function id(): ?int { return self::$site?->id; }
    public static function resolved(): bool { return self::$resolved; }
    public static function reset(): void { self::$site = null; self::$resolved = false; }

    // ---- v5 additions (existing API above is unchanged) ----

    /** Per-site role of $user on the current site (null = no access/no site). */
    public static function userRole(?\App\Models\User $user): ?string
    {
        return $user && self::$site ? $user->siteRole(self::$site) : null;
    }

    public static function userCanAccess(?\App\Models\User $user, string ...$roles): bool
    {
        return $user !== null && self::$site !== null && $user->canAccessSite(self::$site, ...$roles);
    }

    /**
     * Query scope helper: restrict a query on a model with site_id to the
     * current site. No-op when no site is resolved (single-site installs),
     * matching BelongsToSite's "null site_id = primary site" convention only
     * when $includeUnassigned is true.
     */
    public static function scopeQuery(\Illuminate\Database\Eloquent\Builder $query, bool $includeUnassigned = false): \Illuminate\Database\Eloquent\Builder
    {
        if (!self::$site) return $query;
        return $query->where(function ($q) use ($includeUnassigned): void {
            $q->where('site_id', self::$site->id);
            if ($includeUnassigned) $q->orWhereNull('site_id');
        });
    }
}
