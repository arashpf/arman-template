<?php
namespace Tests\Feature;
use App\Models\Category;
use App\Models\Media;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** fix85: «حفظ بالای صفحه و کد بقیه صفحه» — breadcrumb/title/image
 *  already coded in their own sections stay exactly as default top;
 *  user code renders only below, no duplication/reapply. */
class Fix85KeepTopRestCodeTest extends TestCase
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
            'excerpt' => 'خلاصه دستگاه', 'description' => '<p>توضیح پیش‌فرض</p>',
            'sku' => 'mihan-bnsa', 'category_id' => $cat->id, 'cover_media_id' => $cover->id,
            'is_published' => true, 'quote_enabled' => true,
            'image_position' => 'free', 'image_size_percent' => 25,
            'image_x_percent' => 73, 'image_y_percent' => 0,
            'breadcrumb_custom_code' => '<div class="my-crumb">{{breadcrumb}}</div>',
            'title_custom_code' => '<section class="my-title"><h1>{{title}}</h1><p>{{excerpt}}</p>{{cta}}</section>',
        ], $extra));
    }

    public function test_keep_top_renders_default_top_then_rest_code_only(): void
    {
        $this->makeProduct([
            'custom_code_mode' => 'keep_top',
            'custom_code' => '<aside class="rest-comments">{{comments_list}}</aside>'
                . '<section class="rest-desc">توضیحات کامل {{title}}</section>'
                . '<section class="rest-related">{{related}}</section>'
                . '<section class="rest-form">{{comment_form}}</section>',
        ]);
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        // default top exactly: breadcrumb code, free image geometry, title code
        $this->assertStringContainsString('my-crumb', $html);
        $this->assertStringContainsString('grid-template-columns:73% 25% 2%', $html);
        $this->assertStringContainsString('my-title', $html);
        // rest code below top
        $this->assertStringContainsString('rest-comments', $html);
        $this->assertStringContainsString('rest-desc', $html);
        $this->assertStringContainsString('rest-related', $html);
        $this->assertStringContainsString('rest-form', $html);
        $this->assertLessThan(strpos($html, 'rest-desc'), strpos($html, 'my-title'));
        // no duplication: top sections appear once, default below sections gone
        $this->assertSame(1, substr_count($html, 'my-crumb'));
        $this->assertSame(1, substr_count($html, 'my-title'));
        // top grid + cover both carry the attribute in the default page too
        $this->assertSame(2, substr_count($html, 'data-product-image-position="free"'));
        $this->assertStringNotContainsString('توضیح پیش‌فرض', $html);
        $this->assertStringNotContainsString('درخواست استعلام قیمت</h2>', $html);
        // static wrapper so absolute comments box anchors to page top
        $this->assertStringContainsString('arman-product-page-custom" style="position:static"', $html);
    }

    public function test_keep_top_code_cannot_reapply_top_placeholders(): void
    {
        $this->makeProduct([
            'custom_code_mode' => 'keep_top',
            'custom_code' => '<div class="rest">{{breadcrumb}}{{image}}{{title_section}}بقیه صفحه</div>',
        ]);
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString('بقیه صفحه', $html);
        $this->assertSame(1, substr_count($html, 'my-crumb'));
        $this->assertSame(1, substr_count($html, 'my-title'));
        // top grid + cover both carry the attribute in the default page too
        $this->assertSame(2, substr_count($html, 'data-product-image-position="free"'));
    }

    public function test_keep_top_ignores_site_whole_page_code(): void
    {
        Setting::set('product_page_custom_code', '<main class="site-whole">{{title}}</main>');
        $this->makeProduct([
            'custom_code_mode' => 'keep_top',
            'custom_code' => '<section class="rest-only">فقط بقیه</section>',
        ]);
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringNotContainsString('site-whole', $html);
        $this->assertStringContainsString('rest-only', $html);
        $this->assertStringContainsString('my-title', $html);
    }

    public function test_existing_modes_unchanged(): void
    {
        // replace still whole page
        $this->makeProduct([
            'custom_code_mode' => 'replace',
            'custom_code' => '<main class="whole">{{breadcrumb}}{{image}}{{title_section}}</main>',
        ]);
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString('whole', $html);
        $this->assertStringContainsString('my-title', $html);
    }

    public function test_inject_still_appends_and_keep_top_not_double_rendered(): void
    {
        $this->makeProduct([
            'custom_code_mode' => 'keep_top',
            'custom_code' => '<section class="rest-once">یک بار</section>',
        ]);
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, 'rest-once'));

    }

    public function test_inject_mode_unchanged(): void
    {
        $this->makeProduct([
            'custom_code_mode' => 'inject',
            'custom_code' => '<div class="injected-once">تزریقی</div>',
        ]);
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, 'injected-once'));
        $this->assertStringContainsString('توضیح پیش‌فرض', $html);
    }
}
