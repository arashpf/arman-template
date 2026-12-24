<?php
namespace Tests\Feature;

use App\Models\Media;
use App\Models\Site;
use App\Models\User;
use App\Support\SiteExporter;
use Filament\Panel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** v14: relative media, limited client panel, domain set + site zip data. */
class V14ClientPanelExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_media_url_is_relative(): void
    {
        $media = new Media(['disk' => 'public', 'path' => 'media/2026/12/logo.png']);
        $this->assertSame('/storage/media/2026/12/logo.png', $media->url);
        $this->assertSame('/storage/media/a.jpg',
            Media::relativeUrl('http://127.0.0.1:8000/storage/media/a.jpg'));
    }

    public function test_domain_normalize_and_link_rewrite(): void
    {
        $this->assertSame('mihansangshekan.com',
            SiteExporter::normalizeDomain('https://mihansangshekan.com/'));
        $html = '<img src="http://127.0.0.1:8000/storage/media/x.png"><a href="http://localhost:8000/products">p</a>';
        $out = SiteExporter::rewriteLinks($html, 'mihansangshekan.com');
        $this->assertStringContainsString('src="/storage/media/x.png"', $out);
        $this->assertStringContainsString('href="https://mihansangshekan.com/products"', $out);
    }

    public function test_client_role_only_enters_customer_panel(): void
    {
        $site = Site::create(['name' => 'میهن', 'domain' => 'mihansangshekan.com', 'is_primary' => false, 'is_active' => true]);
        $client = User::create(['name' => 'مشتری', 'email' => 'c@example.com', 'password' => 'password123', 'role' => 'customer']);
        $client->sites()->attach($site->id, ['role' => 'client']);
        $this->assertTrue($client->isClientOnly());
        $this->assertTrue($client->canAccessPanel(Panel::make()->id('customer')));
        $this->assertFalse($client->canAccessPanel(Panel::make()->id('admin')));
    }

    public function test_site_data_excludes_other_sites_and_secrets(): void
    {
        $mine = Site::create(['name' => 'میهن', 'domain' => 'old.example.com', 'is_primary' => false, 'is_active' => true]);
        $other = Site::create(['name' => 'دیگر', 'domain' => 'other.example.com', 'is_primary' => false, 'is_active' => true]);
        \App\Models\Setting::set("site:{$mine->id}:site_name", 'میهن سنگ‌شکن');
        \App\Models\Setting::set("site:{$other->id}:site_name", 'سایت دیگر');
        \App\Models\Setting::set("site:{$mine->id}:zibal_merchant", 'secret-merchant');
        \App\Models\Page::create(['title' => 'صفحه من', 'slug' => 'mine', 'site_id' => $mine->id, 'is_published' => true]);
        \App\Models\Page::create(['title' => 'صفحه دیگر', 'slug' => 'other', 'site_id' => $other->id, 'is_published' => true]);

        $data = SiteExporter::siteData($mine, 'mihansangshekan.com');
        $this->assertSame('میهن سنگ‌شکن', $data['settings']['site_name']['value']);
        $this->assertArrayNotHasKey('zibal_merchant', $data['settings']);
        $slugs = array_column($data['tables']['pages'] ?? [], 'slug');
        $this->assertContains('mine', $slugs);
        $this->assertNotContains('other', $slugs);
    }

    public function test_apply_domain_updates_site_and_links(): void
    {
        $site = Site::create(['name' => 'میهن', 'domain' => null, 'is_primary' => false, 'is_active' => true]);
        \App\Models\Setting::set("site:{$site->id}:header_custom_code",
            '<img src="http://127.0.0.1:8000/storage/media/logo.png">');
        $result = SiteExporter::applyDomain($site, 'mihansangshekan.com');
        $this->assertSame('mihansangshekan.com', $site->fresh()->domain);
        $this->assertSame(1, $result['settings']);
        $this->assertStringContainsString('/storage/media/logo.png',
            (string) \App\Models\Setting::where('key', "site:{$site->id}:header_custom_code")->value('value'));
    }
}
