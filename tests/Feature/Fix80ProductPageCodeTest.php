<?php
namespace Tests\Feature;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Models\Category;
use App\Models\Media;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Site;
use App\Models\User;
use App\Support\SiteExporter;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** fix80: ONE whole-page code slot for the product page. */
class Fix80ProductPageCodeTest extends TestCase
{
    use RefreshDatabase;
    private Category $cat;
    protected function setUp(): void
    {
        parent::setUp();
        Setting::set('commerce_mode', 'quote');
        Setting::set('commerce_quote_enabled', '1');
        $this->cat = Category::create(['name' => 'سنگ شکن', 'slug' => 'sang-shekan', 'usage' => 'both']);
    }
    private function makeProduct(array $extra = []): Product
    {
        $cover = Media::create(['filename' => 'bnsa.png', 'path' => 'media/bnsa.png', 'mime_type' => 'image/png', 'size' => 1234]);
        return Product::create(array_merge([
            'title' => 'سنگ شکن BNSA', 'slug' => 'sang-shekan-bnsa',
            'excerpt' => 'خلاصه دستگاه', 'description' => '<p>توضیح کامل دستگاه</p>',
            'specs' => [['label' => 'نوع دستگاه', 'value' => 'کوبیت']],
            'sku' => 'mihan-bnsa', 'category_id' => $this->cat->id, 'cover_media_id' => $cover->id,
            'is_published' => true, 'quote_enabled' => true, 'image_position' => 'top-right',
        ], $extra));
    }
    private function makeRelated(): Product
    {
        return Product::create([
            'title' => 'سنگ شکن فکی', 'slug' => 'sang-shekan-faki',
            'excerpt' => 'مرتبط', 'category_id' => $this->cat->id,
            'is_published' => true, 'quote_enabled' => true,
        ]);
    }

    public function test_whole_page_code_renders_all_placeholders(): void
    {
        $this->makeProduct([
            'custom_code_mode' => 'replace',
            'custom_code' => '<style>.my-page{background:#fff7ed}@import "x.css";</style>'
                . '<main class="my-page" onclick="alert(1)">{{breadcrumb}}{{image}}'
                . '<h1>{{title}}</h1><span>{{category}}</span><span>{{sku}}</span>'
                . '<p>{{excerpt}}</p><div>{{description}}</div>{{specs}}{{cta}}'
                . '<p>{{price_note}}</p>{{rfq_form}}{{related}}{{comments}}</main>'
                . '<script>alert(2)</script><?php echo 1; ?>',
        ]);
        $this->makeRelated();
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString('arman-product-page-custom', $html);
        $this->assertStringContainsString('my-page', $html);
        $this->assertStringContainsString('سنگ شکن BNSA', $html);
        $this->assertStringContainsString('mihan-bnsa', $html);
        $this->assertStringContainsString('خلاصه دستگاه', $html);
        $this->assertStringContainsString('توضیح کامل دستگاه', $html);
        $this->assertStringContainsString('کوبیت', $html); // specs
        $this->assertStringContainsString('media/bnsa.png', $html); // image
        $this->assertStringContainsString('قیمت این محصول با استعلام اعلام می‌شود.', $html); // price_note
        $this->assertStringContainsString('ثبت درخواست استعلام', $html); // rfq_form
        $this->assertStringContainsString('سنگ شکن فکی', $html); // related
        $this->assertStringNotContainsString('{{title}}', $html);
        $this->assertStringNotContainsString('{{rfq_form}}', $html);
        $this->assertStringNotContainsString('onclick', $html);
        $this->assertStringNotContainsString('alert(2)', $html);
        $this->assertStringNotContainsString('@import', $html);
    }

    public function test_empty_code_falls_back_to_default_page_and_section_slots(): void
    {
        $this->makeProduct(['title_custom_code' => '<section class="my-title"><h1>{{title}}</h1></section>']);
        $this->makeRelated();
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringNotContainsString('arman-product-page-custom', $html);
        $this->assertStringContainsString('my-title', $html); // section slot still works
        $this->assertStringContainsString('ثبت درخواست استعلام', $html);
        $this->assertStringContainsString('محصولات مرتبط و مکمل', $html);
    }

    public function test_site_default_whole_page_code_and_product_wins(): void
    {
        $this->makeProduct();
        Setting::set('product_page_custom_code', '<main class="site-page"><h1>{{title}}</h1></main>');
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString('site-page', $html);

        Product::where('slug', 'sang-shekan-bnsa')->update([
            'custom_code_mode' => 'replace',
            'custom_code' => '<main class="own-page"><h1>{{title}}</h1></main>',
        ]);
        \Illuminate\Support\Facades\Cache::flush(); // guest page cache
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString('own-page', $html);
        $this->assertStringNotContainsString('site-page', $html);
    }

    public function test_save_via_edit_form_and_export(): void
    {
        $site = Site::create(['name' => 'میهن', 'domain' => 'mihansangshekan.com', 'is_primary' => false, 'is_active' => true]);
        $product = $this->makeProduct(['site_id' => $site->id]);
        Setting::set("site:{$site->id}:product_page_custom_code", '<main>{{title}}</main>');
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->assertSee('کد کل صفحه محصول')
            ->fillForm([
                'custom_code_mode' => 'replace',
                'custom_code' => '<main class="saved-page">{{title}}{{comments}}</main>',
            ])
            ->call('save')->assertHasNoFormErrors();
        $fresh = $product->fresh();
        $this->assertSame('replace', $fresh->custom_code_mode);
        $this->assertSame('<main class="saved-page">{{title}}{{comments}}</main>', $fresh->custom_code);

        $data = SiteExporter::siteData($site, 'mihansangshekan.com');
        $row = collect($data['tables']['products'] ?? [])->firstWhere('slug', 'sang-shekan-bnsa');
        $this->assertSame('<main class="saved-page">{{title}}{{comments}}</main>', $row['custom_code']);
        $this->assertSame('<main>{{title}}</main>', $data['settings']['product_page_custom_code']['value'] ?? null);
    }
}
