<?php
namespace Tests\Feature;

use App\Filament\Resources\ArticleResource\ArticleResource;
use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\Products\ProductResource;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** fix113: WebForge brand, premium panel, Persian plural labels. */
class Fix113PanelRedesignTest extends TestCase
{
    use RefreshDatabase;

    public function test_brand_is_webforge_and_theme_is_premium(): void
    {
        $panel = Filament::getPanel('admin');
        $this->assertSame('وب‌فورج | استودیو ساخت سایت', $panel->getBrandName());

        $theme = file_get_contents(resource_path('views/filament/partials/panel-theme.blade.php'));
        $this->assertStringContainsString('--wf-orange:#f97316', $theme);
        $this->assertStringContainsString('.fi-sidebar-item.fi-active', $theme);
        $this->assertStringNotContainsString('آرمان', $theme);
    }

    public function test_persian_plural_labels_have_no_english_s(): void
    {
        $this->assertSame('مقاله‌ها', ArticleResource::getPluralModelLabel());
        $this->assertSame('دسته‌بندی‌ها', CategoryResource::getPluralModelLabel());
        $this->assertSame('محصولات', ProductResource::getPluralModelLabel());

        foreach (glob(app_path('Filament/Resources/**/*Resource.php')) as $file) {
            $code = file_get_contents($file);
            $this->assertMatchesRegularExpression('/\$pluralModelLabel\s*=/', $code, $file);
            preg_match("/\\\$pluralModelLabel = '([^']+)'/", $code, $m);
            $this->assertDoesNotMatchRegularExpression('/[؀-ۿ]s$/u', $m[1] ?? '', $file);
        }
    }

    public function test_project_home_is_webforge_wow(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->get('/admin')
            ->assertOk()
            ->assertSee('وب‌فورج')
            ->assertSee('پروژه‌های')
            ->assertSee('ساخت سایت جدید');
    }
}
