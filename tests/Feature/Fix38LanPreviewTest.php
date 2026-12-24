<?php
namespace Tests\Feature;

use App\Http\Middleware\ResolveSite;
use ReflectionMethod;
use Tests\TestCase;

/** fix38: phone on LAN previews the project opened in the builder panel. */
class Fix38LanPreviewTest extends TestCase
{
    public function test_private_lan_hosts_are_local_preview_hosts(): void
    {
        $m = new ReflectionMethod(ResolveSite::class, 'isLocalPreviewHost');
        $m->setAccessible(true);
        $mw = new ResolveSite;
        $this->assertTrue($m->invoke($mw, '192.168.227.65'));
        $this->assertTrue($m->invoke($mw, '10.0.0.5'));
        $this->assertTrue($m->invoke($mw, '127.0.0.1'));
        $this->assertFalse($m->invoke($mw, 'mihansangshekan.com'));
        $this->assertFalse($m->invoke($mw, '8.8.8.8'));
    }
}
