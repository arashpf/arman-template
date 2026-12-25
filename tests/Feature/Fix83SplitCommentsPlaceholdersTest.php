<?php
namespace Tests\Feature;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** fix83: {{comments_list}} and {{comment_form}} split; {{comments}} keeps both. */
class Fix83SplitCommentsPlaceholdersTest extends TestCase
{
    use RefreshDatabase;
    private function makeProduct(array $extra = []): Product
    {
        $cat = Category::create(['name' => 'سنگ شکن', 'slug' => 'sang-shekan', 'usage' => 'both']);
        $p = Product::create(array_merge([
            'title' => 'سنگ شکن BNSA', 'slug' => 'sang-shekan-bnsa',
            'excerpt' => 'خلاصه', 'description' => '<p>توضیح</p>',
            'sku' => 'mihan-bnsa', 'category_id' => $cat->id,
            'is_published' => true, 'image_position' => 'top-right',
        ], $extra));
        Comment::create(['commentable_type' => Product::class, 'commentable_id' => $p->id,
            'name' => 'مشتری راضی', 'body' => 'دستگاه عالی بود', 'status' => 'approved']);
        Comment::create(['commentable_type' => Product::class, 'commentable_id' => $p->id,
            'name' => 'در انتظار', 'body' => 'نظر تاییدنشده', 'status' => 'pending']);
        return $p;
    }

    public function test_whole_page_list_and_form_separately(): void
    {
        $this->makeProduct([
            'custom_code_mode' => 'replace',
            'custom_code' => '<main><aside>{{comments_list}}</aside><h1>MARKER-TITLE {{title}}</h1><section>{{comment_form}}</section></main>',
        ]);
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString('دستگاه عالی بود', $html);
        $this->assertStringNotContainsString('نظر تاییدنشده', $html);
        $this->assertStringContainsString('ثبت نظر', $html);
        $this->assertStringNotContainsString('{{comments_list}}', $html);
        $this->assertStringNotContainsString('{{comment_form}}', $html);
        // list appears before title, form after (separate placement works)
        $this->assertLessThan(strpos($html, 'MARKER-TITLE'), strpos($html, 'دستگاه عالی بود'));
        $this->assertGreaterThan(strpos($html, 'MARKER-TITLE'), strpos($html, 'ثبت نظر'));
    }

    public function test_comments_section_code_split_and_combined(): void
    {
        $this->makeProduct(['comments_custom_code' =>
            '<div>{{comments_list}}</div><div>{{comment_form}}</div>']);
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString('دستگاه عالی بود', $html);
        $this->assertStringContainsString('ثبت نظر', $html);
        $this->assertStringNotContainsString('{{comments_list}}', $html);
    }

    public function test_list_only_no_form_and_default_unchanged(): void
    {
        $this->makeProduct(['comments_custom_code' => '<div>{{comments_list}}</div>']);
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString('دستگاه عالی بود', $html);
        $this->assertStringNotContainsString('ثبت نظر', $html);
    }
}
