<?php
namespace Tests\Feature;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Site;
use App\Models\User;
use App\Support\SiteExporter;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** fix76: per-product custom code for comments/reviews section. */
class Fix76CommentsSectionCodeTest extends TestCase
{
    use RefreshDatabase;
    private function makeProduct(array $extra = []): Product
    {
        $cat = Category::create(['name' => 'سنگ شکن', 'slug' => 'sang-shekan', 'usage' => 'both']);
        return Product::create(array_merge([
            'title' => 'سنگ شکن BNSA', 'slug' => 'sang-shekan-bnsa',
            'excerpt' => 'خلاصه', 'description' => '<p>توضیح</p>',
            'sku' => 'mihan-bnsa', 'category_id' => $cat->id,
            'is_published' => true, 'image_position' => 'top-right',
        ], $extra));
    }
    private function addComments(Product $p): void
    {
        Comment::create(['commentable_type' => Product::class, 'commentable_id' => $p->id,
            'name' => 'مشتری راضی', 'body' => 'دستگاه عالی بود', 'status' => 'approved']);
        Comment::create(['commentable_type' => Product::class, 'commentable_id' => $p->id,
            'name' => 'در انتظار', 'body' => 'نظر تاییدنشده', 'status' => 'pending']);
    }

    public function test_placeholders_approved_only_and_sanitization(): void
    {
        $p = $this->makeProduct(['comments_custom_code' =>
            '<style>.my-comments{background:#fff7ed}@import "x.css";</style>'
            . '<section class="my-comments" onclick="alert(1)"><h2>نظرات {{title}}</h2>{{comments}}</section>'
            . '<script>alert(2)</script><?php echo 1; ?>']);
        $this->addComments($p);
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString('arman-comments-custom', $html);
        $this->assertStringContainsString('.my-comments{background:#fff7ed}', $html);
        $this->assertStringContainsString('نظرات سنگ شکن BNSA', $html);
        $this->assertStringContainsString('دستگاه عالی بود', $html);
        $this->assertStringNotContainsString('نظر تاییدنشده', $html);
        $this->assertStringContainsString('ثبت نظر', $html);
        $this->assertStringNotContainsString('onclick', $html);
        $this->assertStringNotContainsString('alert(2)', $html);
        $this->assertStringNotContainsString('@import', $html);
        $this->assertStringNotContainsString('{{comments}}', $html);
    }

    public function test_empty_default_and_site_code_fallback(): void
    {
        $p = $this->makeProduct();
        $this->addComments($p);
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString('دستگاه عالی بود', $html);
        $this->assertStringNotContainsString('arman-comments-custom', $html);

        Setting::set('comments_custom_code', '<section class="site-comments"><h2>{{title}}</h2>{{comments}}</section>');
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString('site-comments', $html);
        $this->assertStringContainsString('دستگاه عالی بود', $html);
    }

    public function test_save_via_edit_form_and_export(): void
    {
        $site = Site::create(['name' => 'میهن', 'domain' => 'mihansangshekan.com', 'is_primary' => false, 'is_active' => true]);
        $product = $this->makeProduct(['site_id' => $site->id]);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->fillForm(['comments_custom_code' => '<section><h2>{{title}}</h2>{{comments}}</section>'])
            ->call('save')->assertHasNoFormErrors();
        $this->assertSame('<section><h2>{{title}}</h2>{{comments}}</section>', $product->fresh()->comments_custom_code);

        $data = SiteExporter::siteData($site, 'mihansangshekan.com');
        $row = collect($data['tables']['products'] ?? [])->firstWhere('slug', 'sang-shekan-bnsa');
        $this->assertSame('<section><h2>{{title}}</h2>{{comments}}</section>', $row['comments_custom_code']);
    }
}
