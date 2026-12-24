<?php
namespace Tests\Feature;
use App\Models\Product;
use App\Support\CustomCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class Fix41HeaderProductStripTest extends TestCase
{
    use RefreshDatabase;

    private string $header = '<header class="mss-header"><div class="mss-strip"><div class="mss-strip-in">'
        .'<a href="/products">قدیمی</a></div></div></header>';

    public function test_published_products_fill_strip_with_own_links(): void
    {
        Product::create(['title' => 'سنگ‌شکن فکی', 'is_published' => true]);
        Product::create(['title' => 'محصول جدید', 'is_published' => true]);
        Product::create(['title' => 'پیش‌نویس مخفی', 'is_published' => false]);

        $html = CustomCode::renderHeader($this->header);

        $this->assertStringNotContainsString('قدیمی', $html);
        $this->assertStringContainsString('سنگ‌شکن فکی', $html);
        $this->assertStringContainsString('محصول جدید', $html);
        $this->assertStringNotContainsString('پیش‌نویس مخفی', $html);
        $this->assertMatchesRegularExpression('#href="/products/[^"]+"#', $html);
        // Two identical halves keep the marquee loop seamless.
        $this->assertGreaterThanOrEqual(2, substr_count($html, 'محصول جدید'));
        $this->assertSame(0, substr_count($html, 'محصول جدید') % 2);
    }

    public function test_no_products_keeps_safe_fallback_link(): void
    {
        $html = CustomCode::renderHeader($this->header);
        $this->assertStringContainsString('href="/products"', $html);
        $this->assertStringContainsString('مشاهده محصولات', $html);
    }

    public function test_header_without_strip_and_php_tags_unchanged(): void
    {
        $this->assertSame('<b>x</b>', CustomCode::renderHeader('<b>x</b>'));
        $this->assertStringNotContainsString('<?php', CustomCode::renderHeader('<?php echo 1; ?>'.$this->header));
        $layout = file_get_contents(resource_path('views/front/layouts/app.blade.php'));
        $this->assertStringContainsString('CustomCode::renderHeader', $layout);
    }
}
