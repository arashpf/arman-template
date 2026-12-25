<?php
namespace Tests\Feature;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** fix71: professional product top — elegant breadcrumb flush with
 *  content edge by default; free X=100 flush with PAGE right edge. */
class Fix71ProfessionalTopTest extends TestCase
{
    use RefreshDatabase;
    private function makeProduct(array $extra = []): Product
    {
        return Product::create(array_merge([
            'title' => 'سنگ شکن BNSA', 'slug' => 'sang-shekan-bnsa',
            'excerpt' => 'سنگ‌شکن صنعتی برای خردایش.', 'description' => '<p>توضیح</p>',
            'is_published' => true, 'image_position' => 'free',
            'image_x_percent' => 73, 'image_y_percent' => 0, 'image_size_percent' => 25,
        ], $extra));
    }
    public function test_default_breadcrumb_elegant_flush_content_edge(): void
    {
        $this->makeProduct();
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        // Inside the same centered container as content, above the title.
        $section = substr($html, strpos($html, 'padding-top:1.6rem'));
        $this->assertLessThan(strpos($section, 'arman-breadcrumb-wrap--preset'), strpos($section, 'container mx-auto px-4 max-w-6xl'));
        $this->assertLessThan(strpos($section, 'margin-top:1.1rem'), strpos($section, 'arman-breadcrumb-wrap--preset'));
        $this->assertLessThan(strpos($html, '<h1>'), strpos($html, 'arman-breadcrumb'));
        // Refined typography defaults: Vazirmatn 14px, muted links, dark current.
        $this->assertStringContainsString("font-size:14px", $html);
        $this->assertStringContainsString('.arman-breadcrumb a{color:#78716c', $html);
        $this->assertStringContainsString('[aria-current="page"]{color:#1c1917;font-weight:800', $html);
        $this->assertStringContainsString('.arman-breadcrumb-sep{color:var(--primary,#ea580c)', $html);
        // Polished hierarchy + image frame.
        $this->assertStringContainsString('clamp(1.75rem,3.2vw,2.5rem)', $html);
        $this->assertStringContainsString('arman-product-cta', $html);
        $this->assertStringContainsString('border-radius:1.25rem', $html);
        $this->assertStringContainsString('box-shadow:0 24px 48px', $html);
    }
    public function test_free_x100_flush_page_right_edge_full_bleed(): void
    {
        $this->makeProduct(['breadcrumb_x_percent' => 100, 'breadcrumb_y_percent' => 0]);
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        // Free strip is NOT inside the centered container: X=100 right
        // edge = page right edge.
        $this->assertStringContainsString('left:100%;top:calc((100% - 1.9em) * 0 / 100);transform:translateX(-100%)', $html);
        $section = substr($html, strpos($html, 'padding-top:1.6rem'));
        $this->assertLessThan(strpos($section, 'container mx-auto'), strpos($section, 'arman-breadcrumb-wrap--free'));
    }
    public function test_drag_near_corner_snaps_to_page_edge(): void
    {
        $this->makeProduct(['breadcrumb_x_percent' => 96, 'breadcrumb_y_percent' => 10]);
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString('left:100%', $html);
        $this->assertStringNotContainsString('left:96%', $html);
        $editor = file_get_contents(resource_path('views/filament/forms/breadcrumb-free-editor.blade.php'));
        $this->assertStringContainsString('if(this.x>=92) this.x=100', $editor);
    }
    public function test_customization_still_works(): void
    {
        $this->makeProduct(['breadcrumb_position' => 'top-left',
            'breadcrumb_font_size' => 'large', 'breadcrumb_font_family' => 'tahoma']);
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString('arman-breadcrumb--pos-top-left', $html);
        $this->assertStringContainsString('font-size:16px', $html);
        $this->assertStringContainsString('Tahoma', $html);
    }
}
