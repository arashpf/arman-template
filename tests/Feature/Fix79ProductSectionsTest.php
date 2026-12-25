<?php
namespace Tests\Feature;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Site;
use App\Models\User;
use App\Support\SiteExporter;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** fix79: delete/customize price note, RFQ form, related products. */
class Fix79ProductSectionsTest extends TestCase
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
        return Product::create(array_merge([
            'title' => 'سنگ شکن BNSA', 'slug' => 'sang-shekan-bnsa',
            'excerpt' => 'خلاصه', 'description' => '<p>توضیح</p>',
            'sku' => 'mihan-bnsa', 'category_id' => $this->cat->id,
            'is_published' => true, 'quote_enabled' => true,
            'image_position' => 'top-right',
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

    public function test_defaults_show_all_sections(): void
    {
        $this->makeProduct(); $this->makeRelated();
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString('قیمت این محصول با استعلام اعلام می‌شود.', $html);
        $this->assertStringContainsString('ثبت درخواست استعلام', $html);
        $this->assertStringContainsString('محصولات مرتبط و مکمل', $html);
        $this->assertStringContainsString('سنگ شکن فکی', $html);
    }

    public function test_per_product_off_hides_sections_entirely(): void
    {
        $this->makeProduct(['price_note_enabled' => '0', 'rfq_enabled' => '0', 'related_enabled' => '0']);
        $this->makeRelated();
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringNotContainsString('قیمت این محصول با استعلام اعلام می‌شود.', $html);
        $this->assertStringNotContainsString('ثبت درخواست استعلام', $html);
        $this->assertStringNotContainsString('محصولات مرتبط و مکمل', $html);
    }

    public function test_site_off_and_product_override_wins(): void
    {
        $this->makeProduct(['rfq_enabled' => '1']); $this->makeRelated();
        Setting::set('product_price_note_enabled', '0');
        Setting::set('product_rfq_enabled', '0');
        Setting::set('product_related_enabled', '0');
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringNotContainsString('قیمت این محصول با استعلام اعلام می‌شود.', $html);
        $this->assertStringContainsString('ثبت درخواست استعلام', $html); // product روشن wins
        $this->assertStringNotContainsString('محصولات مرتبط و مکمل', $html);
    }

    public function test_custom_code_placeholders_and_sanitization(): void
    {
        $this->makeProduct([
            'rfq_custom_code' => '<style>.my-rfq{background:#fff7ed}@import "x.css";</style>'
                . '<section class="my-rfq" onclick="alert(1)"><h2>استعلام {{title}}</h2>{{rfq_form}}</section>'
                . '<script>alert(2)</script><?php echo 1; ?>',
            'related_custom_code' => '<section class="my-related"><h2>مرتبط با {{title}}</h2>{{related}}</section>',
        ]);
        $this->makeRelated();
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString('arman-rfq_form-custom', $html);
        $this->assertStringContainsString('استعلام سنگ شکن BNSA', $html);
        $this->assertStringContainsString('ثبت درخواست استعلام', $html);
        $this->assertStringContainsString('arman-related-custom', $html);
        $this->assertStringContainsString('مرتبط با سنگ شکن BNSA', $html);
        $this->assertStringContainsString('سنگ شکن فکی', $html);
        $this->assertStringNotContainsString('onclick', $html);
        $this->assertStringNotContainsString('alert(2)', $html);
        $this->assertStringNotContainsString('@import', $html);
        $this->assertStringNotContainsString('{{rfq_form}}', $html);
        $this->assertStringNotContainsString('{{related}}', $html);
    }

    public function test_site_code_fallback(): void
    {
        $this->makeProduct(); $this->makeRelated();
        Setting::set('rfq_custom_code', '<section class="site-rfq"><h2>{{title}}</h2>{{rfq_form}}</section>');
        Setting::set('related_custom_code', '<section class="site-related">{{related}}</section>');
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString('site-rfq', $html);
        $this->assertStringContainsString('site-related', $html);
        $this->assertStringContainsString('ثبت درخواست استعلام', $html);
    }

    public function test_save_via_edit_form_and_export(): void
    {
        $site = Site::create(['name' => 'میهن', 'domain' => 'mihansangshekan.com', 'is_primary' => false, 'is_active' => true]);
        $product = $this->makeProduct(['site_id' => $site->id]);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->fillForm([
                'price_note_enabled' => '0', 'rfq_enabled' => '0',
                'rfq_custom_code' => '<section>{{rfq_form}}</section>',
                'related_enabled' => '0',
                'related_custom_code' => '<section>{{related}}</section>',
            ])
            ->call('save')->assertHasNoFormErrors();
        $fresh = $product->fresh();
        $this->assertSame('0', (string) $fresh->price_note_enabled);
        $this->assertSame('0', (string) $fresh->rfq_enabled);
        $this->assertSame('<section>{{rfq_form}}</section>', $fresh->rfq_custom_code);
        $this->assertSame('0', (string) $fresh->related_enabled);
        $this->assertSame('<section>{{related}}</section>', $fresh->related_custom_code);

        $data = SiteExporter::siteData($site, 'mihansangshekan.com');
        $row = collect($data['tables']['products'] ?? [])->firstWhere('slug', 'sang-shekan-bnsa');
        $this->assertSame('0', (string) $row['price_note_enabled']);
        $this->assertSame('<section>{{rfq_form}}</section>', $row['rfq_custom_code']);
        $this->assertSame('<section>{{related}}</section>', $row['related_custom_code']);
    }
}
