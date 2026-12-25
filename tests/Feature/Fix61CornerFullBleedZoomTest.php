<?php
namespace Tests\Feature;

use App\Models\Media;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** fix61: corner hero is full-bleed and zoom-proof. User screenshot fix60:
 *  corner-top-right image still ~180px from the page right edge while the
 *  builder design-zoom lock (~89%, CSS zoom on <html>) was active — the
 *  viewport/container-unit breakout calc does not survive CSS zoom.
 *  Now the hero renders outside the centered container at width:100% of
 *  the section, image absolute right:1rem/left:1rem, width = percent of
 *  the section. No viewport or container units anywhere in corner CSS,
 *  so percentages scale with the zoom lock and the image stays 1rem
 *  from the page edge at any locked percent. */
class Fix61CornerFullBleedZoomTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); \App\Models\Setting::set('design_zoom_percent','89','design'); \App\Models\Setting::set('design_zoom_locked','1','design'); }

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

    public function test_corner_css_has_no_viewport_or_container_units(): void
    {
        $this->makeProduct();
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();

        $this->assertStringNotContainsString('100vw', $html);
        $this->assertStringNotContainsString('100cqw', $html); // fix100: cqw appears in zoom-lock unit regex
        $this->assertStringNotContainsString('container-type:inline-size', $html);
        // Full-bleed hero, image pinned 1rem from the section edge,
        // width = chosen percent of the section.
        $this->assertStringContainsString('.arman-product-top--corner{position:relative;width:100%}', $html);
        $this->assertStringContainsString(
            'width:min(calc(var(--arman-corner-percent,50) * 1%),calc(100% - 2rem))!important', $html);
        $this->assertStringContainsString('.arman-product-media--corner-top-right{top:0;right:1rem}', $html);
        $this->assertStringContainsString('--arman-corner-percent:62', $html);
    }

    public function test_corner_hero_renders_outside_centered_container(): void
    {
        $this->makeProduct();
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();

        // fix70: breadcrumb strip + container close before the hero opens; a fresh
        // container wraps the rest of the page after the hero.
        $this->assertMatchesRegularExpression(
            '#</nav>\s*</div>\s*</div>\s*<div class="container mx-auto px-4 max-w-6xl" style="margin-top:1.1rem">\s*</div>\s*<div class="arman-product-top arman-product-top--corner-top-right arman-product-top--corner\s*"#',
            $html);
        $this->assertSame(3, substr_count($html, 'container mx-auto px-4 max-w-6xl')); // fix71
    }

    public function test_all_four_corners_pin_to_section_edges(): void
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

        $product->forceFill(['image_position' => 'corner-bottom-left', 'image_size_percent' => 40])->save();
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString('--arman-corner-percent:40', $html);
        $this->assertMatchesRegularExpression(
            '#</nav>\s*</div>\s*</div>\s*<div class="container mx-auto px-4 max-w-6xl" style="margin-top:1.1rem">\s*</div>\s*<div class="arman-product-top arman-product-top--corner-bottom-left arman-product-top--corner\s*"#',
            $html);
    }

    public function test_text_column_reserves_image_space_and_mobile_stacks(): void
    {
        $this->makeProduct();
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();

        // Text width = section minus image percent minus gap; spacer
        // reserves image height from percent x natural ratio.
        $this->assertStringContainsString(
            '.arman-product-top--corner .arman-product-info{box-sizing:border-box;width:max(0px,calc(100% - var(--arman-corner-percent,50) * 1% - 3rem))}',
            $html);
        $this->assertStringContainsString(
            'padding-top:calc(var(--arman-corner-percent,50) * var(--arman-corner-ratio,.75) * 1%)', $html);
        // Mobile: spacer off, text full width, image stacks static.
        $this->assertStringContainsString('.arman-product-top--corner::before{display:none}', $html);
        $this->assertStringContainsString(
            '.arman-product-top--corner .arman-product-info{float:none;width:auto;margin:0;padding-right:1rem;padding-left:1rem}',
            $html);
        $this->assertStringContainsString(
            'position:static;margin:0 auto 1.5rem;right:auto;left:auto;width:calc(var(--arman-corner-percent,50) * 1%)!important',
            $html);
    }

    public function test_non_corner_and_no_cover_stay_inside_container(): void
    {
        $product = $this->makeProduct(['image_position' => 'top-right']);
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertSame(2, substr_count($html, 'container mx-auto px-4 max-w-6xl')); // fix71
        $this->assertStringNotContainsString('arman-product-top--corner"', $html);

        // Corner position without a cover must not break out or reserve space.
        $product->forceFill(['image_position' => 'corner-top-right', 'cover_media_id' => null])->save();
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertSame(2, substr_count($html, 'container mx-auto px-4 max-w-6xl')); // fix71
        $this->assertStringNotContainsString('arman-product-top--corner"', $html);
    }
}
