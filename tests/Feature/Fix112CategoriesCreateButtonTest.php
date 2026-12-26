<?php
namespace Tests\Feature;

use App\Filament\Resources\Categories\Pages\CreateCategory;
use App\Filament\Resources\Categories\Pages\ListCategories;
use App\Models\Category;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** fix112: categories list has a create button; similar lists audited. */
class Fix112CategoriesCreateButtonTest extends TestCase
{
    use RefreshDatabase;

    public function test_categories_list_shows_create_button_and_create_works(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(ListCategories::class)
            ->assertSee('ایجاد دسته‌بندی');

        Livewire::test(CreateCategory::class)
            ->fillForm(['name' => 'دسته تست', 'slug' => 'test-cat', 'type' => 'both',
                'sort_order' => 0, 'is_active' => true])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('categories', ['slug' => 'test-cat']);
    }

    public function test_list_pages_with_create_page_have_header_create_action(): void
    {
        // AutomationLogs (system log) and Sites (wizard flow) intentionally excluded.
        $excluded = ['AutomationLogs', 'Sites'];
        $missing = [];
        foreach (glob(app_path('Filament/Resources/*/Pages/List*.php')) as $list) {
            $resource = basename(dirname(dirname($list)));
            if (in_array($resource, $excluded, true)) continue;
            if (!glob(dirname($list).'/Create*.php')) continue;
            if (!str_contains(file_get_contents($list), 'CreateAction')) $missing[] = $resource;
        }
        $this->assertSame([], $missing);
    }
}
