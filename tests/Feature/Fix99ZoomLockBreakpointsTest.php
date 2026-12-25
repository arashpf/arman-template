<?php
namespace Tests\Feature;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
/** fix99: freeze media-query breakpoints so >100% browser zoom cannot trigger mobile layout / hide elements. */
class Fix99ZoomLockBreakpointsTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); \App\Models\Setting::set('design_zoom_percent','89','design'); \App\Models\Setting::set('design_zoom_locked','1','design'); }
    public function test_breakpoint_freeze_present(): void
    {
        Product::create(['title'=>'x','slug'=>'x1','excerpt'=>'x','description'=>'<p>x</p>','is_published'=>true]);
        $html = $this->get('/products/x1')->assertOk()->getContent();
        foreach (['freezeBreakpoints','scaleCondition','mqOriginals','baselineWidth','baseW','rule.media.mediaText'] as $needle) {
            $this->assertStringContainsString($needle, $html);
        }
        $panel = file_get_contents(resource_path('views/filament/partials/builder-zoom-lock-panel.blade.php'));
        $this->assertStringContainsString('admin.design-zoom-lock', $panel);
    }
    public function test_nothing_on_real_domain(): void
    {
        Product::create(['title'=>'x','slug'=>'x1','excerpt'=>'x','description'=>'<p>x</p>','is_published'=>true]);
        $this->get('https://mihansangshekan.com/products/x1')->assertOk()
            ->assertSee('freezeBreakpoints', false)->assertSee('deriveDeviceDpr', false);
    }
}
