<?php
namespace Tests\Feature;
use Tests\TestCase;
/** fix119: drawer removed entirely; small always-visible zoom card. */
class Fix119ZoomLockCompactCardTest extends TestCase
{
    public function test_compact_always_visible_no_drawer(): void
    {
        $zoom = file_get_contents(resource_path('views/filament/partials/builder-zoom-lock-panel.blade.php'));
        foreach (['<details','aria-expanded','wf-zoom-chevron','data-wf-zoom-head',
                  'wf-zoom-body',' hidden','__wfZoomDrawer','is-open'] as $n) {
            $this->assertStringNotContainsString($n, $zoom);
        }
        foreach (['قفل زوم طراحی','id="arman-panel-zoom-display"',
                  'id="arman-panel-zoom-range"','id="arman-panel-zoom-percent"',
                  'id="arman-panel-zoom-toggle"','id="arman-panel-zoom-status"',
                  "route('admin.design-zoom-lock')",'__wfZoomOnToggle'] as $n) {
            $this->assertStringContainsString($n, $zoom);
        }
    }
}
