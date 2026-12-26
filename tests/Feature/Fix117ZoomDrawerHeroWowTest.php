<?php
namespace Tests\Feature;
use Tests\TestCase;
/** fix117 hero; zoom drawer superseded by fix119 compact always-visible card. */
class Fix117ZoomDrawerHeroWowTest extends TestCase
{
    public function test_drawer_toggle_and_hero(): void
    {
        $zoom = file_get_contents(resource_path('views/filament/partials/builder-zoom-lock-panel.blade.php'));
        $this->assertStringNotContainsString('<details', $zoom);
        $this->assertStringNotContainsString('aria-expanded', $zoom);
        foreach (['arman-panel-zoom-range','arman-panel-zoom-toggle','arman-panel-zoom-display'] as $n) {
            $this->assertStringContainsString($n, $zoom);
        }
        $home = file_get_contents(resource_path('views/filament/pages/project-home.blade.php'));
        $this->assertStringNotContainsString('wf-logo-caption', $home);
        foreach (['wf-orbit','wf-glow','wf-float','قالب‌های حرفه‌ای','پنل مشتری مستقل'] as $n) {
            $this->assertStringContainsString($n, $home);
        }
    }
}
