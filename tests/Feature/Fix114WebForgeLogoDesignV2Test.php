<?php
namespace Tests\Feature;

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** fix114: WebForge logo + approved v2 panel design. */
class Fix114WebForgeLogoDesignV2Test extends TestCase
{
    use RefreshDatabase;

    public function test_logo_brand_favicon_and_v2_design(): void
    {
        $panel = Filament::getPanel('admin');
        $this->assertStringContainsString('images/webforge-logo.png', (string) $panel->getBrandLogo());
        $this->assertStringContainsString('وب‌فورج', (string) $panel->getBrandLogo());
        $this->assertStringContainsString('images/webforge-favicon.png', (string) $panel->getFavicon());
        $this->assertFileExists(public_path('images/webforge-logo.png'));
        $this->assertFileExists(public_path('images/webforge-favicon.png'));

        $theme = file_get_contents(resource_path('views/filament/partials/panel-theme.blade.php'));
        $this->assertStringContainsString('.wf-brand-lockup', $theme);
        $this->assertStringContainsString('nth-child(4n+1)', $theme);

        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->get('/admin')->assertOk()
            ->assertSee('images/webforge-logo.png', false)
            ->assertSee('پنل سازنده وب‌فورج')
            ->assertSee('wf-site-hero', false);
    }
}
