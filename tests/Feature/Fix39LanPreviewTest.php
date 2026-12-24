<?php
namespace Tests\Feature;

use App\Http\Middleware\ResolveSite;
use ReflectionMethod;
use Tests\TestCase;

/**
 * fix39: fix38 used the non-existent FILTER_FLAG_PRIV_RANGE constant, so
 * every LAN-IP request threw an Error that ResolveSite swallowed and the
 * phone silently got the primary site. Private ranges are checked
 * manually now.
 */
class Fix39LanPreviewTest extends TestCase
{
    public function test_private_lan_hosts_are_local_preview_hosts(): void
    {
        $m = new ReflectionMethod(ResolveSite::class, 'isLocalPreviewHost');
        $m->setAccessible(true);
        $mw = new ResolveSite;
        foreach (['192.168.227.65', '192.168.1.5', '10.0.0.5', '172.16.0.9', '172.31.255.1', '127.0.0.1', 'localhost', '::1'] as $host) {
            $this->assertTrue($m->invoke($mw, $host), $host);
        }
        foreach (['mihansangshekan.com', '8.8.8.8', '172.32.0.1', '193.168.1.1', 'example.local.evil.com'] as $host) {
            $this->assertFalse($m->invoke($mw, $host), $host);
        }
    }

    public function test_resolve_site_does_not_use_undefined_filter_constant(): void
    {
        $source = file_get_contents(app_path('Http/Middleware/ResolveSite.php'));
        $this->assertStringNotContainsString('FILTER_FLAG_PRIV_RANGE', $source);
    }
}
