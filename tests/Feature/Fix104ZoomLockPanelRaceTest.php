<?php
namespace Tests\Feature;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
/** fix104: lock click was undone by stale slider-save responses. */
class Fix104ZoomLockPanelRaceTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); Setting::set('design_zoom_percent','86','design'); Setting::set('design_zoom_locked','0','design'); }
    public function test_panel_debounces_and_ignores_stale_responses(): void
    {
        $panel=file_get_contents(resource_path('views/filament/partials/builder-zoom-lock-panel.blade.php'));
        foreach (['saveSeq','seq !== saveSeq','saveSoon','setTimeout(save, 400)','clearTimeout(saveTimer)','confirmed'] as $n) $this->assertStringContainsString($n,$panel);
        $this->assertStringNotContainsString("function setPercent(v) { state.percent = clamp(v); save();",$panel);
    }
    public function test_lock_save_persists_percent_and_locked(): void
    {
        $admin=\App\Models\User::factory()->create(['is_admin'=>true]);
        $this->actingAs($admin)->postJson('/admin/design-zoom-lock',['percent'=>86,'locked'=>true])->assertOk()->assertJson(['percent'=>86,'locked'=>true]);
        $this->assertSame(['percent'=>86,'locked'=>true],\App\Support\DesignZoomLock::forSite(\App\Support\DesignZoomLock::builderSite()));
    }
}
