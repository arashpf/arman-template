<?php
namespace Tests\Feature;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class AdminAccessTest extends TestCase
{
    use RefreshDatabase;
    public function test_only_admins_can_access_panel(): void
    {
        $panel = Filament::getPanel('admin');
        $user = User::factory()->create(['is_admin'=>false]);
        $admin = User::factory()->create(['is_admin'=>true]);
        $this->assertFalse($user->canAccessPanel($panel));
        $this->assertTrue($admin->canAccessPanel($panel));
        $this->actingAs($user)->get('/admin')->assertForbidden();
    }
    public function test_zibal_merchant_is_encrypted_at_rest(): void
    {
        \App\Models\Setting::set('zibal_merchant', 'secret-merchant-value', 'payment');
        $raw = \App\Models\Setting::where('key','zibal_merchant')->value('value');
        $this->assertNotSame('secret-merchant-value', $raw);
        $this->assertSame('secret-merchant-value', \App\Models\Setting::get('zibal_merchant'));
    }
}
