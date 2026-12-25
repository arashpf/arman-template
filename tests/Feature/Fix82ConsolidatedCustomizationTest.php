<?php
namespace Tests\Feature;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** fix82: all page customization in ONE section with tabs. */
class Fix82ConsolidatedCustomizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_one_section_with_tabs_and_save_still_works(): void
    {
        Setting::set('commerce_mode', 'quote');
        $cat = Category::create(['name' => 'سنگ شکن', 'slug' => 'sang-shekan', 'usage' => 'both']);
        $product = Product::create([
            'title' => 'سنگ شکن BNSA', 'slug' => 'sang-shekan-bnsa',
            'category_id' => $cat->id, 'is_published' => true, 'quote_enabled' => true, 'image_position' => 'top-right',
        ]);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $component = Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->assertSee('شخصی‌سازی صفحه محصول')
            ->assertSee('کد کل صفحه')
            ->assertSee('مسیر صفحه')
            ->assertSee('بخش عنوان')
            ->assertSee('بخش توضیحات')
            ->assertSee('بخش‌های پیش‌فرض')
            ->assertSee('بخش نظرات');
        $component->fillForm([
            'custom_code_mode' => 'replace',
            'custom_code' => '<main>{{title}}</main>',
            'title_custom_code' => '<h1>{{title}}</h1>',
            'description_custom_code' => '<div>{{description}}</div>',
            'comments_custom_code' => '<div>{{comments}}</div>',
            'breadcrumb_custom_code' => '<nav>{{breadcrumb}}</nav>',
        ])->call('save')->assertHasNoFormErrors();
        $fresh = $product->fresh();
        $this->assertSame('<main>{{title}}</main>', $fresh->custom_code);
        $this->assertSame('<h1>{{title}}</h1>', $fresh->title_custom_code);
        $this->assertSame('<div>{{description}}</div>', $fresh->description_custom_code);
        $this->assertSame('<div>{{comments}}</div>', $fresh->comments_custom_code);
        $this->assertSame('<nav>{{breadcrumb}}</nav>', $fresh->breadcrumb_custom_code);
    }
}
