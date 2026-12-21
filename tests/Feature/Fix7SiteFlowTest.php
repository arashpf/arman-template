<?php
namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Services\ProfileApplier;
use App\Support\ClientSiteWizard;
use App\Support\Operations\SafeLogReader;
use App\Support\ThemeLibrary;
use Database\Seeders\CmsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * fix-7: site-building flow — SafeLogReader regex, theme cards/library,
 * custom ("my") themes, wizard theme application.
 */
class Fix7SiteFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SettingsSeeder::class);
        $this->seed(CmsSeeder::class);
    }

    public function test_safe_log_reader_redacts_without_regex_error(): void
    {
        $out = SafeLogReader::redact(
            'boom password=abc123 token: xyz mail a@b.com 09123456789 '
            .'C:\xampp\htdocs\app\file.php /var/www/html/index.php Bearer abc.def-1'
        );
        $this->assertStringNotContainsString('abc123', $out);
        $this->assertStringNotContainsString('a@b.com', $out);
        $this->assertStringNotContainsString('09123456789', $out);
        $this->assertStringNotContainsString('xampp', $out);
        $this->assertStringNotContainsString('/var/www', $out);
        $this->assertStringNotContainsString('abc.def-1', $out);
        // SQL bindings dump is cut off entirely.
        $this->assertSame('err (SQL: …)', SafeLogReader::redact('err (SQL: select * from users)'));
        // Recent-errors reader must not throw on a missing/empty log dir.
        $this->assertIsArray(SafeLogReader::recentErrors(5));
    }

    public function test_builtin_theme_settings_include_palette_colours_and_layout(): void
    {
        $settings = ThemeLibrary::settingsFor('industrial');
        $this->assertSame('industrial', $settings['active_theme']);
        $this->assertSame('industrial', $settings['color_palette']);
        $this->assertSame('#ea580c', $settings['primary_color']);
        $this->assertSame('industrial', $settings['header_layout']);
        $this->assertTrue(ThemeLibrary::exists('medical'));
        $this->assertFalse(ThemeLibrary::exists('no-such-theme'));
    }

    public function test_operator_can_save_apply_export_and_delete_own_theme(): void
    {
        $theme = ThemeLibrary::saveCustom('قالب صنعتی من', 'industrial', [
            'primary_color' => '#123456',
            'header_layout' => 'industrial',
            'font_family' => 'vazirmatn',
            // Brand identity must not leak into a reusable theme.
            'site_name' => 'مشتری قبلی',
            'site_logo' => '5',
            'evil_key' => 'x',
        ]);
        $this->assertArrayNotHasKey('site_name', $theme['settings']);
        $this->assertArrayNotHasKey('evil_key', $theme['settings']);

        $key = 'custom:'.$theme['id'];
        $this->assertTrue(ThemeLibrary::exists($key));
        $this->assertArrayHasKey($key, ThemeLibrary::options());
        $applied = ThemeLibrary::settingsFor($key);
        $this->assertSame('industrial', $applied['active_theme']);
        $this->assertSame('#123456', $applied['primary_color']);

        $payload = ThemeLibrary::exportPayload($key);
        $this->assertSame('قالب صنعتی من', $payload['name']);
        $imported = ThemeLibrary::importPayload($payload);
        $this->assertSame('#123456', $imported['settings']['primary_color']);
        $this->assertCount(2, ThemeLibrary::customThemes());

        $this->assertTrue(ThemeLibrary::deleteCustom($key));
        $this->assertFalse(ThemeLibrary::exists($key));
    }

    public function test_wizard_applies_chosen_theme_design_not_just_its_name(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        ClientSiteWizard::apply([
            'profile' => 'industrial',
            'theme' => 'medical',
            'palette' => 'clinic',
            'site_name' => 'کلینیک نمونه',
            'create_pages' => true,
            'create_menu' => true,
        ], $admin);
        $this->assertSame('medical', Setting::get('active_theme'));
        $this->assertSame('clinic', Setting::get('color_palette'));
        // Layout defaults of the medical theme were applied too.
        $this->assertSame('rounded', Setting::get('radius_scale'));
        $this->assertSame('#0d9488', Setting::get('primary_color'));
    }

    public function test_wizard_accepts_custom_theme(): void
    {
        $theme = ThemeLibrary::saveCustom('قالب فروشگاهی من', 'modern-shop', [
            'primary_color' => '#abcdef',
            'color_palette' => 'boutique',
            'header_layout' => 'shop',
        ]);
        $admin = User::factory()->create(['is_admin' => true]);
        ClientSiteWizard::apply([
            'profile' => 'shop',
            'theme' => 'custom:'.$theme['id'],
            'palette' => 'emerald',
            'site_name' => 'فروشگاه نمونه',
            'create_pages' => false,
            'create_menu' => false,
        ], $admin);
        $this->assertSame('modern-shop', Setting::get('active_theme'));
        $this->assertSame('#abcdef', Setting::get('primary_color'));
        $this->assertSame('boutique', Setting::get('color_palette'));
    }

    public function test_profile_uses_dedicated_theme_with_defaults(): void
    {
        ProfileApplier::apply('industrial', false);
        $this->assertSame('industrial', Setting::get('active_theme'));
        $this->assertSame('industrial', Setting::get('header_layout'));
        ProfileApplier::apply('medical', false);
        $this->assertSame('medical', Setting::get('active_theme'));
    }
}
