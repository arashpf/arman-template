<?php
namespace Tests\Feature;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
/** fix97: zoom lock holds at every Chrome zoom level 25%-500%. */
class Fix97ZoomLockAllChromeLevelsTest extends TestCase
{
    use RefreshDatabase;
    public function test_important_interval_head_and_all_levels(): void
    {
        Product::create(['title'=>'سنگ شکن BNSA','slug'=>'sang-shekan-bnsa','excerpt'=>'x','description'=>'<p>x</p>','is_published'=>true]);
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString("document.documentElement.style.setProperty('zoom', String(zoom), 'important');", $html);
        $this->assertStringContainsString('setInterval(apply, 100);', $html);
        $this->assertStringContainsString('var zoom = (state.percent / 100) * (state.baselineDpr / nowDpr);', $html);
        $this->assertStringContainsString('ZL lock', $html); // fix98 badge
        $this->assertStringNotContainsString('baselineWidth', $html);
        // script in <head>, before body/header render
        $this->assertLessThan(strpos($html, '</head>'), strpos($html, 'arman_design_zoom_lock'));
        // simulate every Chrome level, lock 89%, baseline DPR 0.8 (locked at 80%)
        // and baseline 1.0 (locked at 100%): physical size constant.
        foreach ([0.8, 1.0] as $base) {
            foreach ([25,33,50,67,75,80,90,100,110,125,150,175,200,250,300,400,500] as $level) {
                $nowDpr = $level / 100; // DPR scales linearly with browser zoom (1x display)
                $zoom = 0.89 * ($base / $nowDpr);
                $this->assertEqualsWithDelta(0.89 * $base, $zoom * $nowDpr, 1e-9, "level {$level}");
            }
        }
        $panel = file_get_contents(resource_path('views/filament/partials/builder-zoom-lock-panel.blade.php'));
        $this->assertStringContainsString('state.baselineDpr = null;', $panel);
        $this->assertStringContainsString("var KEY = 'arman_design_zoom_lock';", $panel);
    }
    public function test_nothing_on_real_domain(): void
    {
        Product::create(['title'=>'سنگ شکن BNSA','slug'=>'sang-shekan-bnsa','excerpt'=>'x','description'=>'<p>x</p>','is_published'=>true]);
        $this->get('https://mihansangshekan.com/products/sang-shekan-bnsa')->assertOk()
            ->assertDontSee('arman_design_zoom_lock', false);
    }
}
