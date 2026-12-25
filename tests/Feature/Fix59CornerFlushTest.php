<?php
namespace Tests\Feature;

use App\Models\Media;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** fix59: corner image must sit flush in the corner — no letterbox gaps.
 *  Root cause was a forced 4/3 frame + object-fit:contain centering a
 *  square image inside the frame with empty space on both sides. */
class Fix59CornerFlushTest extends TestCase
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
            'image_size_percent' => 40, 'image_position' => 'corner-top-right',
        ], $extra));
    }

    public function test_corner_top_right_frame_is_natural_aspect_and_flush(): void
    {
        $this->makeProduct();
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();

        // Figure: exactly 40% wide, natural (square) aspect — no side gaps.
        $this->assertStringContainsString('style="width:40%;aspect-ratio:1024/1024"', $html);
        $this->assertStringContainsString('width="1024" height="1024"', $html);
        // Flush anchoring, no auto-margin centering, block (not flex-center).
        $this->assertStringContainsString('.arman-product-media--corner-top-right{top:0;right:1rem}', $html);
        $this->assertStringContainsString('position:absolute;margin:0;display:block', $html);
        // Img fills frame width, natural height — no contain letterboxing.
        $this->assertStringContainsString(
            '.arman-product-media--corner-bottom-left img{width:100%;height:auto;display:block}', $html);
        $this->assertStringNotContainsString('img{height:100%;object-fit:contain}', $html);
        // Reserved height follows natural ratio (1 for square), text padding
        // reserves exactly image width + gap on the right side.
        $this->assertStringContainsString('--arman-corner-percent:40;--arman-corner-ratio:1', $html);
        $this->assertStringContainsString(
            '.arman-product-top--corner .arman-product-info{box-sizing:border-box;width:max(0px,calc(100% - var(--arman-corner-percent,50) * 1% - 3rem))}', $html);
    }

    public function test_corner_top_left_flush_left_with_left_padding(): void
    {
        $this->makeProduct(['image_position' => 'corner-top-left']);
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();

        $this->assertStringContainsString('.arman-product-media--corner-top-left{top:0;left:1rem}', $html);
        $this->assertStringContainsString('style="width:40%;aspect-ratio:1024/1024"', $html);
        $this->assertStringContainsString(
            '.arman-product-top--corner-top-left .arman-product-info,.arman-product-top--corner-bottom-left .arman-product-info{float:right;margin:0;padding-right:max(1rem,calc(50% - 36rem))}', $html);
    }

    public function test_corner_cover_mode_keeps_filled_43_frame(): void
    {
        $this->makeProduct(['image_fit' => 'cover']);
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();

        // No inline natural aspect; CSS 4/3 frame filled edge to edge.
        $this->assertStringContainsString('style="width:40%"', $html);
        $this->assertStringNotContainsString('aspect-ratio:1024/1024', $html);
        $this->assertStringContainsString('data-product-image-fit="cover"', $html);
        $this->assertStringContainsString('{aspect-ratio:4/3}', $html);
        $this->assertStringContainsString('--arman-corner-ratio:0.75', $html);
    }

    public function test_bottom_corners_flush_and_reserve_natural_height(): void
    {
        $product = $this->makeProduct(['image_position' => 'corner-bottom-right']);
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString('.arman-product-media--corner-bottom-right{bottom:0;right:1rem}', $html);
        $this->assertStringContainsString('style="width:40%;aspect-ratio:1024/1024"', $html);
        $this->assertStringContainsString(
            'padding-top:calc(var(--arman-corner-percent,50) * var(--arman-corner-ratio,.75) * 1%)', $html);

        $product->forceFill(['image_position' => 'corner-bottom-left'])->save();
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString('.arman-product-media--corner-bottom-left{bottom:0;left:1rem}', $html);
    }
}
