<?php
namespace Tests\Feature;
use App\Filament\Pages\CustomCodes;
use App\Filament\Pages\Customizer;
use App\Models\Setting;
use App\Support\CustomCode;
use Tests\TestCase;
class V13CustomCodeTest extends TestCase
{
    public function test_php_tags_stripped_never_executed(): void
    {
        $this->assertSame(' echo 1;  <b>x</b>', CustomCode::render('<?php echo 1; ?> <b>x</b>'));
        $this->assertSame('', CustomCode::render('  '));
    }
    public function test_every_customizer_section_has_code_field(): void
    {
        foreach (['general_custom_code','theme_custom_code','header_custom_code','footer_custom_code','commerce_custom_code'] as $key) {
            $this->assertContains($key, Customizer::KEYS);
            $this->assertTrue(Setting::isSecretKey('site:2:'.$key));
        }
        // fix-33 removed brand_custom_code from the customizer brand
        // section (one logo only); the slot itself still exists in the
        // central Custom Codes page and stays secret + rendered.
        $this->assertNotContains('brand_custom_code', Customizer::KEYS);
        $this->assertArrayHasKey('brand_custom_code', CustomCodes::FIELDS);
        $this->assertTrue(Setting::isSecretKey('site:2:brand_custom_code'));
        foreach (['global_custom_css','global_custom_js','head_custom_code','body_end_custom_code'] as $key) {
            $this->assertArrayHasKey($key, CustomCodes::FIELDS);
            $this->assertArrayHasKey($key, config('site_settings.operations'));
        }
    }
    public function test_layout_and_record_views_render_custom_code(): void
    {
        $layout = file_get_contents(resource_path('views/front/layouts/app.blade.php'));
        foreach (['general_custom_code','global_custom_css','head_custom_code','body_end_custom_code'] as $key) {
            $this->assertStringContainsString($key, $layout);
        }
        foreach (['front/home.blade.php','front/pages/show.blade.php','front/products/show.blade.php','front/articles/show.blade.php'] as $view) {
            $this->assertStringContainsString('CustomCode::render', file_get_contents(resource_path('views/'.$view)));
        }
        $this->assertFileExists(database_path('migrations/2026_12_29_000001_v13_custom_code.php'));
    }
}
