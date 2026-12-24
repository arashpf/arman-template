<?php
namespace Tests\Feature;

use App\Models\Site;
use App\Support\SiteExporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

/** fix28: setting a domain held by a duplicate site must not leak raw SQL. */
class Fix28DuplicateDomainTest extends TestCase
{
    use RefreshDatabase;

    public function test_duplicate_same_site_domain_is_transferred_without_error(): void
    {
        $duplicate = Site::create(['name' => 'میهن سنگ شکن', 'domain' => 'mihansangshekan.com', 'is_primary' => false, 'is_active' => true]);
        $site = Site::create(['name' => 'میهن سنگ‌شکن', 'domain' => null, 'is_primary' => false, 'is_active' => true]);

        $result = SiteExporter::applyDomain($site, 'mihansangshekan.com');

        $this->assertSame('mihansangshekan.com', $site->fresh()->domain);
        $this->assertNull($duplicate->fresh()->domain);
        $this->assertNotEmpty($result['warning']);
    }

    public function test_domain_of_another_site_gives_clear_persian_message(): void
    {
        Site::create(['name' => 'سایت دیگر', 'domain' => 'mihansangshekan.com', 'is_primary' => false, 'is_active' => true]);
        $site = Site::create(['name' => 'میهن سنگ‌شکن', 'domain' => null, 'is_primary' => false, 'is_active' => true]);

        try {
            SiteExporter::applyDomain($site, 'mihansangshekan.com');
            $this->fail('Expected InvalidArgumentException');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('سایت دیگر', $e->getMessage());
            $this->assertStringNotContainsString('SQLSTATE', $e->getMessage());
        }
        $this->assertNull($site->fresh()->domain);
    }
}
