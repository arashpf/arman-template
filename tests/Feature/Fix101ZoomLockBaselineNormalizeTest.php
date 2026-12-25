<?php
namespace Tests\Feature;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
/** fix101: baseline normalized to device DPR at 100% browser zoom; a baseline captured at 67% (baseDPR 0.667, baseW 2040) self-heals so image/title stop moving. */
class Fix101ZoomLockBaselineNormalizeTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); \App\Models\Setting::set('design_zoom_percent','89','design'); \App\Models\Setting::set('design_zoom_locked','1','design'); }
    public function test_baseline_normalization_present(): void
    {
        Product::create(['title'=>'x','slug'=>'x1','excerpt'=>'x','description'=>'<p>x</p>','is_published'=>true]);
        $html = $this->get('/products/x1')->assertOk()->getContent();
        foreach (['deriveDeviceDpr','CHROME_LEVELS','DEVICE_CANDIDATES','arman_design_zoom_device_dpr','state.baselineDpr !== devDpr','freezeBreakpoints','freezeUnits'] as $needle) {
            $this->assertStringContainsString($needle, $html);
        }
        $panel = file_get_contents(resource_path('views/filament/partials/builder-zoom-lock-panel.blade.php'));
        // fix102: panel reverted to fix100 (baseline null, front normalizes)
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
