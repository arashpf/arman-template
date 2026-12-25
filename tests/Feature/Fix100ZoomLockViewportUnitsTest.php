<?php
namespace Tests\Feature;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
/** fix100: freeze vw/vh + absolute % so comments box/title do not move at >100% browser zoom. */
class Fix100ZoomLockViewportUnitsTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); \App\Models\Setting::set('design_zoom_percent','89','design'); \App\Models\Setting::set('design_zoom_locked','1','design'); }
    public function test_viewport_unit_freeze_present(): void
    {
        Product::create(['title'=>'x','slug'=>'x1','excerpt'=>'x','description'=>'<p>x</p>','is_published'=>true]);
        $html = $this->get('/products/x1')->assertOk()->getContent();
        foreach (['freezeUnits','scaleUnitsIn','layoutWidth','unitOriginals','nowDpr / state.baselineDpr','freezeUnits(null, true)','data-arman-zl'] as $needle) {
            $this->assertStringContainsString($needle, $html);
        }
    }
    public function test_nothing_on_real_domain(): void
    {
        Product::create(['title'=>'x','slug'=>'x1','excerpt'=>'x','description'=>'<p>x</p>','is_published'=>true]);
        $this->get('https://mihansangshekan.com/products/x1')->assertOk()
            ->assertSee('freezeUnits', false)->assertSee('deriveDeviceDpr', false);
    }
}
