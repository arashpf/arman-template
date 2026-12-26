<?php
namespace Tests\Feature;
use Tests\TestCase;
/** fix118 drawer superseded by fix119: no drawer; delegated controls remain. */
class Fix118ZoomDrawerDelegationTest extends TestCase
{
    public function test_delegated_toggle(): void
    {
        $zoom = file_get_contents(resource_path('views/filament/partials/builder-zoom-lock-panel.blade.php'));
        foreach (["document.addEventListener('click'",'__wfZoomControls','__wfZoomOnToggle'] as $n) {
            $this->assertStringContainsString($n, $zoom);
        }
        foreach (['data-wf-zoom-head','__wfZoomDrawer','bd.hidden'] as $n) {
            $this->assertStringNotContainsString($n, $zoom);
        }
    }
}
