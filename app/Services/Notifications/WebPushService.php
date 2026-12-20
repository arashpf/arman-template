<?php
namespace App\Services\Notifications;

use App\Models\PushSubscription;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Throwable;

/**
 * Web Push (v8) — secure skeleton, documented limitation.
 *
 * What works without any new dependency: VAPID key-pair generation with
 * OpenSSL (EC prime256v1), storing the private key encrypted in settings,
 * exposing the public key to the browser, and storing/removing browser
 * push subscriptions (endpoint + keys encrypted at rest, hidden).
 *
 * What does NOT ship: payload delivery. A correct Web Push send needs
 * RFC 8291 payload encryption (ECDH + HKDF + AES-128-GCM) and RFC 8292
 * VAPID JWT signing; hand-rolling that cryptography here would be unsafe.
 * sendToUser() therefore reports the limitation instead of pretending to
 * deliver. To enable real delivery, add a maintained Web Push library
 * (e.g. minishlink/web-push) in a future version and implement the send
 * step behind this same API — subscriptions/keys collected now stay valid.
 */
class WebPushService
{
    private const PUBLIC_KEY_SETTING = 'v8_vapid_public_key';
    private const PRIVATE_KEY_SETTING = 'v8_vapid_private_key_encrypted';

    public static function enabled(): bool
    {
        return (bool) config('arman.v8.notifications.push.enabled', false)
            && Schema::hasTable('push_subscriptions');
    }

    /** Base64url VAPID public key for PushManager.subscribe(), or null. */
    public static function publicKey(): ?string
    {
        $key = Setting::get(self::PUBLIC_KEY_SETTING);
        return $key ? (string) $key : null;
    }

    /**
     * Generate (once) and store a VAPID key pair. The private key is
     * encrypted with the app key before it touches the settings table and
     * is never returned or rendered.
     */
    public static function ensureKeys(): string
    {
        if ($existing = self::publicKey()) return $existing;
        if (!function_exists('openssl_pkey_new')) {
            throw new RuntimeException('افزونه OpenSSL در PHP فعال نیست.');
        }
        $key = openssl_pkey_new([
            'curve_name' => 'prime256v1',
            'private_key_type' => OPENSSL_KEYTYPE_EC,
        ]);
        if ($key === false) throw new RuntimeException('ساخت کلید VAPID ناموفق بود.');
        $details = openssl_pkey_get_details($key);
        $x = str_pad((string) $details['ec']['x'], 32, "\0", STR_PAD_LEFT);
        $y = str_pad((string) $details['ec']['y'], 32, "\0", STR_PAD_LEFT);
        $public = self::base64UrlEncode("\x04".$x.$y); // uncompressed point
        openssl_pkey_export($key, $privatePem);
        Setting::set(self::PUBLIC_KEY_SETTING, $public, 'notifications');
        Setting::set(self::PRIVATE_KEY_SETTING, Crypt::encryptString((string) $privatePem), 'notifications');
        return $public;
    }

    /** Store a browser subscription for a user (idempotent by endpoint). */
    public static function subscribe(User $user, string $endpoint, ?string $publicKey, ?string $authSecret, ?string $userAgent = null, ?int $siteId = null): PushSubscription
    {
        if (!Schema::hasTable('push_subscriptions')) {
            throw new RuntimeException('مایگریشن نسخه ۸ اجرا نشده است.');
        }
        $endpoint = trim($endpoint);
        if (!str_starts_with($endpoint, 'https://') || mb_strlen($endpoint) > 2000) {
            throw new RuntimeException('نشانی اشتراک Push معتبر نیست.');
        }
        return PushSubscription::updateOrCreate(
            ['endpoint_hash' => hash('sha256', $endpoint)],
            [
                'site_id' => $siteId,
                'user_id' => $user->id,
                'endpoint' => $endpoint,
                'public_key' => $publicKey,
                'auth_secret' => $authSecret,
                'user_agent' => $userAgent ? mb_substr($userAgent, 0, 500) : null,
                'last_used_at' => now(),
            ]);
    }

    public static function unsubscribe(User $user, string $endpoint): int
    {
        if (!Schema::hasTable('push_subscriptions')) return 0;
        return PushSubscription::where('user_id', $user->id)
            ->where('endpoint_hash', hash('sha256', trim($endpoint)))->delete();
    }

    /**
     * Delivery is intentionally not implemented (see class docblock).
     * @return array{ok:bool,error:?string,subscriptions:int}
     */
    public static function sendToUser(User $user, string $title, string $body, ?string $url = null): array
    {
        $count = Schema::hasTable('push_subscriptions')
            ? PushSubscription::where('user_id', $user->id)->count() : 0;
        if (!self::enabled()) {
            return ['ok' => false, 'error' => 'Web Push خاموش است.', 'subscriptions' => $count];
        }
        if ($count === 0) {
            return ['ok' => false, 'error' => 'اشتراک Push برای کاربر ثبت نشده است.', 'subscriptions' => 0];
        }
        return ['ok' => false,
            'error' => 'تحویل Web Push نیازمند کتابخانه رمزنگاری Push است و در این نسخه فعال نیست (اشتراک‌ها و کلید VAPID آماده‌اند).',
            'subscriptions' => $count];
    }

    private static function base64UrlEncode(string $binary): string
    {
        return rtrim(strtr(base64_encode($binary), '+/', '-_'), '=');
    }
}
