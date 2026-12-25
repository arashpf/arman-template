<?php
namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** fix65: professional shared breadcrumb — readable 15px bar above the
 *  title, chevron separators, current item emphasized, crisp text.
 *  User screenshot: tiny pixelated «خانه / محصولات / سنگ شکن / …» in a
 *  bad place on the product page. */
class Fix65BreadcrumbTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_page_breadcrumb_bar_above_title(): void
    {
        $category = Category::create(['name' => 'سنگ شکن', 'slug' => 'sang-shekan']);
        Product::create([
            'title' => 'سنگ شکن BNSA', 'slug' => 'sang-shekan-bnsa',
            'excerpt' => 'سنگ‌شکن صنعتی.', 'description' => '<p>توضیح</p>',
            'category_id' => $category->id, 'is_published' => true,
        ]);

        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();

        $this->assertStringContainsString('class="arman-breadcrumb arman-breadcrumb--medium arman-breadcrumb--pos-top-right"', $html);
        $this->assertStringContainsString('font-size:14px', $html);
        $this->assertStringContainsString('background:#fff7ed', $html); // fix69 plain text
        $this->assertStringContainsString('aria-current="page">سنگ شکن BNSA</span>', $html);
        $this->assertStringContainsString('arman-breadcrumb-sep"><svg', $html);
        // Order: خانه -> محصولات -> سنگ شکن -> current, before the <h1>.
        $nav = strpos($html, 'arman-breadcrumb arman-breadcrumb--');
        $this->assertLessThan(strpos($html, '<h1>'), $nav);
        $crumbs = substr($html, $nav, strpos($html, '</nav>', $nav) - $nav);
        $this->assertLessThan(strpos($crumbs, 'محصولات'), strpos($crumbs, 'خانه'));
        $this->assertLessThan(strpos($crumbs, 'aria-current'), strpos($crumbs, '>سنگ شکن</a>'));
        // Old tiny plain-text breadcrumb is gone.
        $this->assertStringNotContainsString('aria-label="مسیر صفحه" class="text-sm"', $html);
    }

    public function test_article_page_uses_same_breadcrumb(): void
    {
        Article::create([
            'title' => 'مقاله نمونه', 'slug' => 'sample-article',
            'body' => '<p>متن</p>', 'is_published' => true,
        ]);

        $html = $this->get('/articles/sample-article')->assertOk()->getContent();
        $this->assertStringContainsString('class="arman-breadcrumb arman-breadcrumb--medium arman-breadcrumb--pos-top-right"', $html);
        $this->assertStringContainsString('aria-current="page">مقاله نمونه</span>', $html);
        $this->assertStringNotContainsString('بازگشت به مقالات', $html);
    }

    public function test_industries_breadcrumb_delegates_to_shared_partial(): void
    {
        $partial = file_get_contents(resource_path('views/industries/partials/breadcrumbs.blade.php'));
        $this->assertStringContainsString("front.partials.breadcrumb", $partial);
        $this->assertStringNotContainsString('text-sm', $partial);
    }
}
