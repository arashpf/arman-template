<?php
namespace Tests\Feature;
use App\Models\Product;
use App\Support\BreadcrumbSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** fix74: breadcrumb separator is a left-pointing SVG chevron, not text. */
class Fix74BreadcrumbSvgChevronTest extends TestCase
{
    use RefreshDatabase;
    private function makeProduct(array $extra = []): Product
    {
        return Product::create(array_merge([
            'title' => 'سنگ شکن BNSA', 'slug' => 'sang-shekan-bnsa',
            'excerpt' => 'سنگ‌شکن صنعتی.', 'description' => '<p>توضیح</p>',
            'is_published' => true, 'image_position' => 'top-right',
        ], $extra));
    }

    public function test_separator_is_left_pointing_svg_without_text_chevron(): void
    {
        $sep = BreadcrumbSettings::separatorHtml();
        // apex at x=5 (left), arms at x=10 => points LEFT explicitly
        $this->assertStringContainsString('<path d="M10 3 5 8l5 5"', $sep);
        $this->assertStringContainsString('aria-hidden="true"', $sep);
        $this->assertStringNotContainsString('‹', $sep);
        $this->assertStringNotContainsString('›', $sep);

        $this->makeProduct();
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString('class="arman-breadcrumb-sep"><svg', $html);
        $this->assertStringContainsString('M10 3 5 8l5 5', $html);
        $this->assertStringNotContainsString('arman-breadcrumb-sep">‹</span>', $html);
        $this->assertStringNotContainsString('arman-breadcrumb-sep">›</span>', $html);
        // fix73 cream pill kept
        $this->assertStringContainsString('background:#fff7ed', $html);
        $this->assertStringContainsString('border-radius:999px', $html);
    }

    public function test_custom_code_and_canvas_use_svg_chevron(): void
    {
        $this->makeProduct(['breadcrumb_custom_code' => '<div class="my-bc">{{breadcrumb}}</div>']);
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString('class="arman-breadcrumb-sep"><svg', $html);
        $this->assertStringNotContainsString('arman-breadcrumb-sep">‹</span>', $html);

        $canvas = file_get_contents(resource_path('views/filament/forms/breadcrumb-free-editor.blade.php'));
        $this->assertStringContainsString('M10 3 5 8l5 5', $canvas);
        $this->assertStringNotContainsString('>‹</span>', $canvas);
    }
}
