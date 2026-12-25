<?php
namespace Tests\Feature;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
/** fix95: fix94 superseded — zoom lock reverted to pre-fix86. */
class Fix94ZoomLockOriginalWidthTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); \App\Models\Setting::set('design_zoom_percent','89','design'); \App\Models\Setting::set('design_zoom_locked','1','design'); }
    public function test_reverted_to_pre_fix86(): void
    {
        Product::create(['title'=>'سنگ شکن BNSA','slug'=>'sang-shekan-bnsa','excerpt'=>'x','description'=>'<p>x</p>','is_published'=>true]);
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString('var zoom = (state.percent / 100) * (state.baselineDpr / nowDpr);', $html);
        $this->assertStringNotContainsString('data-arman-zl-compensate style', $html);
    }
    public function test_nothing_on_real_domain(): void
    {
        Product::create(['title'=>'سنگ شکن BNSA','slug'=>'sang-shekan-bnsa','excerpt'=>'x','description'=>'<p>x</p>','is_published'=>true]);
        $this->get('https://mihansangshekan.com/products/sang-shekan-bnsa')->assertOk()
            ->assertSee('deriveDeviceDpr', false)->assertDontSee('arman-zl-badge', false);
    }
}
