<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** fix116: filled project hero with large clear WF logo; compact collapsible zoom drawer. Appearance only. */
class Fix116ProjectHeroZoomDrawerTest extends TestCase
{
    use RefreshDatabase;

    public function test_project_hero_and_zoom_drawer(): void
    {
        $home = file_get_contents(resource_path('views/filament/pages/project-home.blade.php'));
        $this->assertStringNotContainsString('مثل فتوشاپ', $home);
        foreach (['wf-hero-main', 'wf-logo-stage', 'wf-brand-mark', 'wf-orbit', 'wf-float', 'images/webforge-logo.png'] as $needle) {
            $this->assertStringContainsString($needle, $home);
        }

        $zoom = file_get_contents(resource_path('views/filament/partials/builder-zoom-lock-panel.blade.php'));
        foreach (['id="arman-panel-zoom-range"', 'id="arman-panel-zoom-percent"',
                  'id="arman-panel-zoom-toggle"', 'id="arman-panel-zoom-display"',
                  "route('admin.design-zoom-lock')"] as $needle) {
            $this->assertStringContainsString($needle, $zoom);
        }
        $this->assertStringNotContainsString('درصد را اینجا تعیین و قفل کن', $zoom);

        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->get('/admin')->assertOk()
            ->assertSee('wf-logo-stage', false)
            ->assertDontSee('مثل فتوشاپ');
    }
}
