<?php
namespace Tests\Feature;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Site;
use App\Models\User;
use App\Support\DesignZoomLock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
/** fix105: html zoom alone does not scale fluid layout (isolated-page
 *  measured: header/image stayed 100% at lock 86%). Fixed layout width
 *  innerWidth*z/percent + zoom compensation = constant physical
 *  geometry at Chrome zoom 25-500%. */
class Fix105ZoomLockFixedLayoutTest extends TestCase
{
    use RefreshDatabase;
    public function test_panel_save_db_front_script_trace(): void
    {
        $site=Site::create(['name'=>'Mihan','domain'=>'mihansangshekan.com','is_primary'=>false,'is_active'=>true]);
        $admin=User::factory()->create(['is_admin'=>true]);
        $this->actingAs($admin)->withSession(['arman_current_site_id'=>$site->id])
            ->postJson('/admin/design-zoom-lock',['percent'=>86,'locked'=>true])
            ->assertOk()->assertJson(['percent'=>86,'locked'=>true]);
        $this->assertSame('86',(string)Setting::where('key',"site:{$site->id}:design_zoom_percent")->value('value'));
        $this->assertSame('1',(string)Setting::where('key',"site:{$site->id}:design_zoom_locked")->value('value'));
        Product::create(['title'=>'x','slug'=>'x1','excerpt'=>'x','description'=>'<p>x</p>','is_published'=>true,'site_id'=>$site->id]);
        $html=$this->get('https://mihansangshekan.com/products/x1')->assertOk()->getContent();
        foreach (['percent: 86','layoutWidth','innerWidth * (nowDpr / state.baselineDpr) / (state.percent / 100)',
                  "document.body.style.setProperty('width'","arman_zoom_debug",'data-arman-zl',
                  'freezeBreakpoints','freezeUnits'] as $n) $this->assertStringContainsString($n,$html);
        $this->assertStringNotContainsString('scaleAbsolutePercents',$html);
        $this->flushSession(); \App\Support\CurrentSite::reset(); \App\Support\LocalPreviewSite::forget();
    }
    public function test_panel_shows_site_and_clears_stale_device_dpr(): void
    {
        $panel=file_get_contents(resource_path('views/filament/partials/builder-zoom-lock-panel.blade.php'));
        foreach (['builderSite','removeItem','arman_design_zoom_device_dpr','csrf-token'] as $n)
            $this->assertStringContainsString($n,$panel);
    }
}
