<?php
namespace Tests\Feature;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Site;
use App\Models\User;
use App\Support\DesignZoomLock;
use App\Support\SiteExporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class Fix103DesignZoomPerSiteTest extends TestCase
{
    use RefreshDatabase;
    public function test_locked_setting_applies_for_all_visitors_any_domain_no_badge(): void
    {
        Setting::set('design_zoom_percent','89','design');
        Setting::set('design_zoom_locked','1','design');
        Product::create(['title'=>'x','slug'=>'x1','excerpt'=>'x','description'=>'<p>x</p>','is_published'=>true]);
        $html=$this->get('https://mihansangshekan.com/products/x1')->assertOk()->getContent();
        foreach (['percent: 89','freezeBreakpoints','freezeUnits','deriveDeviceDpr'] as $n) $this->assertStringContainsString($n,$html);
        $this->assertStringNotContainsString('arman-zl-badge',$html);
        $this->assertStringNotContainsString('ZL lock',$html);
    }
    public function test_unlocked_renders_nothing(): void
    {
        Product::create(['title'=>'x','slug'=>'x1','excerpt'=>'x','description'=>'<p>x</p>','is_published'=>true]);
        $this->get('/products/x1')->assertOk()->assertDontSee('deriveDeviceDpr',false);
    }
    public function test_panel_save_persists_per_site_and_export_carries(): void
    {
        $site=Site::create(['name'=>'Mihan','domain'=>'mihansangshekan.com','is_primary'=>false,'is_active'=>true]);
        $admin=User::factory()->create(['is_admin'=>true]);
        $this->actingAs($admin)->withSession(['arman_current_site_id'=>$site->id])
            ->postJson('/admin/design-zoom-lock',['percent'=>88,'locked'=>true])->assertOk()->assertJson(['percent'=>88,'locked'=>true]);
        $this->assertSame(['percent'=>88,'locked'=>true],DesignZoomLock::forSite($site));
        $data=SiteExporter::siteData($site,'mihansangshekan.com');
        $this->assertSame('88',(string)$data['settings']['design_zoom_percent']['value']);
        $this->assertSame('1',(string)$data['settings']['design_zoom_locked']['value']); $this->flushSession(); \App\Support\CurrentSite::reset(); \App\Support\LocalPreviewSite::forget();
    }
}
