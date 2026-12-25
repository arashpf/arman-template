<?php
namespace Tests\Feature;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** fix73: RTL chevron separator + industrial-light cream pill default. */
class Fix73BreadcrumbDesignTest extends TestCase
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

    public function test_default_is_cream_pill_with_rtl_chevron_and_home_accent(): void
    {
        $this->makeProduct();
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        // cream pill via site primary color variable
        $this->assertStringContainsString('background:#fff7ed', $html);
        $this->assertStringContainsString('color-mix(in srgb,var(--primary,#ea580c) 7%,#fffaf5)', $html);
        $this->assertStringContainsString('border-radius:999px', $html);
        $this->assertStringContainsString('box-shadow:0 6px 18px', $html);
        // home accent + muted links + bold current
        $this->assertStringContainsString('li:first-child a::before{content:"⌂";color:var(--primary,#ea580c)', $html);
        $this->assertStringContainsString('.arman-breadcrumb a{color:#78716c', $html);
        $this->assertStringContainsString('[aria-current="page"]{color:#1c1917;font-weight:800', $html);
        // correct RTL separator, wrong-direction chevron absent, no flipping
        $this->assertStringContainsString('arman-breadcrumb-sep"><svg', $html);
        $this->assertStringNotContainsString('arman-breadcrumb-sep">›</span>', $html);
        $this->assertStringNotContainsString('scaleX(-1)', $html);
    }

    public function test_custom_code_placeholder_inherits_rtl_separator(): void
    {
        $this->makeProduct(['breadcrumb_custom_code' => '<div class="my-bc">{{breadcrumb}}</div>']);
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString('class="arman-breadcrumb-sep"><svg', $html);
        $this->assertStringNotContainsString('class="arman-breadcrumb-sep">›</span>', $html);
        $this->assertStringContainsString('.arman-breadcrumb-sep{color:var(--primary,#ea580c)', $html);
    }
}
