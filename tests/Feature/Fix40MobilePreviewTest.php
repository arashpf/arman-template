<?php
namespace Tests\Feature;

use App\Support\ClientDelivery;
use App\Support\LocalPreviewSite;
use Tests\TestCase;

/**
 * fix40: phone LAN preview still showed the primary site after fix39.
 * Memory is now DB-backed with no APP_ENV gate, plus a signed preview
 * link + cookie honoured only on localhost/private hosts.
 */
class Fix40MobilePreviewTest extends TestCase
{
    public function test_signed_preview_token_validates_only_for_its_site(): void
    {
        $token = LocalPreviewSite::token(7);
        $this->assertTrue(LocalPreviewSite::validToken(7, $token));
        $this->assertFalse(LocalPreviewSite::validToken(8, $token));
        $this->assertFalse(LocalPreviewSite::validToken(7, 'wrong'));
        $this->assertFalse(LocalPreviewSite::validToken(7, null));
    }

    public function test_preview_memory_has_no_environment_gate(): void
    {
        $source = file_get_contents(app_path('Support/LocalPreviewSite.php'));
        // Strip comments first: the docblock legitimately mentions the old
        // environment('local') gate that fix-40 removed from the code.
        $code = preg_replace('#/\*.*?\*/#s', '', $source);
        $code = preg_replace('#^\s*//.*$#m', '', $code);
        $this->assertStringNotContainsString("environment('local')", $code);
        $this->assertStringContainsString('arman_local_preview_site_id', $source);
    }

    public function test_resolve_site_honours_signed_link_and_cookie_on_lan_only(): void
    {
        $source = file_get_contents(app_path('Http/Middleware/ResolveSite.php'));
        $this->assertStringContainsString('arman_preview_site', $source);
        $this->assertStringContainsString('LocalPreviewSite::COOKIE', $source);
        $this->assertStringContainsString('isLocalPreviewHost', $source);
    }

    public function test_preview_state_never_exports_to_customer(): void
    {
        $this->assertTrue(ClientDelivery::isSecretExportKey('arman_local_preview_site_id'));
    }
}
