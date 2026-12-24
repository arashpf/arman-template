<?php
namespace App\Services\Security;

/**
 * SSRF guard for every outbound HTTP call Arman makes (v6).
 *
 * v5 only refused literal private IPs / localhost names for webhooks, and
 * the AI base URL + update repository were not checked at all, so a
 * hostname resolving to 169.254.169.254 or 10.0.0.5 (DNS rebinding /
 * internal service) would still be called, and redirects were followed
 * by the HTTP client default.
 *
 * Rules enforced here:
 *  - scheme http/https only (https-only where the caller asks),
 *  - no embedded credentials, no fragment, standard ports unless the
 *    caller/config explicitly allows custom ports,
 *  - optional host allowlist (exact or "*.example.com"),
 *  - literal IPs must be public (private, loopback, link-local, CGNAT,
 *    documentation, multicast and reserved ranges are refused),
 *  - hostnames are resolved (A + AAAA) and refused when ANY answer is
 *    non-public; unresolvable hosts are refused when require_dns is on,
 *  - redirects: callers must disable automatic redirects
 *    (Http::withoutRedirecting()) and validate each hop with
 *    redirectAllowed() — https downgrade and cross-host hops to
 *    non-allowlisted hosts are refused.
 *
 * Residual risk (documented, not hidden): between the DNS check here and
 * the actual connect, a hostile DNS server could rebind. curlResolve()
 * returns CURLOPT_RESOLVE entries pinning the validated IPs so callers
 * using Laravel's Http client can close that window:
 *   Http::withOptions(['curl' => [CURLOPT_RESOLVE => $guard['curl_resolve']]])
 *       ->withoutRedirecting()->post(...)
 */
class OutboundUrlGuard
{
    /**
     * @param array{
     *   https_only?:bool, allowed_hosts?:string[], allow_private?:bool,
     *   allow_custom_ports?:bool, require_dns?:bool,
     *   resolver?:callable(string):string[]
     * } $options
     * @return array{ok:bool,reason:?string,host:?string,port:?int,ips:string[],curl_resolve:string[]}
     */
    public static function validate(string $url, array $options = []): array
    {
        $fail = fn (string $reason) => [
            'ok' => false, 'reason' => $reason, 'host' => null,
            'port' => null, 'ips' => [], 'curl_resolve' => [],
        ];

        $url = trim($url);
        if ($url === '' || preg_match('/[\x00-\x20\x7f]/', $url)) return $fail('نشانی خالی یا حاوی نویسه نامعتبر است.');
        $parts = parse_url($url);
        if (!$parts || empty($parts['host'])) return $fail('نشانی معتبر نیست.');

        $scheme = strtolower($parts['scheme'] ?? '');
        $httpsOnly = (bool) ($options['https_only'] ?? false);
        if ($httpsOnly ? $scheme !== 'https' : !in_array($scheme, ['http', 'https'], true)) {
            return $fail($httpsOnly ? 'فقط نشانی https مجاز است.' : 'فقط نشانی http/https مجاز است.');
        }
        if (isset($parts['user']) || isset($parts['pass'])) return $fail('نشانی نباید نام کاربری/رمز داشته باشد.');
        if (isset($parts['fragment'])) return $fail('نشانی نباید fragment داشته باشد.');

        $host = strtolower(trim((string) $parts['host'], '[]'));
        $host = rtrim($host, '.');
        if (function_exists('idn_to_ascii') && preg_match('/[^\x00-\x7f]/', $host)) {
            $ascii = idn_to_ascii($host, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46);
            if ($ascii === false) return $fail('دامنه معتبر نیست.');
            $host = strtolower($ascii);
        }
        // Underscores are invalid in public hostnames and a classic
        // parser-confusion trick; literal IPs never contain them.
        if ($host === '' || (str_contains($host, '_') && !filter_var($host, FILTER_VALIDATE_IP))) {
            return $fail('دامنه معتبر نیست.');
        }

        $defaultPort = $scheme === 'https' ? 443 : 80;
        $port = isset($parts['port']) ? (int) $parts['port'] : $defaultPort;
        $allowCustomPorts = (bool) ($options['allow_custom_ports']
            ?? config('arman.security.outbound.allow_custom_ports', false));
        if ($port !== $defaultPort && !$allowCustomPorts) {
            return $fail('پورت غیراستاندارد برای درخواست خروجی مجاز نیست.');
        }
        if ($port < 1 || $port > 65535) return $fail('پورت نامعتبر است.');

        $allowedHosts = array_values(array_filter(array_map(
            fn ($h) => strtolower(trim((string) $h)),
            (array) ($options['allowed_hosts'] ?? [])
        )));
        if ($allowedHosts !== [] && !self::hostMatchesAllowlist($host, $allowedHosts)) {
            return $fail('این دامنه در فهرست مجاز نیست: '.$host);
        }

        $allowPrivate = (bool) ($options['allow_private']
            ?? config('arman.security.outbound.allow_private', false));
        if ($allowPrivate) {
            return ['ok' => true, 'reason' => null, 'host' => $host, 'port' => $port,
                'ips' => [], 'curl_resolve' => []];
        }

        if ($host === 'localhost' || str_ends_with($host, '.localhost')
            || str_ends_with($host, '.local') || str_ends_with($host, '.internal')
            || str_ends_with($host, '.home') || str_ends_with($host, '.lan')
            || !str_contains($host, '.') && !filter_var($host, FILTER_VALIDATE_IP)) {
            return $fail('نام میزبان داخلی/محلی مجاز نیست.');
        }

        // Literal IP: must be a public address.
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            if (!self::isPublicIp($host)) return $fail('نشانی IP خصوصی/رزرو مجاز نیست.');
            return ['ok' => true, 'reason' => null, 'host' => $host, 'port' => $port,
                'ips' => [$host], 'curl_resolve' => []];
        }

