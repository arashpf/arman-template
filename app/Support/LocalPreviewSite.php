<?php
namespace App\Support;

use App\Models\Setting;
use App\Models\Site;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * fix40: which project the builder currently has open, remembered on the
 * server so a phone on the same LAN (no admin session/cookies) previews
 * that same site.
 *
 * fix38/39 failed on the user's machine: the memory lived in cache+file
 * and was gated on app()->environment('local') — if APP_ENV is anything
 * else, or the cache/file write silently fails, the phone falls back to
 * the primary site. Now the memory is a plain settings row in the
 * database (survives optimize:clear, no env gate), and there is also a
 * signed preview link + cookie as a deterministic fallback.
 *
 * Safety: ResolveSite only honours any of this on localhost / private
 * LAN hosts, so a real customer domain is never affected.
 */
class LocalPreviewSite
{
    private const CACHE_KEY = 'arman_local_preview_site_id';
    private const SETTING_KEY = 'arman_local_preview_site_id';
    public const COOKIE = 'arman_preview_site';

    private static function file(): string
    {
        return storage_path('app/arman-local-preview-site.txt');
    }

    public static function remember(?Site $site): void
    {
        try {
            if ($site) {
                if (Schema::hasTable('settings')) {
                    Setting::query()->updateOrCreate(
                        ['key' => self::SETTING_KEY],
                        ['value' => (string) $site->id, 'group' => 'preview']
                    );
                }
                Cache::forever(self::CACHE_KEY, $site->id);
                @file_put_contents(self::file(), (string) $site->id);
            } else {
                self::forget();
            }
        } catch (Throwable) {
            // Preview memory is best-effort; never break the panel.
        }
    }

    public static function forget(): void
    {
        try {
            if (Schema::hasTable('settings')) {
                Setting::query()->where('key', self::SETTING_KEY)->delete();
            }
            Cache::forget(self::CACHE_KEY);
            if (is_file(self::file())) @unlink(self::file());
        } catch (Throwable) {
        }
    }

    public static function id(): ?int
    {
        try {
            $id = null;
            if (Schema::hasTable('settings')) {
                $id = Setting::query()->where('key', self::SETTING_KEY)->value('value');
            }
            if (!$id) $id = Cache::get(self::CACHE_KEY);
            if (!$id && is_file(self::file())) {
                $id = trim((string) @file_get_contents(self::file()));
            }
            $id = (int) $id;
            return $id > 0 ? $id : null;
        } catch (Throwable) {
            return null;
        }
    }

    /** Short signed token for the mobile preview link of one site. */
    public static function token(int $siteId): string
    {
        return substr(hash_hmac('sha256', 'arman-preview-site-'.$siteId, (string) config('app.key')), 0, 20);
    }

    public static function validToken(int $siteId, ?string $token): bool
    {
        return $siteId > 0 && is_string($token) && $token !== ''
            && hash_equals(self::token($siteId), $token);
    }

    /** Signed relative preview path to open on the phone (LAN host). */
    public static function previewPath(Site $site): string
    {
        return '/?arman_preview_site='.$site->id.'&arman_preview_key='.self::token($site->id);
    }
}
