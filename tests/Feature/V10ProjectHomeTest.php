<?php
namespace Tests\Feature;
use App\Filament\Pages\ClientSiteWizard;
use App\Filament\Pages\ProjectHome;
use App\Models\Site;
use App\Models\User;
use App\Support\ProjectHome as Projects;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
/** v10: project-first admin home, ordered menu groups, 5-step wizard. */
class V10ProjectHomeTest extends TestCase
{
    use RefreshDatabase;
    public function test_project_home_lists_sites_as_cards(): void
    {
        Site::create(['name' => 'سایت صنعتی آریا', 'domain' => 'aria.example.com', 'is_primary' => true, 'is_active' => true,
            'settings' => ['site_profile' => 'industrial', 'active_theme' => 'industrial']]);
        $projects = Projects::projects();
        $this->assertCount(1, $projects);
        $this->assertSame('سایت صنعتی آریا', $projects[0]['name']);
        $this->assertMatchesRegularExpression('/^#[0-9a-fA-F]{6}$/', $projects[0]['primary']);
    }
    public function test_project_home_falls_back_to_current_project(): void
    {
        $projects = Projects::projects();
        $this->assertNotEmpty($projects);
        $this->assertArrayHasKey('theme', $projects[0]);
    }
    public function test_admin_home_is_project_home_without_busy_widgets(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);
        $page = new ProjectHome();
        $this->assertSame([], $page->getWidgets());
        $this->assertCount(5, $page->steps());
        $this->get('/admin')->assertOk()->assertSee('پروژه‌های سایت');
    }
    public function test_wizard_is_five_clear_steps(): void
    {
        $this->assertSame('ساخت سایت جدید', ClientSiteWizard::getNavigationLabel());
        $this->assertSame('نمای کلی پروژه', ClientSiteWizard::getNavigationGroup());
    }
}