        // Hostname: every DNS answer must be public.
        // A resolver may be injected via config for tests only (see
        // Tests\TestCase); production config leaves it null = real DNS.
        $resolver = $options['resolver']
            ?? config('arman.security.outbound.resolver');
        $ips = is_callable($resolver) ? (array) $resolver($host) : self::resolve($host);
        $ips = array_values(array_unique(array_filter($ips, fn ($ip) => filter_var($ip, FILTER_VALIDATE_IP))));
        if ($ips === []) {
            if ((bool) ($options['require_dns'] ?? true)) {
                return $fail('دامنه قابل حل (DNS) نیست یا پاسخ معتبر ندارد.');
            }
            return ['ok' => true, 'reason' => null, 'host' => $host, 'port' => $port,
                'ips' => [], 'curl_resolve' => []];
        }
        foreach ($ips as $ip) {
            if (!self::isPublicIp($ip)) {
                return $fail('دامنه به نشانی داخلی/خصوصی حل می‌شود و مسدود شد.');
            }
        }

        return [
            'ok' => true, 'reason' => null, 'host' => $host, 'port' => $port,
            'ips' => $ips,
            'curl_resolve' => array_map(fn ($ip) => "{$host}:{$port}:{$ip}", $ips),
        ];
    }

    public static function allowed(string $url, array $options = []): bool
    {
        return self::validate($url, $options)['ok'];
    }

    /** Webhook endpoints: http allowed (legacy), private only via the v5 switch. */
    public static function webhook(string $url): array
    {
        return self::validate($url, [
            'allowed_hosts' => (array) config('arman.security.outbound.webhook_allowed_hosts', []),
            'allow_private' => (bool) config('arman.security.outbound.webhook_allow_private', false)
                || (bool) config('arman.security.outbound.allow_private', false),
            // A webhook host that does not resolve right now will fail at
            // send time anyway; do not hard-fail queueing on transient DNS.
            'require_dns' => false,
        ]);
    }

    /** AI provider base URL: https only + host allowlist (config). */
    public static function aiEndpoint(string $url): array
    {
        return self::validate($url, [
            'https_only' => true,
            'allowed_hosts' => (array) config('arman.security.outbound.ai_allowed_hosts', ['api.openai.com']),
        ]);
    }

    /** Update checker: fixed GitHub API host, repository slug validated. */
    public static function updateRepository(?string $repo): bool
    {
        return is_string($repo)
            && preg_match('#^[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+$#', $repo) === 1
            && !str_contains($repo, '..');
    }

    /**
     * Validate one redirect hop. Same-host https->https (or http->https)
     * is fine; downgrade to http and hops to other hosts need an
     * allowlist entry and a full validate() pass.
     */
    public static function redirectAllowed(string $fromUrl, string $location, array $options = []): bool
    {
        $from = parse_url($fromUrl);
        if (!$from || empty($from['host'])) return false;
        // Relative Location resolves against the original host.
        if (str_starts_with($location, '/') && !str_starts_with($location, '//')) return true;
        $to = parse_url($location);
        if (!$to || empty($to['host'])) return false;
        $fromScheme = strtolower($from['scheme'] ?? 'https');
        $toScheme = strtolower($to['scheme'] ?? '');
        if ($fromScheme === 'https' && $toScheme !== 'https') return false;
        if (strcasecmp((string) $from['host'], (string) $to['host']) === 0) {
            return self::allowed($location, $options + ['require_dns' => false]);
        }
        $allowedHosts = (array) ($options['allowed_hosts'] ?? []);
        if ($allowedHosts === []) return false;
        return self::allowed($location, $options);
    }

    public static function hostMatchesAllowlist(string $host, array $allowedHosts): bool
    {
        foreach ($allowedHosts as $pattern) {
            $pattern = strtolower(trim((string) $pattern));
            if ($pattern === '') continue;
            if (str_starts_with($pattern, '*.')) {
                $suffix = substr($pattern, 1); // ".example.com"
                if (str_ends_with($host, $suffix) && $host !== substr($suffix, 1)) return true;
            } elseif ($host === $pattern) {
                return true;
            }
        }
        return false;
    }

    /** Public = not private, loopback, link-local, CGNAT, doc, multicast, reserved. */
    public static function isPublicIp(string $ip): bool
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $long = ip2long($ip);
            $blocked = [
                ['0.0.0.0', 8], ['10.0.0.0', 8], ['100.64.0.0', 10],
                ['127.0.0.0', 8], ['169.254.0.0', 16], ['172.16.0.0', 12],
                ['192.0.0.0', 24], ['192.0.2.0', 24], ['192.88.99.0', 24],
                ['192.168.0.0', 16], ['198.18.0.0', 15], ['198.51.100.0', 24],
                ['203.0.113.0', 24], ['224.0.0.0', 4], ['240.0.0.0', 4],
            ];
            foreach ($blocked as [$network, $bits]) {
                $mask = $bits === 0 ? 0 : (~0 << (32 - $bits));
                if (($long & $mask) === (ip2long($network) & $mask)) return false;
            }
            return true;
        }
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            $packed = inet_pton(AF_INET6, $ip);
            if ($packed === false) return false;
            // ::1 loopback, :: unspecified, fe80::/10 link-local,
            // fc00::/7 unique-local, ff00::/8 multicast, 2001:db8::/32 doc.
            if ($packed === inet_pton(AF_INET6, '::1') || $packed === inet_pton(AF_INET6, '::')) return false;
            $first = ord($packed[0]);
            $second = ord($packed[1]);
            if ($first === 0xfe && ($second & 0xc0) === 0x80) return false;
            if (($first & 0xfe) === 0xfc) return false;
            if ($first === 0xff) return false;
            if ($first === 0x20 && $second === 0x01 && ord($packed[2]) === 0x0d && ord($packed[3]) === 0xb8) return false;
            // IPv4-mapped ::ffff:a.b.c.d — judge by the embedded IPv4.
            if (substr($packed, 0, 12) === "\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\xff\xff") {
                return self::isPublicIp(inet_ntop(AF_INET, substr($packed, 12)));
            }
            return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
        }
        return false;
    }

    /** @return string[] A + AAAA answers (empty when DNS fails) */
    public static function resolve(string $host): array
    {
        $ips = [];
        try {
            $records = @dns_get_record($host, DNS_A + DNS_AAAA) ?: [];
            foreach ($records as $record) {
                if (!empty($record['ip'])) $ips[] = $record['ip'];
                if (!empty($record['ipv6'])) $ips[] = $record['ipv6'];
            }
        } catch (\Throwable) {
        }
        if ($ips === []) {
            $byName = @gethostbynamel($host);
            if (is_array($byName)) $ips = $byName;
        }
        return array_values(array_unique($ips));
    }
}
