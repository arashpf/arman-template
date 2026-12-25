<?php
namespace Tests\Feature;

use App\Models\Media;
use App\Models\Product;
use App\Models\Site;
use App\Support\SiteExporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** fix63: free placement adapts — text beside the image, never over it,
 *  no fixed 16/9 hero leaving empty space («متن جلوش سازگار بشه»). */
class Fix63AdaptiveFreeLayoutTest extends TestCase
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
            'image_size_percent' => 40, 'image_position' => 'free',
            'image_x_percent' => 5, 'image_y_percent' => 20,
        ], $extra));
    }

    public function test_image_left_half_puts_text_right(): void
    {
        $product = $this->makeProduct(); // X=5, size=40, centre=25
        $this->assertSame('left', $product->freeImageSide());
        $this->assertSame(5, $product->freeImageOffsetPercent());
        $this->assertSame(3.0, $product->freeImageYOffsetRem());

        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString('arman-product-top--free-image-left', $html);
        $this->assertStringContainsString('arman-product-media--free-left', $html);
        $this->assertStringContainsString('style="grid-template-columns:5% 40% 55%"', $html); // fix64 exact
        $this->assertStringContainsString('style="grid-column:3"', $html);
    }

    public function test_image_right_half_puts_text_left(): void
    {
        $product = $this->makeProduct(['image_x_percent' => 55]); // centre=75
        $this->assertSame('right', $product->freeImageSide());
        $this->assertSame(5, $product->freeImageOffsetPercent()); // 100-55-40

        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString('arman-product-top--free-image-right', $html);
        $this->assertStringContainsString('arman-product-media--free-right', $html);
        $this->assertStringContainsString('style="grid-template-columns:55% 40% 5%"', $html); // fix64 exact
        $this->assertStringContainsString('style="grid-column:1"', $html);
    }

    public function test_no_absolute_overlap_or_fixed_hero_height(): void
    {
        $this->makeProduct();
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        // fix62's empty 16/9 hero and absolute image are gone.
        $this->assertStringNotContainsString('.arman-product-top--free{position:relative;width:100%;aspect-ratio:16/9', $html);
        $this->assertStringNotContainsString('.arman-product-media.arman-product-media--free{position:absolute', $html);
        $this->assertStringNotContainsString('left:5%;top:20%', $html);
        // fix64 exact grid: [X% | size% | right%], text in wider side column.
        $this->assertStringContainsString('.arman-product-top--free{display:grid', $html);
        $this->assertStringContainsString('.arman-product-top--free .arman-product-info{direction:rtl;text-align:right;box-sizing:border-box;grid-row:1', $html);
    }

    public function test_y_offset_capped_and_offset_keeps_text_room(): void
    {
        $product = $this->makeProduct(['image_y_percent' => 100]);
        $this->assertSame(12.0, $product->freeImageYOffsetRem());

        // Big image dragged to the middle: offset capped so text keeps 20%.
        $product = $this->makeProduct(['image_size_percent' => 70, 'image_x_percent' => 30]);
        $this->assertSame('right', $product->freeImageSide());
        $this->assertSame(0, $product->freeImageOffsetPercent()); // edge 0, cap 10
        $product = $this->makeProduct(['image_size_percent' => 60, 'image_x_percent' => 0]);
        $this->assertSame(0, $product->freeImageOffsetPercent());
    }

    public function test_export_still_carries_free_xy(): void
    {
        $site = Site::create(['name' => 'میهن', 'domain' => 'mihan.example.com',
            'is_primary' => true, 'is_active' => true]);
        $this->makeProduct(['site_id' => $site->id]);

        $data = SiteExporter::siteData($site, 'mihan.example.com');
        $row = collect($data['tables']['products'] ?? [])->firstWhere('slug', 'sang-shekan-bnsa');
        $this->assertNotNull($row);
        $this->assertSame('free', $row['image_position']);
        $this->assertSame(5, (int) $row['image_x_percent']);
        $this->assertSame(20, (int) $row['image_y_percent']);
    }
}
