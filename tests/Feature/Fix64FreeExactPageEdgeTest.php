<?php
namespace Tests\Feature;

use App\Models\Media;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** fix64: free hero is full page width, exact grid [X% | size% | right%].
 *  X=71,size=29 => image flush with the right page edge (user screenshot:
 *  dragged right in canvas, front page right side still empty). */
class Fix64FreeExactPageEdgeTest extends TestCase
{
    use RefreshDatabase;

    private function makeProduct(array $extra = []): Product
    {
        $media = Media::create([
            'filename' => 'bnsa.png', 'path' => 'media/bnsa.png',
            'mime_type' => 'image/png', 'alt' => 'سنگ شکن BNSA', 'size' => 12345,
            'width' => 1024, 'height' => 1024,
        ]);

        return Product::create(array_merge([
            'title' => 'سنگ شکن BNSA', 'slug' => 'sang-shekan-bnsa',
            'excerpt' => 'سنگ‌شکن صنعتی.', 'description' => '<p>توضیح محصول</p>',
            'cover_media_id' => $media->id, 'is_published' => true,
            'image_size_percent' => 29, 'image_position' => 'free',
            'image_x_percent' => 71, 'image_y_percent' => 0,
        ], $extra));
    }

    public function test_x71_size29_flush_right_page_edge(): void
    {
        $product = $this->makeProduct();
        $this->assertSame(0, $product->freeImageRightPercent());
        $this->assertSame(1, $product->freeTextColumn()); // text left, 71% wide

        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        // Exact grid: left edge 71% of page, width 29%, right space 0.
        $this->assertStringContainsString('style="grid-template-columns:71% 29% 0%"', $html);
        $this->assertStringContainsString('style="grid-column:1"', $html);
        // Figure fills its column, zero side margins — nothing shifts it.
        $this->assertStringContainsString('style="width:100%;margin:0;margin-top:0rem', $html);
        // No container padding / offset cap left in free CSS.
        $this->assertStringContainsString('.arman-product-top--free{display:grid;direction:ltr;align-items:start;gap:0;width:100%;max-width:none;margin:0;padding:0', $html);
        $this->assertStringNotContainsString('padding-inline:max(1rem,calc(50% - 36rem))', $html);
        $this->assertStringNotContainsString('max-width:75%', $html);
    }

    public function test_x0_size29_flush_left_page_edge_text_right(): void
    {
        $product = $this->makeProduct(['image_x_percent' => 0]);
        $this->assertSame(71, $product->freeImageRightPercent());
        $this->assertSame(3, $product->freeTextColumn()); // text right, 71% wide

        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString('style="grid-template-columns:0% 29% 71%"', $html);
        $this->assertStringContainsString('style="grid-column:3"', $html);
    }

    public function test_middle_placement_exact_columns(): void
    {
        $product = $this->makeProduct(['image_x_percent' => 40]); // right=31
        $this->assertSame(31, $product->freeImageRightPercent());
        $this->assertSame(1, $product->freeTextColumn()); // left 40 > right 31

        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString('style="grid-template-columns:40% 29% 31%"', $html);
    }

    public function test_editor_canvas_uses_same_exact_grid(): void
    {
        $editor = file_get_contents(resource_path('views/filament/forms/product-image-free-editor.blade.php'));
        $this->assertStringContainsString('grid-template-columns:${x}% ${size}% ${right}%', $editor);
        $this->assertStringContainsString('padding:0', $editor);
        $this->assertStringNotContainsString('max-width:75%', $editor);
        $this->assertStringNotContainsString('offset', $editor);
    }
}
