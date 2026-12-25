<?php
namespace Tests\Feature;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
/** fix98: diagnostic badge + front-captured baseline (panel tab zoom may differ). */
class Fix98ZoomLockDiagnosticTest extends TestCase
{
    use RefreshDatabase;
    public function test_badge_and_front_baseline(): void
    {
        Product::create(['title'=>'x','slug'=>'x1','excerpt'=>'x','description'=>'<p>x</p>','is_published'=>true]);
        $html = $this->get('/products/x1')->assertOk()->getContent();
        foreach (['arman-zl-badge','ZL lock','baseDPR','nowDPR','innerWidth','var zoom = (state.percent / 100) * (state.baselineDpr / nowDpr);'] as $needle) {
            $this->assertStringContainsString($needle, $html);
        }
        $panel = file_get_contents(resource_path('views/filament/partials/builder-zoom-lock-panel.blade.php'));
        $this->assertStringContainsString('state.baselineDpr = null;', $panel);
        $this->assertStringNotContainsString('state.baselineDpr = state.locked ?', $panel);
    }
    public function test_nothing_on_real_domain(): void
    {
        Product::create(['title'=>'x','slug'=>'x1','excerpt'=>'x','description'=>'<p>x</p>','is_published'=>true]);
        $this->get('https://mihansangshekan.com/products/x1')->assertOk()
            ->assertDontSee('arman-zl-badge', false)->assertDontSee('arman_design_zoom_lock', false);
    }
}
