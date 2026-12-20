<?php
namespace App\Services\Experiments;

use App\Models\FeatureFlag;
use App\Models\User;
use App\Support\CurrentSite;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Feature flags (v8) with gradual rollout.
 *
 * Assignment is a stable hash bucket: sha256(flag key + subject) mod 100,
 * so the same user/site always lands in the same bucket and raising the
 * rollout percent only ever adds subjects. Explicit site/user allowlists
 * win over the percentage. Unknown flags are off (safe default).
 */
class FeatureFlagService
{
    public static function enabled(): bool
    {
        return (bool) config('arman.v8.experiments.enabled', false);
    }

    /** Stable bucket 0..99 for a subject under a flag/experiment key. */
    public static function bucket(string $key, string $subject): int
    {
        return (int) (hexdec(substr(hash('sha256', $key.'|'.$subject), 0, 8)) % 100);
    }

    public static function isEnabled(string $key, ?User $user = null, ?int $siteId = null): bool
    {
        if (!self::enabled() || !Schema::hasTable('feature_flags')) return false;
        try {
            $siteId ??= CurrentSite::id();
            $flag = FeatureFlag::withoutGlobalScopes()->where('key', $key)
                ->where(fn ($q) => $siteId
                    ? $q->where('site_id', $siteId)->orWhereNull('site_id')
                    : $q->whereNull('site_id'))
                ->orderByRaw('site_id is null')->first();
        } catch (Throwable) {
            return false;
        }
        if (!$flag || !$flag->is_enabled) return false;
        if ($siteId !== null && in_array($siteId, array_map('intval', (array) $flag->site_ids), true)) {
            return true;
        }
        if ($user && in_array((int) $user->id, array_map('intval', (array) $flag->user_ids), true)) {
            return true;
        }
        $rollout = max(0, min(100, (int) $flag->rollout_percent));
        if ($rollout <= 0) return false;
        if ($rollout >= 100) return true;
        $subject = $user ? 'user:'.$user->id : 'site:'.($siteId ?? 'main');
        return self::bucket($key, $subject) < $rollout;
    }

    /** Create/update a flag (panel + tests). */
    public static function set(
        string $key, bool $enabled, int $rolloutPercent = 0,
        ?int $siteId = null, array $siteIds = [], array $userIds = [], ?string $name = null,
    ): FeatureFlag {
        return FeatureFlag::withoutGlobalScopes()->updateOrCreate(
            ['site_id' => $siteId, 'key' => $key],
            ['name' => $name, 'is_enabled' => $enabled,
                'rollout_percent' => max(0, min(100, $rolloutPercent)),
                'site_ids' => array_values(array_map('intval', $siteIds)),
                'user_ids' => array_values(array_map('intval', $userIds))]);
    }
}
