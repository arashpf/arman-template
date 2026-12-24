<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Throwable;
class Setting extends Model
{
    protected $fillable = ['key','value','group'];
    /** Settings encrypted at rest; never render their plain value in forms. */
    public const ENCRYPTED_KEYS = ['zibal_merchant', 'commerce_offline_account_info'];
    /**
     * Keys whose values must never be exported, logged or rendered back,
     * including already-encrypted blobs (AI key) and raw-code settings.
     */
    public const SECRET_KEYS = [
        'zibal_merchant', 'commerce_offline_account_info', 'ai_api_key_encrypted',
        'custom_css', 'head_scripts', 'footer_scripts', 'header_custom_code', 'footer_custom_code', 'home_custom_code',
        'general_custom_code','brand_custom_code','theme_custom_code','commerce_custom_code',
        'global_custom_css','global_custom_js','head_custom_code','body_end_custom_code',
        'products_list_custom_code','articles_list_custom_code','cart_custom_code','checkout_custom_code','contact_custom_code',
    ];
    public static function isSecretKey(string $key): bool
    {
        return in_array(self::baseKey($key), self::SECRET_KEYS, true)
            || in_array(self::baseKey($key), self::ENCRYPTED_KEYS, true);
    }
    private const CACHE_TTL = 3600;
    private static bool $resolvingMultisite = false;
    public static function get(string $key, mixed $default = null): mixed
    {
        // Customizer live preview: an admin draft in the session wins when
        // the preview flag is present. Never applies to encrypted secrets.
        if (!in_array(self::baseKey($key), self::ENCRYPTED_KEYS, true)) {
            try {
                if (request()?->boolean('arman_preview') && auth()->user()?->isAdmin()) {
                    // fix-10: draft derived from ?arman_preview_theme=...
                    // (per-card live preview) or the customizer session.
                    $draft = \App\Support\Theme::previewSettings();
                    if (array_key_exists($key, $draft)) return $draft[$key];
                }
            } catch (Throwable) {}
        }
        // Multisite override: a row keyed "site:{id}:{key}" wins over the
        // global value, so the unique index on settings.key stays intact.
        $siteId = \App\Support\CurrentSite::id();
        if ($siteId && !self::$resolvingMultisite && !str_starts_with($key, 'site:')) {
            self::$resolvingMultisite = true;
            try {
                if (\App\Support\Modules::enabled('multisite')) {
                    // v12: an explicit '0'/'' override (toggle off) must win
                    // over the global value, not fall back to it.
                    $row = static::where('key', "site:{$siteId}:{$key}")->first();
                    if ($row) return $row->value ?? '0';
                }
            } finally {
                self::$resolvingMultisite = false;
            }
        }
        $value = cache()->remember("setting.{$key}", self::CACHE_TTL, function () use ($key) {
            return static::where('key', $key)->value('value');
        });
        if ($value === null || $value === '') return $default;
        if (in_array(self::baseKey($key), self::ENCRYPTED_KEYS, true)) {
            try { return Crypt::decryptString($value); }
            catch (Throwable) { return $value; } // legacy plain value, re-encrypted on next save
        }
        return $value;
    }
    public static function set(string $key, mixed $value, string $group = 'general'): void
    {
        if (in_array(self::baseKey($key), self::ENCRYPTED_KEYS, true) && filled($value)) {
            $value = Crypt::encryptString((string) $value);
        }
        static::updateOrCreate(['key'=>$key], ['value'=>$value,'group'=>$group]);
        cache()->forget("setting.{$key}");
    }
    private static function baseKey(string $key): string
    {
        return str_starts_with($key, 'site:') ? substr($key, strrpos($key, ':') + 1) : $key;
    }
    public static function hasEncryptedValue(string $key): bool
    {
        return filled(static::where('key', $key)->value('value'));
    }
    public static function allGrouped(): array
    {
        // v6: secret values are redacted; this helper must be safe to
        // dump into a panel page, export or log line.
        return static::all()->map(function (Setting $s): array {
            $row = $s->toArray();
            if (self::isSecretKey((string) $s->key)) $row['value'] = $s->value ? '••••••••' : $s->value;
            return $row;
        })->groupBy('group')->toArray();
    }
    protected static function booted(): void
    {
        static::saved(function (Setting $s): void {
            cache()->forget("setting.{$s->key}");
            \App\Http\Middleware\GuestPageCache::invalidate();
        });
        static::deleted(fn (Setting $s) => cache()->forget("setting.{$s->key}"));
    }
}
