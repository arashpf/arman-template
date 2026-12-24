<?php
namespace Tests\Feature;

use App\Models\Site;
use App\Models\User;
use App\Support\ClientAccount;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** fix30: builder-admin session must not open /customer; client login is separate. */
class Fix30CustomerLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_panel_uses_separate_guard(): void
    {
        $this->assertSame('customer', Filament::getPanel('customer')->getAuthGuard());
        $this->assertArrayHasKey('customer', config('auth.guards'));
    }

    public function test_admin_cannot_access_customer_panel_but_client_can(): void
    {
        $site = Site::create(['name' => 'میهن', 'domain' => 'mihan.example.com', 'is_primary' => true, 'is_active' => true]);
        $client = ClientAccount::setCredentials($site, 'مدیر میهن', 'mihan-owner', 'mihan-pass-1');
        $admin = User::create(['name' => 'سازنده', 'email' => 'builder@example.com', 'password' => 'builder-pass-1']);
        $admin->forceFill(['is_admin' => true, 'role' => 'admin'])->save();

        $panel = Filament::getPanel('customer');
        $this->assertFalse($admin->canAccessPanel($panel));
        $this->assertTrue($client->canAccessPanel($panel));

        // Admin logged in on the web guard still gets the customer login page.
        $this->actingAs($admin, 'web');
        $this->get('/customer')->assertRedirect('/customer/login');
    }

    public function test_dashboard_stat_cards_have_readable_colors(): void
    {
        $theme = file_get_contents(resource_path('views/filament/customer/theme.blade.php'));
        $this->assertStringContainsString('.dark .arman-stat .value', $theme);
        $this->assertStringContainsString('color:#0f172a', $theme);
    }
}
