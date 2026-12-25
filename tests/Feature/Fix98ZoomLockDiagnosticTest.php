<?php
namespace Tests\Feature;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
/** fix98: diagnostic badge + front-captured baseline (panel tab zoom may differ). */
class Fix98ZoomLockDiagnosticTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); \App\Models\Setting::set('design_zoom_percent','89','design'); \App\Models\Setting::set('design_zoom_locked','1','design'); }
    public function test_badge_and_front_baseline(): void
    {
        Product::create(['title'=>'x','slug'=>'x1','excerpt'=>'x','description'=>'<p>x</p>','is_published'=>true]);
        $html = $this->get('/products/x1')->assertOk()->getContent();
        foreach (['nowDPR','innerWidth','var zoom = (state.percent / 100) * (state.baselineDpr / nowDpr);'] as $needle) {
            $this->assertStringContainsString($needle, $html);
        }
        $panel = file_get_contents(resource_path('views/filament/partials/builder-zoom-lock-panel.blade.php'));
        $this->assertStringContainsString('admin.design-zoom-lock', $panel);
        $this->assertStringNotContainsString('state.baselineDpr = state.locked ?', $panel);
    }
    public function test_nothing_on_real_domain(): void
    {
        Product::create(['title'=>'x','slug'=>'x1','excerpt'=>'x','description'=>'<p>x</p>','is_published'=>true]);
        $this->get('https://mihansangshekan.com/products/x1')->assertOk()
            ->assertDontSee('arman-zl-badge', false)->assertSee('deriveDeviceDpr', false);
    }
}
