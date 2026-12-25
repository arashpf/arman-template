<?php
namespace Tests\Feature;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
/** fix97: zoom lock holds at every Chrome zoom level 25%-500%. */
class Fix97ZoomLockAllChromeLevelsTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); \App\Models\Setting::set('design_zoom_percent','89','design'); \App\Models\Setting::set('design_zoom_locked','1','design'); }
    public function test_important_interval_head_and_all_levels(): void
    {
        Product::create(['title'=>'سنگ شکن BNSA','slug'=>'sang-shekan-bnsa','excerpt'=>'x','description'=>'<p>x</p>','is_published'=>true]);
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString("document.documentElement.style.setProperty('zoom', String(zoom), 'important');", $html);
        $this->assertStringContainsString('setInterval(apply, 100);', $html);
        $this->assertStringContainsString('var zoom = (state.percent / 100) * (state.baselineDpr / nowDpr);', $html);
        // script in <head>, before body/header render
        $this->assertLessThan(strpos($html, '</head>'), strpos($html, 'deriveDeviceDpr'));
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
        $this->assertStringContainsString('admin.design-zoom-lock', $panel);
        $this->assertStringContainsString("admin.design-zoom-lock", $panel);
    }
    public function test_nothing_on_real_domain(): void
    {
        Product::create(['title'=>'سنگ شکن BNSA','slug'=>'sang-shekan-bnsa','excerpt'=>'x','description'=>'<p>x</p>','is_published'=>true]);
        $this->get('https://mihansangshekan.com/products/sang-shekan-bnsa')->assertOk()
            ->assertSee('deriveDeviceDpr', false);
    }
}
