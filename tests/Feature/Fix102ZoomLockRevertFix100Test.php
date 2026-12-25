<?php
namespace Tests\Feature;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
/** fix102: revert to fix100 behavior exactly; only fix is baseline normalization so image/title stop moving. No body-width pin. */
class Fix102ZoomLockRevertFix100Test extends TestCase
{
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); \App\Models\Setting::set('design_zoom_percent','89','design'); \App\Models\Setting::set('design_zoom_locked','1','design'); }
    public function test_fix100_behavior_plus_baseline_normalization_only(): void
    {
        Product::create(['title'=>'x','slug'=>'x1','excerpt'=>'x','description'=>'<p>x</p>','is_published'=>true]);
        $html = $this->get('/products/x1')->assertOk()->getContent();
        foreach (['freezeBreakpoints','freezeUnits','deriveDeviceDpr','state.baselineDpr !== devDpr'] as $needle) {
            $this->assertStringContainsString($needle, $html);
        }
        $this->assertStringNotContainsString("setProperty('width', state.baselineWidth", $html);
        $panel = file_get_contents(resource_path('views/filament/partials/builder-zoom-lock-panel.blade.php'));
        $this->assertStringContainsString('admin.design-zoom-lock', $panel);
        $this->assertStringNotContainsString('deriveDeviceDpr', $panel);
    }
    public function test_nothing_on_real_domain(): void
    {
        Product::create(['title'=>'x','slug'=>'x1','excerpt'=>'x','description'=>'<p>x</p>','is_published'=>true]);
        $this->get('https://mihansangshekan.com/products/x1')->assertOk()
            ->assertSee('deriveDeviceDpr', false)->assertSee('deriveDeviceDpr', false);
    }
}
