<?php
namespace Tests\Feature;
use App\Models\Category;
use App\Models\Media;
use App\Models\Product;
use App\Models\Setting;
use App\Support\CommentsSectionSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** fix84: whole-page code preserves breadcrumb/title/image customization;
 *  absolute comments box code actually renders at page level. */
class Fix84PreserveSectionsTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp(): void
    {
        parent::setUp();
        Setting::set('commerce_mode', 'quote');
        Setting::set('commerce_quote_enabled', '1');
    }
    private function makeProduct(array $extra = []): Product
    {
        $cat = Category::create(['name' => 'سنگ شکن', 'slug' => 'sang-shekan', 'usage' => 'both']);
        $cover = Media::create(['filename' => 'bnsa.png', 'path' => 'media/bnsa.png', 'mime_type' => 'image/png', 'size' => 1234, 'width' => 1000, 'height' => 1000]);
        return Product::create(array_merge([
            'title' => 'سنگ شکن BNSA', 'slug' => 'sang-shekan-bnsa',
            'excerpt' => 'خلاصه دستگاه', 'description' => '<p>توضیح</p>',
            'sku' => 'mihan-bnsa', 'category_id' => $cat->id, 'cover_media_id' => $cover->id,
            'is_published' => true, 'quote_enabled' => true,
            'image_position' => 'free', 'image_size_percent' => 25,
            'image_x_percent' => 73, 'image_y_percent' => 0,
            'breadcrumb_custom_code' => '<div class="my-crumb">{{breadcrumb}}</div>',
            'breadcrumb_font_family' => 'tahoma', 'breadcrumb_font_percent' => 105,
            'title_custom_code' => '<section class="my-title"><h1>{{title}}</h1><p>{{excerpt}}</p>{{cta}}</section>',
        ], $extra));
    }

    public function test_whole_page_placeholders_preserve_customization(): void
    {
        $this->makeProduct([
            'custom_code_mode' => 'replace',
            'custom_code' => '<main>{{breadcrumb}}{{image}}{{title_section}}</main>',
        ]);
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        // breadcrumb custom code + font settings survive whole-page code
        $this->assertStringContainsString('my-crumb', $html);
        // image free geometry exactly as default: grid 73% 25% 2%, cover classes/data
        $this->assertStringContainsString('grid-template-columns:73% 25% 2%', $html);
        $this->assertStringContainsString('data-product-image-position="free"', $html);
        $this->assertStringContainsString('data-product-image-percent="25"', $html);
        // title section custom code survives
        $this->assertStringContainsString('my-title', $html);
        $this->assertStringContainsString('سنگ شکن BNSA', $html);
    }

    public function test_default_page_still_renders_same_sections(): void
    {
        $this->makeProduct();
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString('my-crumb', $html);
        $this->assertStringContainsString('my-title', $html);
        $this->assertStringContainsString('grid-template-columns:73% 25% 2%', $html);
    }

    public function test_absolute_comments_aside_code_renders_at_page_level(): void
    {
        $code = '<style>.arman-comments-box{position:absolute;left:1.2rem;top:13.5rem;width:340px}</style>'
            . '<aside class="arman-comments-box"><h2>نظرات مشتریان</h2>{{comments_list}}</aside>';
        $out = CommentsSectionSettings::render($code, ['title' => 'x', 'comments_list' => '<p>نظر تاییدشده</p>']);
        $this->assertStringContainsString('<aside class="arman-comments-box">', $out);
        $this->assertStringContainsString('position:absolute;left:1.2rem;top:13.5rem', $out);
        $this->assertStringContainsString('نظر تاییدشده', $out);
        // wrapper must not be the containing block (was position:relative at page bottom)
        $this->assertStringContainsString('arman-comments-custom" style="position:static"', $out);
        $this->assertStringNotContainsString('position:relative', $out);
    }

    public function test_comments_code_on_product_page_appears(): void
    {
        $this->makeProduct([
            'comments_custom_code' => '<aside class="arman-comments-box" style="position:absolute;left:1.2rem;top:13.5rem;width:340px"><h2>نظرات مشتریان</h2>{{comments_list}}</aside>',
        ]);
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString('arman-comments-box', $html);
        $this->assertStringContainsString('position:absolute', $html);
    }
}
