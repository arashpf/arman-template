<?php
namespace Tests\Feature;
use App\Filament\Pages\CustomCodes;
use App\Models\Setting;
use App\Models\Site;
use App\Support\CurrentSite;
use App\Support\CustomCode;
use App\Support\SiteExporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class Fix42HomeCustomCodeTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_code_field_registered(): void
    {
        $this->assertSame('کد صفحه اصلی (جایگزین کامل صفحه اصلی)', CustomCodes::FIELDS['home_custom_code']);
        $this->assertContains('home_custom_code', CustomCode::KEYS);
        $this->assertTrue(CustomCode::isCodeKey('site:2:home_custom_code'));
        $this->assertTrue(Setting::isSecretKey('site:2:home_custom_code'));
    }

    public function test_filled_home_code_replaces_content_keeps_header_footer(): void
    {
        Setting::set('header_custom_code', '<header>HEADER-MARKER</header>', 'custom_code');
        Setting::set('footer_custom_code', '<footer>FOOTER-MARKER</footer>', 'custom_code');
        Setting::set('home_custom_code', '<section>HOME-CODE-MARKER</section><?php echo 1; ?>', 'custom_code');

        $this->get('/')->assertOk()
            ->assertSee('HEADER-MARKER')
            ->assertSee('HOME-CODE-MARKER')
            ->assertSee('FOOTER-MARKER')
            ->assertDontSee('<?php', false);
    }

    public function test_empty_home_code_keeps_default_homepage(): void
    {
        Setting::set('home_custom_code', '', 'custom_code');
        $this->assertSame('', CustomCode::homeCode());
        $this->get('/')->assertOk();
    }

    public function test_home_code_is_per_site_and_exports_to_customer_zip_data(): void
    {
        Setting::set('home_custom_code', '<p>PRIMARY-HOME</p>', 'custom_code');
        $site = Site::create(['name' => 'میهن', 'domain' => 'mihansangshekan.com', 'is_primary' => false, 'is_active' => true]);

        CurrentSite::set($site);
        $this->assertSame('', CustomCode::homeCode()); // primary code must not leak

        Setting::set("site:{$site->id}:home_custom_code", '<p>MIHAN-HOME</p>', 'custom_code');
        $this->assertSame('<p>MIHAN-HOME</p>', CustomCode::homeCode());

        $data = SiteExporter::siteData($site, 'mihansangshekan.com');
        $this->assertSame('<p>MIHAN-HOME</p>', $data['settings']['home_custom_code']['value']);
        CurrentSite::reset();
    }
}
