<?php
namespace App\Services;
use App\Services\Security\OutboundUrlGuard;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;
class UpdateChecker
{
    public static function currentVersion(): string { return (string) config('arman.version', '0.0.0'); }
    /** Latest GitHub release tag, cached; null on any failure (fail-safe). */
    public static function latestVersion(bool $fresh = false): ?string
    {
        $fetch = function (): ?string {
            try {
                $repo = config('arman.update_repository');
                if (!OutboundUrlGuard::updateRepository(is_string($repo) ? $repo : null)) return null;
                $guard = OutboundUrlGuard::validate('https://api.github.com/repos/'.$repo.'/releases/latest', [
                    'https_only' => true, 'allowed_hosts' => ['api.github.com'],
                ]);
                if (!($guard['ok'] ?? false)) return null;
                $response = Http::timeout(8)->acceptJson()->withoutRedirecting()
                    ->withOptions(['curl' => [CURLOPT_RESOLVE => $guard['curl_resolve'] ?? []]])
                    ->get("https://api.github.com/repos/{$repo}/releases/latest");
                if (!$response->successful()) return null;
                $tag = $response->json('tag_name');
                return $tag ? ltrim((string) $tag, 'v') : null;
            } catch (Throwable) { return null; }
        };
        if ($fresh) Cache::forget('arman.latest_version');
        return Cache::remember('arman.latest_version', now()->addHours(6), $fetch);
    }
    public static function updateAvailable(): ?bool
    {
        $latest = self::latestVersion();
        if ($latest === null) return null;
        return version_compare($latest, self::currentVersion(), '>');
    }
}
