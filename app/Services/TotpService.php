<?php
namespace App\Services;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Throwable;
/**
 * RFC 6238 TOTP (Google Authenticator compatible) in plain PHP — no package.
 * The secret and recovery-code hashes are stored encrypted on the user row
 * (users.two_factor_* columns from the v4 migration). User model itself is
 * not modified; everything goes through forceFill/attributes here.
 *
 * Lockout guard: two-factor only becomes active after confirm() with a
 * valid code, and EnsureTwoFactor never challenges a user whose secret is
 * missing/unconfirmed — an admin cannot lock themselves out by half-enabling.
 */
class TotpService
{
    public const DIGITS = 6;
    public const PERIOD = 30;

    public static function generateSecret(int $bytes = 20): string
    {
        return self::base32Encode(random_bytes($bytes));
    }

    public static function provisioningUri(string $secret, string $account, ?string $issuer = null): string
    {
        $issuer = $issuer ?: (string) config('app.name', 'Arman');
        return 'otpauth://totp/'.rawurlencode($issuer.':'.$account)
            .'?secret='.$secret.'&issuer='.rawurlencode($issuer)
            .'&algorithm=SHA1&digits='.self::DIGITS.'&period='.self::PERIOD;
    }

    public static function codeAt(string $secret, ?int $timestamp = null): string
    {
        $counter = intdiv($timestamp ?? time(), self::PERIOD);
        // 64-bit big-endian counter (pack('J') is machine byte order — avoid).
        $binary = pack('N2', intdiv($counter, 4294967296), $counter % 4294967296);
        $hash = hash_hmac('sha1', $binary, self::base32Decode($secret), true);
        $offset = ord($hash[19]) & 0x0f;
        $code = ((ord($hash[$offset]) & 0x7f) << 24)
            | (ord($hash[$offset + 1]) << 16)
            | (ord($hash[$offset + 2]) << 8)
            | ord($hash[$offset + 3]);
        return str_pad((string) ($code % (10 ** self::DIGITS)), self::DIGITS, '0', STR_PAD_LEFT);
    }

    /** Verify with ±1 period window for clock drift. */
    public static function verify(string $secret, ?string $code, ?int $timestamp = null, int $window = 1): bool
    {
        $code = preg_replace('/\D/', '', (string) $code);
        if (strlen($code) !== self::DIGITS || $secret === '') return false;
        $now = $timestamp ?? time();
        for ($i = -$window; $i <= $window; $i++) {
            if (hash_equals(self::codeAt($secret, $now + $i * self::PERIOD), $code)) return true;
        }
        return false;
    }

    // ---- User lifecycle ----

    public static function isEnabled(?User $user): bool
    {
        return $user !== null
            && Schema::hasColumn('users', 'two_factor_confirmed_at')
            && !empty($user->getAttribute('two_factor_confirmed_at'))
            && self::secretFor($user) !== null;
    }

    public static function secretFor(User $user): ?string
    {
        $stored = $user->getAttribute('two_factor_secret');
        if (!$stored) return null;
        try {
            return Crypt::decryptString($stored);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Start enrolment: stores a pending (unconfirmed) secret and returns it
     * with the otpauth URI to show once. Does not enable 2FA yet.
     * @return array{secret:string,uri:string}
     */
    public static function beginEnrolment(User $user): array
    {
        $secret = self::generateSecret();
        $user->forceFill([
            'two_factor_secret' => Crypt::encryptString($secret),
            'two_factor_confirmed_at' => null,
        ])->save();
        return ['secret' => $secret, 'uri' => self::provisioningUri($secret, $user->email)];
    }

    /** Confirm enrolment with a code from the authenticator app. */
    public static function confirm(User $user, ?string $code): bool
    {
        $secret = self::secretFor($user);
        if (!$secret || !self::verify($secret, $code)) return false;
        $user->forceFill(['two_factor_confirmed_at' => now()])->save();
        return true;
    }

    public static function disable(User $user): void
    {
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();
    }

    public static function verifyForUser(User $user, ?string $code): bool
    {
        $secret = self::secretFor($user);
        return $secret !== null && self::verify($secret, $code);
    }

    /**
     * Generate fresh recovery codes; plaintext is returned once, only
     * hashes (encrypted) are stored.
     * @return string[]
     */
    public static function generateRecoveryCodes(User $user, int $count = 8): array
    {
        $codes = [];
        for ($i = 0; $i < $count; $i++) {
            $codes[] = strtoupper(bin2hex(random_bytes(4)).'-'.bin2hex(random_bytes(4)));
        }
        $hashes = array_map(fn ($c) => Hash::make($c), $codes);
        $user->forceFill([
            'two_factor_recovery_codes' => Crypt::encryptString(json_encode($hashes)),
        ])->save();
        return $codes;
    }

    /** Consume a recovery code (single use). */
    public static function verifyRecoveryCode(User $user, ?string $code): bool
    {
        $code = strtoupper(trim((string) $code));
        $stored = $user->getAttribute('two_factor_recovery_codes');
        if ($code === '' || !$stored) return false;
        try {
            $hashes = json_decode(Crypt::decryptString($stored), true) ?: [];
        } catch (Throwable) {
            return false;
        }
        foreach ($hashes as $index => $hash) {
            if (Hash::check($code, $hash)) {
                unset($hashes[$index]);
                $user->forceFill([
                    'two_factor_recovery_codes' => Crypt::encryptString(json_encode(array_values($hashes))),
                ])->save();
                return true;
            }
        }
        return false;
    }

    // ---- Base32 (RFC 4648, no padding) ----

    public static function base32Encode(string $data): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $bits = 0; $value = 0; $output = '';
        foreach (str_split($data) as $char) {
            $value = ($value << 8) | ord($char);
            $bits += 8;
            while ($bits >= 5) {
                $output .= $alphabet[($value >> ($bits - 5)) & 31];
                $bits -= 5;
            }
        }
        if ($bits > 0) $output .= $alphabet[($value << (5 - $bits)) & 31];
        return $output;
    }

    public static function base32Decode(string $data): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $data = strtoupper(preg_replace('/[^A-Z2-7]/', '', $data));
        $bits = 0; $value = 0; $output = '';
        foreach (str_split($data) as $char) {
            $value = ($value << 5) | strpos($alphabet, $char);
            $bits += 5;
            if ($bits >= 8) {
                $output .= chr(($value >> ($bits - 8)) & 255);
                $bits -= 8;
            }
        }
        return $output;
    }
}
