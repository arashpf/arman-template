<?php
namespace Tests\Feature;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Models\Article;
use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Site;
use App\Models\User;
use App\Support\SiteExporter;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** fix75: per-page custom code for title/excerpt/CTA section. */
class Fix75TitleSectionCodeTest extends TestCase
{
    use RefreshDatabase;
    private function makeProduct(array $extra = []): Product
    {
        $cat = Category::create(['name' => 'سنگ شکن', 'slug' => 'sang-shekan', 'usage' => 'both']);
        return Product::create(array_merge([
            'title' => 'سنگ شکن BNSA', 'slug' => 'sang-shekan-bnsa',
            'excerpt' => 'سنگ‌شکن صنعتی برای خردایش.', 'description' => '<p>توضیح</p>',
            'sku' => 'mihan-bnsa', 'category_id' => $cat->id,
            'is_published' => true, 'image_position' => 'top-right',
        ], $extra));
    }

    public function test_placeholders_and_sanitization(): void
    {
        Setting::set('commerce_quote_enabled', '1');
        $this->makeProduct(['title_custom_code' =>
            '<style>.my-title{background:#111827}@import "x.css";</style>'
            . '<div class="my-title" onclick="alert(1)"><span>{{category}} · {{sku}}</span>'
            . '<h1>{{title}}</h1><p>{{excerpt}}</p><p>{{price_note}}</p>{{cta}}</div>'
            . '<script>alert(2)</script><?php echo 1; ?>']);
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString('arman-title-custom', $html);
        $this->assertStringContainsString('.my-title{background:#111827}', $html);
        $this->assertStringContainsString('سنگ شکن · mihan-bnsa', $html);
        $this->assertStringContainsString('<h1>سنگ شکن BNSA</h1>', $html);
        $this->assertStringContainsString('سنگ‌شکن صنعتی برای خردایش.', $html);
        $this->assertStringContainsString('href="#quote"', $html);
        $this->assertStringNotContainsString('onclick', $html);
        $this->assertStringNotContainsString('alert(2)', $html);
        $this->assertStringNotContainsString('@import', $html);
        $this->assertStringNotContainsString('{{title}}', $html);
        $this->assertStringNotContainsString('{{cta}}', $html);
    }

    public function test_empty_default_and_site_code_fallback(): void
    {
        $this->makeProduct();
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString('<h1>سنگ شکن BNSA</h1>', $html);
        $this->assertStringNotContainsString('arman-title-custom', $html);

        Setting::set('title_custom_code', '<div class="site-title"><h1>{{title}}</h1></div>');
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString('site-title', $html);
    }

    public function test_article_and_page_title_code(): void
    {
        Article::create(['title' => 'مقاله تست', 'slug' => 'test-article', 'excerpt' => 'خلاصه مقاله',
            'body' => '<p>متن</p>', 'is_published' => true,
            'title_custom_code' => '<div class="art-title"><h1>{{title}}</h1><p>{{excerpt}}</p></div>']);
        $html = $this->get('/articles/test-article')->assertOk()->getContent();
        $this->assertStringContainsString('art-title', $html);
        $this->assertStringContainsString('خلاصه مقاله', $html);

        Page::create(['title' => 'درباره ما', 'slug' => 'about', 'excerpt' => 'خلاصه برگه',
            'body' => '<p>متن</p>', 'is_published' => true,
            'title_custom_code' => '<div class="page-title"><h1>{{title}}</h1></div>']);
        $html = $this->get('/page/about')->assertOk()->getContent();
        $this->assertStringContainsString('page-title', $html);
    }

    public function test_save_via_edit_form_and_export(): void
    {
        $site = Site::create(['name' => 'میهن', 'domain' => 'mihansangshekan.com', 'is_primary' => false, 'is_active' => true]);
        $product = $this->makeProduct(['site_id' => $site->id]);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->fillForm(['title_custom_code' => '<div><h1>{{title}}</h1>{{cta}}</div>'])
            ->call('save')->assertHasNoFormErrors();
        $this->assertSame('<div><h1>{{title}}</h1>{{cta}}</div>', $product->fresh()->title_custom_code);

        $data = SiteExporter::siteData($site, 'mihansangshekan.com');
        $row = collect($data['tables']['products'] ?? [])->firstWhere('slug', 'sang-shekan-bnsa');
        $this->assertSame('<div><h1>{{title}}</h1>{{cta}}</div>', $row['title_custom_code']);
    }
}
