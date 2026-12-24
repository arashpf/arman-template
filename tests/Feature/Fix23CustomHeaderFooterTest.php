<?php
namespace Tests\Feature;
use App\Filament\Pages\Customizer;
use App\Models\Setting;
use Tests\TestCase;
class Fix23CustomHeaderFooterTest extends TestCase
{
    public function test_custom_code_keys_registered(): void
    {
        $this->assertContains('header_custom_code', Customizer::KEYS);
        $this->assertContains('footer_custom_code', Customizer::KEYS);
        $this->assertArrayHasKey('header_custom_code', config('site_settings.header'));
        $this->assertArrayHasKey('footer_custom_code', config('site_settings.footer'));
        $this->assertTrue(Setting::isSecretKey('site:2:header_custom_code'));
    }
    public function test_layout_replaces_header_and_footer_and_strips_php(): void
    {
        $blade = file_get_contents(resource_path('views/front/layouts/app.blade.php'));
        $this->assertStringContainsString("settings['header_custom_code']", $blade);
        $this->assertStringContainsString("settings['footer_custom_code']", $blade);
        // v13 moved the PHP-tag stripping into CustomCode::render(); the
        // layout must route header/footer code through it, and render()
        // itself must strip every PHP open/close tag form.
        // fix-41: header code goes through renderHeader(), which itself
        // calls render() (PHP stripping) before filling the product strip.
        $this->assertStringContainsString('CustomCode::renderHeader($settings[\'header_custom_code\'])', $blade);
        $this->assertSame(' echo 1; ', \App\Support\CustomCode::renderHeader('<?php echo 1; ?>'));
        $this->assertStringContainsString('CustomCode::render($settings[\'footer_custom_code\'])', $blade);
        $this->assertSame(' echo 1; x 2 ', \App\Support\CustomCode::render('<?php echo 1; ?>x<?= 2 ?>'));
    }
}
