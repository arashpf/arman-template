<?php
namespace App\Services\Commerce;

use App\Models\DigitalLicense;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\Security\SecurityEventService;
use App\Support\Modules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Digital licenses (v7). The plain key is returned exactly once at issue;
 * only its SHA-256 hash is stored. Activation is counted under a row lock
 * and bound to a hashed device/domain fingerprint, so re-activating the
 * same device never consumes another seat.
 */
class DigitalLicenseService
{
    /** @return array{0:DigitalLicense,1:string} license + plain key (show once) */
    public static function issue(
        ?Product $product = null,
        ?User $user = null,
        ?Order $order = null,
        int $maxActivations = 1,
        ?int $validDays = null,
    ): array {
        $plain = self::generateKey();
        $license = DigitalLicense::create([
            'site_id' => $order?->site_id ?? $product?->site_id,
            'product_id' => $product?->id,
            'order_id' => $order?->id,
            'user_id' => $user?->id ?? $order?->user_id,
            'key_hash' => hash('sha256', self::normalize($plain)),
            'key_prefix' => substr(self::normalize($plain), 0, 4),
            'status' => 'active',
            'max_activations' => max(1, $maxActivations),
            'activations_count' => 0,
            'activations' => [],
            'expires_at' => $validDays ? now()->addDays($validDays) : null,
        ]);
        Modules::hook('license.issued', $license);
        return [$license, $plain];
    }

    public static function findByKey(string $plain): ?DigitalLicense
    {
        $normalized = self::normalize($plain);
        if (strlen($normalized) < 16) return null;
        return DigitalLicense::withoutGlobalScopes()
            ->where('key_hash', hash('sha256', $normalized))->first();
    }

    /** Validate without consuming a seat. */
    public static function validate(string $plain, ?Request $request = null): ?DigitalLicense
    {
        $license = self::findByKey($plain);
        if (!$license || !$license->isUsable()) {
            SecurityEventService::record('license.validate_failed', 'warning', $request);
            return null;
        }
        return $license;
    }

    public static function activate(string $plain, string $fingerprint, ?Request $request = null): DigitalLicense
    {
        $fingerprint = trim($fingerprint);
        if ($fingerprint === '' || mb_strlen($fingerprint) > 255) {
            throw new RuntimeException('شناسه دستگاه/دامنه معتبر نیست.');
        }
        // Security events are recorded after the transaction: recording
        // inside it and then throwing would roll the event back too.
        $failureEvent = null;
        $failureContext = [];
        try {
            return DB::transaction(function () use ($plain, $fingerprint, &$failureEvent, &$failureContext): DigitalLicense {
                $license = self::findByKey($plain);
                if (!$license) {
                    $failureEvent = 'license.activate_failed';
                    throw new RuntimeException('لایسنس معتبر نیست.');
                }
                $locked = DigitalLicense::withoutGlobalScopes()->lockForUpdate()->findOrFail($license->id);
                if (!$locked->isUsable()) throw new RuntimeException('لایسنس فعال نیست یا منقضی شده است.');
                $deviceHash = hash('sha256', mb_strtolower($fingerprint));
                $activations = (array) ($locked->activations ?? []);
                foreach ($activations as $activation) {
                    if (($activation['device'] ?? null) === $deviceHash) return $locked; // same device: free
                }
                if ((int) $locked->activations_count >= (int) $locked->max_activations) {
                    $failureEvent = 'license.activation_limit';
                    $failureContext = ['license_id' => $locked->id];
                    throw new RuntimeException('سقف فعال‌سازی این لایسنس پر شده است.');
                }
                $activations[] = ['device' => $deviceHash, 'at' => now()->toIso8601String()];
                $locked->update([
                    'activations' => $activations,
                    'activations_count' => count($activations),
                ]);
                Modules::hook('license.activated', $locked);
                return $locked->refresh();
            });
        } catch (RuntimeException $e) {
            if ($failureEvent !== null) {
                SecurityEventService::record($failureEvent, 'warning', $request, $failureContext);
            }
            throw $e;
        }
    }

    public static function revoke(DigitalLicense $license): DigitalLicense
    {
        $license->update(['status' => 'revoked', 'revoked_at' => now()]);
        Modules::hook('license.revoked', $license);
        return $license->refresh();
    }

    private static function generateKey(): string
    {
        $raw = strtoupper(bin2hex(random_bytes(10))); // 20 hex chars
        return implode('-', str_split($raw, 5));
    }

    private static function normalize(string $plain): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $plain) ?? '');
    }
}
