<?php
namespace Tests\Feature;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Models\Product;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** fix70: breadcrumb single line in reserved strip, never overlaps hero. */
class Fix70BreadcrumbStripTest extends TestCase
{
    use RefreshDatabase;
    private function makeProduct(array $extra = []): Product
    {
        return Product::create(array_merge([
            'title' => 'سنگ شکن BNSA با نام بسیار طولانی برای تست سرریز مسیر صفحه',
            'slug' => 'sang-shekan-bnsa', 'excerpt' => 'سنگ‌شکن صنعتی.',
            'description' => '<p>توضیح</p>', 'is_published' => true,
            'image_position' => 'top-right',
        ], $extra));
    }
    public function test_free_breadcrumb_nowrap_strip_and_clamped_top(): void
    {
        $this->makeProduct(['breadcrumb_x_percent'=>73,'breadcrumb_y_percent'=>100,
            'breadcrumb_font_percent'=>200,'breadcrumb_font_family'=>'tahoma']);
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        // Reserved strip above hero, tall enough for 30px font (3x).
        $this->assertStringContainsString('arman-breadcrumb-wrap--free" style="height:79px;min-height:79px"', $html);
        $this->assertLessThan(strpos($html, '<h1>'), strpos($html, 'arman-breadcrumb-wrap'));
        // Y=100 still inside strip; single line with ellipsis, width capped at X.
        $this->assertStringContainsString('left:73%;top:calc((100% - 1.9em) * 100 / 100)', $html);
        $this->assertStringContainsString('white-space:nowrap;width:max-content;max-width:73%', $html);
        $this->assertStringContainsString('flex-wrap:nowrap', $html);
        $this->assertStringContainsString('text-overflow:ellipsis', $html);
        $this->assertStringNotContainsString('flex-wrap:wrap;align-items:center;gap:.35rem .55rem;margin:0;padding:0;list-style:none}', $html);
        $this->assertStringContainsString('font-size:28px', $html);
        $this->assertStringContainsString('Tahoma', $html);
        $this->assertSame(1, substr_count($html, 'aria-label="مسیر صفحه"'));
    }
    public function test_preset_breadcrumb_also_single_line_in_strip(): void
    {
        $this->makeProduct();
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString('arman-breadcrumb-wrap--preset">', $html); // fix71: preset height auto
        $this->assertStringContainsString('flex-wrap:nowrap', $html);
    }
    public function test_editor_canvas_matches_strip_and_commits_on_pointerup(): void
    {
        $editor = file_get_contents(resource_path('views/filament/forms/breadcrumb-free-editor.blade.php'));
        $this->assertStringContainsString('height:52px', $editor);
        $this->assertStringContainsString('top:calc((100% - 1.9em) * ${y ?? 8} / 100)', $editor);
        $this->assertStringContainsString('white-space:nowrap;overflow:hidden;text-overflow:ellipsis', $editor);
        $this->assertStringContainsString('x-on:pointerup="drag=false; commit()"', $editor);
        $this->assertStringContainsString('x-on:pointercancel="drag=false; commit()"', $editor);
        $this->assertStringContainsString("\$wire.set('data.breadcrumb_x_percent', this.x)", $editor);
        $this->assertStringContainsString('pointer-events:none', $editor); // fix72: preview never intercepts drag
        $this->assertStringContainsString('commitFont()', $editor);
    }
    public function test_save_via_edit_form_renders_strip_styles(): void
    {
        $product = $this->makeProduct();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->fillForm(['breadcrumb_x_percent'=>60,'breadcrumb_y_percent'=>50,
                'breadcrumb_font_percent'=>150,'breadcrumb_font_family'=>'tahoma'])
            ->call('save')->assertHasNoFormErrors();
        $fresh = $product->fresh();
        $this->assertSame(60, (int)$fresh->breadcrumb_x_percent);
        $this->assertSame(50, (int)$fresh->breadcrumb_y_percent);
        $this->get('/products/sang-shekan-bnsa')->assertOk()
            ->assertSee('left:60%;top:calc((100% - 1.9em) * 50 / 100)', false)
            ->assertSee('font-size:21px', false)->assertSee('Tahoma', false)
            ->assertSee('arman-breadcrumb-wrap--free', false);
    }
}
