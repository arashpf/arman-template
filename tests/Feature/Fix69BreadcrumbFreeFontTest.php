<?php
namespace Tests\Feature;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** fix69: plain breadcrumb, free X/Y place, font percent + font type per page. */
class Fix69BreadcrumbFreeFontTest extends TestCase
{
    use RefreshDatabase;
    private function makeProduct(array $extra = []): Product
    {
        return Product::create(array_merge([
            'title' => 'سنگ شکن BNSA', 'slug' => 'sang-shekan-bnsa',
            'excerpt' => 'سنگ‌شکن صنعتی.', 'description' => '<p>توضیح</p>',
            'is_published' => true, 'image_position' => 'top-right',
        ], $extra));
    }
    public function test_plain_text_no_framed_bar(): void
    {
        $this->makeProduct();
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString('background:#fff7ed', $html);
        $this->assertStringNotContainsString('border-radius:.85rem', $html);
    }
    public function test_free_place_font_percent_and_family_render(): void
    {
        $this->makeProduct(['breadcrumb_x_percent'=>30,'breadcrumb_y_percent'=>40,
            'breadcrumb_font_percent'=>150,'breadcrumb_font_family'=>'tahoma']);
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString('left:30%', $html);
        $this->assertStringContainsString('top:calc((100% - 1.9em) * 40 / 100)', $html); // fix70: Y inside reserved strip
        $this->assertStringContainsString('font-size:21px', $html); // 15 * 150%
        $this->assertStringContainsString('Tahoma', $html);
        $this->assertSame(1, substr_count($html, 'aria-label="مسیر صفحه"'));
    }
    public function test_save_via_edit_form_applies(): void
    {
        $product = $this->makeProduct();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->fillForm(['breadcrumb_x_percent'=>25,'breadcrumb_y_percent'=>10,
                'breadcrumb_font_percent'=>200,'breadcrumb_font_family'=>'vazirmatn'])
            ->call('save')->assertHasNoFormErrors();
        $fresh = $product->fresh();
        $this->assertSame(25, (int)$fresh->breadcrumb_x_percent);
        $this->assertSame(10, (int)$fresh->breadcrumb_y_percent);
        $this->assertSame(200, (int)$fresh->breadcrumb_font_percent);
        $this->assertSame('vazirmatn', $fresh->breadcrumb_font_family);
        $this->get('/products/sang-shekan-bnsa')->assertOk()
            ->assertSee('left:25%', false)->assertSee('font-size:28px', false)
            ->assertSee('Vazirmatn', false);
    }
    public function test_invalid_font_falls_back_and_clamps(): void
    {
        $this->makeProduct(['breadcrumb_x_percent'=>100,'breadcrumb_font_percent'=>200,
            'breadcrumb_font_family'=>'bogus']);
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString('left:100%', $html);
        $this->assertStringNotContainsString('bogus', $html);
    }
}
