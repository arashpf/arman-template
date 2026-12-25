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

/** fix77: per-product custom code for description section + rich-text JSON rendering. */
class Fix77DescriptionSectionCodeTest extends TestCase
{
    use RefreshDatabase;
    private function makeProduct(array $extra = []): Product
    {
        $cat = Category::create(['name' => 'سنگ شکن', 'slug' => 'sang-shekan', 'usage' => 'both']);
        return Product::create(array_merge([
            'title' => 'سنگ شکن BNSA', 'slug' => 'sang-shekan-bnsa',
            'excerpt' => 'خلاصه', 'description' => '<p>توضیحات کامل دستگاه</p>',
            'specs' => [['label' => 'نوع دستگاه', 'value' => 'سنگ‌شکن ضربه‌ای']],
            'sku' => 'mihan-bnsa', 'category_id' => $cat->id,
            'is_published' => true, 'image_position' => 'top-right',
        ], $extra));
    }

    public function test_placeholders_and_sanitization(): void
    {
        $this->makeProduct(['description_custom_code' =>
            '<style>.my-desc{background:#fff7ed}@import "x.css";</style>'
            . '<section class="my-desc" onclick="alert(1)"><h2>توضیحات {{title}}</h2>{{description}}{{specs}}</section>'
            . '<script>alert(2)</script><?php echo 1; ?>']);
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString('arman-description-custom', $html);
        $this->assertStringContainsString('.my-desc{background:#fff7ed}', $html);
        $this->assertStringContainsString('توضیحات سنگ شکن BNSA', $html);
        $this->assertStringContainsString('توضیحات کامل دستگاه', $html);
        $this->assertStringContainsString('arman-specs-table', $html);
        $this->assertStringContainsString('سنگ‌شکن ضربه‌ای', $html);
        $this->assertStringNotContainsString('onclick', $html);
        $this->assertStringNotContainsString('alert(2)', $html);
        $this->assertStringNotContainsString('@import', $html);
        $this->assertStringNotContainsString('{{description}}', $html);
    }

    public function test_empty_default_and_site_code_fallback(): void
    {
        $this->makeProduct();
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString('توضیحات کامل دستگاه', $html);
        $this->assertStringContainsString('مشخصات فنی', $html);
        $this->assertStringNotContainsString('arman-description-custom', $html);

        Setting::set('description_custom_code', '<section class="site-desc"><h2>{{title}}</h2>{{description}}</section>');
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString('site-desc', $html);
        $this->assertStringContainsString('توضیحات کامل دستگاه', $html);
    }

    public function test_rich_text_json_description_renders_as_html(): void
    {
        $json = json_encode(['type' => 'doc', 'content' => [
            ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => [['type' => 'text', 'text' => 'معرفی دستگاه']]],
            ['type' => 'paragraph', 'content' => [
                ['type' => 'text', 'text' => 'متن '],
                ['type' => 'text', 'text' => 'پررنگ', 'marks' => [['type' => 'bold']]],
            ]],
        ]], JSON_UNESCAPED_UNICODE);
        $this->makeProduct(['description' => $json]);
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString('<h2>معرفی دستگاه</h2>', $html);
        $this->assertStringContainsString('<strong>پررنگ</strong>', $html);
        $this->assertStringNotContainsString('"type":"doc"', $html);
    }

    public function test_save_via_edit_form_and_export(): void
    {
        $site = Site::create(['name' => 'میهن', 'domain' => 'mihansangshekan.com', 'is_primary' => false, 'is_active' => true]);
        $product = $this->makeProduct(['site_id' => $site->id]);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->fillForm(['description_custom_code' => '<section><h2>{{title}}</h2>{{description}}{{specs}}</section>'])
            ->call('save')->assertHasNoFormErrors();
        $this->assertSame('<section><h2>{{title}}</h2>{{description}}{{specs}}</section>', $product->fresh()->description_custom_code);

        $data = SiteExporter::siteData($site, 'mihansangshekan.com');
        $row = collect($data['tables']['products'] ?? [])->firstWhere('slug', 'sang-shekan-bnsa');
        $this->assertSame('<section><h2>{{title}}</h2>{{description}}{{specs}}</section>', $row['description_custom_code']);
    }
}
