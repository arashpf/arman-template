<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class Fix43HomeSubmenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_shortcut_is_under_customizer_and_links_to_home_code(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);

        $this->actingAs($admin)->get('/admin/custom-codes?section=home')
            ->assertOk()
            ->assertSee('↳ صفحه اصلی')
            ->assertSee('/admin/custom-codes?section=home#home-custom-code', false)
            ->assertSee('id="home-custom-code"', false)
            // the existing custom-codes entry stays
            ->assertSee('کدهای سفارشی');
    }
}
