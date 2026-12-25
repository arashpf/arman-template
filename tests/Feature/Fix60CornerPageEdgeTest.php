<?php
namespace Tests\Feature;

use App\Models\Media;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** fix60: corner image anchors to the PAGE edge (1rem padding), not the
 *  centered content container («سمت راستش خالیه»).
 *  fix61 superseded the mechanism: full-bleed hero + section-relative
 *  percent instead of viewport/container-unit breakout math, which broke
 *  under the builder design-zoom lock. Assertions updated to fix61. */
class Fix60CornerPageEdgeTest extends TestCase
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
            'image_size_percent' => 62, 'image_position' => 'corner-top-right',
        ], $extra));
    }

    public function test_corner_top_right_breaks_out_to_page_edge(): void
    {
        $this->makeProduct();
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();

        // Width = percent of the full-bleed hero section, capped minus padding.
        $this->assertStringContainsString(
            'width:min(calc(var(--arman-corner-percent,50) * 1%),calc(100% - 2rem))!important', $html);
        $this->assertStringContainsString('--arman-corner-percent:62', $html);
        // Outer edge 1rem from page edge, not container edge.
        $this->assertStringContainsString(
            '.arman-product-media--corner-top-right{top:0;right:1rem}', $html);
        // Text column sits beside the image, page-edge padding aligned.
        $this->assertStringContainsString(
            '.arman-product-top--corner-top-right .arman-product-info,.arman-product-top--corner-bottom-right .arman-product-info{float:left;margin:0;padding-left:max(1rem,calc(50% - 36rem))}', $html);
        // Reserved height follows section-relative width (spacer).
        $this->assertStringContainsString(
            'padding-top:calc(var(--arman-corner-percent,50) * var(--arman-corner-ratio,.75) * 1%)', $html);
    }

    public function test_all_corners_anchor_to_page_edge(): void
    {
        $product = $this->makeProduct();
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();

        foreach ([
            '.arman-product-media--corner-top-left{top:0;left:1rem}',
            '.arman-product-media--corner-bottom-right{bottom:0;right:1rem}',
            '.arman-product-media--corner-bottom-left{bottom:0;left:1rem}',
        ] as $rule) {
            $this->assertStringContainsString($rule, $html);
        }

        $product->forceFill(['image_position' => 'corner-top-left', 'image_size_percent' => 40])->save();
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString('--arman-corner-percent:40', $html);
        $this->assertStringContainsString(
            '.arman-product-top--corner-top-left .arman-product-info,.arman-product-top--corner-bottom-left .arman-product-info{float:right;margin:0;padding-right:max(1rem,calc(50% - 36rem))}', $html);
    }

    public function test_mobile_corners_stack_without_breakout(): void
    {
        $this->makeProduct();
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();

        $this->assertStringContainsString(
            'position:static;margin:0 auto 1.5rem;right:auto;left:auto;width:calc(var(--arman-corner-percent,50) * 1%)!important', $html);
    }

    public function test_non_corner_positions_unchanged(): void
    {
        $this->makeProduct(['image_position' => 'top-right']);
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();

        // Float layout + container-relative inline percent, as before fix60.
        $this->assertStringContainsString('.arman-product-media--top-right{float:right;margin:0 0 1.5rem 2rem}', $html);
        $this->assertStringContainsString('style="width:62%"', $html);
        $this->assertStringNotContainsString('arman-product-top--corner"', $html);
    }
}
