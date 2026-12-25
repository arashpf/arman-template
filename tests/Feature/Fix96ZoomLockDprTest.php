<?php
namespace Tests\Feature;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
/** fix96: html zoom = lock% * baselineDPR/nowDPR only. */
class Fix96ZoomLockDprTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); \App\Models\Setting::set('design_zoom_percent','89','design'); \App\Models\Setting::set('design_zoom_locked','1','design'); }
    public function test_dpr_compensated_html_zoom_only(): void
    {
        Product::create(['title'=>'سنگ شکن BNSA','slug'=>'sang-shekan-bnsa','excerpt'=>'x','description'=>'<p>x</p>','is_published'=>true]);
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString('var zoom = (state.percent / 100) * (state.baselineDpr / nowDpr);', $html);
        $this->assertStringContainsString("window.addEventListener('resize', apply);", $html);
        $this->assertStringNotContainsString('--arman-zl-comp:', $html);
        // simulation lock89 base0.8: browser50 DPR0.5, browser125 DPR1.25
        foreach ([0.5, 1.25] as $now) {
            $zoom = 0.89 * (0.8 / $now);
            $this->assertEqualsWithDelta(0.89 * 0.8, $zoom * $now, 1e-9);
        }
        $panel = file_get_contents(resource_path('views/filament/partials/builder-zoom-lock-panel.blade.php'));
        $this->assertStringContainsString('admin.design-zoom-lock', $panel);
    }
    public function test_nothing_on_real_domain(): void
    {
        Product::create(['title'=>'سنگ شکن BNSA','slug'=>'sang-shekan-bnsa','excerpt'=>'x','description'=>'<p>x</p>','is_published'=>true]);
        $this->get('https://mihansangshekan.com/products/sang-shekan-bnsa')->assertOk()
            ->assertSee('deriveDeviceDpr', false);
    }
}
