<?php
namespace Tests\Feature;

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** fix115: user WF logo everywhere in builder panel + exact v2 graphics, appearance only. */
class Fix115UserLogoV2GraphicsTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_logo_and_v2_palette(): void
    {
        $panel = Filament::getPanel('admin');
        $this->assertStringContainsString('images/webforge-logo.png', (string) $panel->getBrandLogo());
        $this->assertStringContainsString('استودیو ساخت سایت حرفه‌ای', (string) $panel->getBrandLogo());
        $this->assertStringContainsString('images/webforge-favicon.png', (string) $panel->getFavicon());
        $this->assertFileExists(public_path('images/webforge-logo.png'));
        $this->assertFileExists(public_path('images/webforge-favicon.png'));
        // transparent PNGs
        foreach (['webforge-logo.png', 'webforge-favicon.png'] as $f) {
            $info = getimagesize(public_path('images/'.$f));
            $this->assertSame('image/png', $info['mime']);
        }

        $theme = file_get_contents(resource_path('views/filament/partials/panel-theme.blade.php'));
        foreach (['#070b16', '#f97316', '#ea580c', '#7c3aed', '#f43f5e', 'rgba(13,18,36,.78)',
                  'linear-gradient(135deg,#ea580c,#f43f5e)', 'linear-gradient(135deg,#7c3aed,#4f46e5)',
                  '.wf-brand-lockup img'] as $needle) {
            $this->assertStringContainsString($needle, $theme);
        }

        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->get('/admin')->assertOk()
            ->assertSee('images/webforge-logo.png', false)
            ->assertSee('پنل سازنده وب‌فورج');
        auth()->logout();
        $this->get('/admin/login')->assertOk()->assertSee('images/webforge-logo.png', false);
    }
}
