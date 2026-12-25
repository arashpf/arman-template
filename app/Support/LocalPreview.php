<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * fix52: builder-only local preview detection.
 *
 * True only on localhost / private-LAN hosts AND only while the builder
 * admin exists in this install. The customer zip strips
 * AdminPanelProvider (see SiteExporter), so builder-only front tools
 * such as the design zoom lock can never appear for a customer or a
 * site visitor, even if they preview their site on a local address.
 */
class LocalPreview
{
    public static function isBuilderPreview(?Request $request = null): bool
    {
        if (!class_exists(\App\Providers\Filament\AdminPanelProvider::class)) {
            return false;
        }

        return self::isLocalHost(($request ?? request())->getHost());
    }

    public static function isLocalHost(string $host): bool
    {
        $host = strtolower(trim($host, "[] \t"));
        if (in_array($host, ['localhost', '::1'], true)) {
            return true;
        }
        $long = ip2long($host);
        if ($long === false) {
            return false;
        }
        $long &= 0xFFFFFFFF;
        foreach ([['10.0.0.0', 8], ['172.16.0.0', 12], ['192.168.0.0', 16], ['127.0.0.0', 8]] as [$network, $bits]) {
            $mask = (0xFFFFFFFF << (32 - $bits)) & 0xFFFFFFFF;
            if (($long & $mask) === ((ip2long($network) & 0xFFFFFFFF) & $mask)) {
                return true;
            }
        }

        return false;
    }
}
