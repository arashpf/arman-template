<?php
namespace Tests\Feature;

use App\Filament\Resources\Products\Pages\EditProduct;
use App\Models\Article;
use App\Models\Page;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Site;
use App\Models\User;
use App\Support\BreadcrumbSettings;
use App\Support\SiteExporter;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** fix68: breadcrumb is customizable per PAGE, right in that record's
 *  own edit form — record override > per-site customizer > default. */
class Fix68BreadcrumbPerRecordTest extends TestCase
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

    public function test_record_override_wins_over_site_setting(): void
    {
        Setting::set('breadcrumb_enabled', '1', 'theme');
        Setting::set('breadcrumb_position', 'top-right', 'theme');
        Setting::set('breadcrumb_font_size', 'medium', 'theme');
        $this->makeProduct([
            'breadcrumb_position' => 'under-title',
            'breadcrumb_font_size' => 'large',
        ]);

        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString('arman-breadcrumb--pos-under-title', $html);
        $this->assertStringContainsString('arman-breadcrumb--large', $html);
        $this->assertSame(1, substr_count($html, 'aria-label="مسیر صفحه"'));
        $this->assertGreaterThan(strpos($html, '<h1>'), strpos($html, 'aria-label="مسیر صفحه"'));
    }

    public function test_record_can_turn_breadcrumb_off_and_on(): void
    {
        // Site on, this product off.
        Setting::set('breadcrumb_enabled', '1', 'theme');
        $product = $this->makeProduct(['breadcrumb_enabled' => '0']);
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertSame(0, substr_count($html, 'aria-label="مسیر صفحه"'));

        // Site off, this product on.
        Setting::set('breadcrumb_enabled', '0', 'theme');
        $product->update(['breadcrumb_enabled' => '1']);
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, 'aria-label="مسیر صفحه"'));
    }

    public function test_empty_record_falls_back_to_site_then_default(): void
    {
        $product = $this->makeProduct();
        // No site setting either: built-in default.
        $this->assertSame(
            ['enabled' => true, 'position' => 'top-right', 'font_size' => 'medium', 'x_percent' => null, 'y_percent' => null, 'free' => false, 'font_percent' => null, 'font_family' => null, 'custom_code' => null],
            BreadcrumbSettings::resolve($product)
        );
        // Site setting applies when the record is empty/invalid.
        Setting::set('breadcrumb_position', 'top-center', 'theme');
        Setting::set('breadcrumb_font_size', 'small', 'theme');
        $product->update(['breadcrumb_position' => 'bogus', 'breadcrumb_font_size' => 'huge']);
        $resolved = BreadcrumbSettings::resolve($product->fresh());
        $this->assertSame('top-center', $resolved['position']);
        $this->assertSame('small', $resolved['font_size']);

        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString('arman-breadcrumb--pos-top-center', $html);
        $this->assertStringContainsString('arman-breadcrumb--small', $html);
    }

    public function test_edit_product_form_has_section_and_save_persists(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        $product = $this->makeProduct();

        $html = $this->actingAs($admin)
            ->get('/admin/products/'.$product->slug.'/edit')->assertOk()->getContent();
        $this->assertStringContainsString('مسیر صفحه این محصول', $html);
        $this->assertStringContainsString('نمایش مسیر صفحه این محصول', $html);
        $this->assertStringContainsString('جای مسیر صفحه این محصول', $html);
        $this->assertStringContainsString('نوع فونت مسیر صفحه این محصول', $html); // fix69
        $this->assertStringContainsString('اندازه فونت مسیر صفحه', $html);

        Livewire::test(EditProduct::class, ['record' => $product->slug])
            ->fillForm([
                'breadcrumb_enabled' => '1',
                'breadcrumb_position' => 'top-left',
                'breadcrumb_font_size' => 'large',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $fresh = $product->fresh();
        $this->assertSame('1', (string) $fresh->breadcrumb_enabled);
        $this->assertSame('top-left', $fresh->breadcrumb_position);
        $this->assertSame('large', $fresh->breadcrumb_font_size);

        $this->get('/products/sang-shekan-bnsa')->assertOk()
            ->assertSee('arman-breadcrumb--pos-top-left', false)
            ->assertSee('arman-breadcrumb--large', false);
    }

    public function test_customer_panel_same_form_saves_override(): void
    {
        $site = Site::create(['name' => 'میهن', 'domain' => 'm'.uniqid().'.example.com',
            'is_primary' => true, 'is_active' => true]);
        $product = $this->makeProduct(['site_id' => $site->id]);
        $client = User::create(['name' => 'مشتری', 'email' => 'c'.uniqid().'@example.com',
            'password' => 'password123', 'role' => 'customer']);
        $client->sites()->attach($site->id, ['role' => 'client']);
        $perms = \App\Support\ClientPermissions::presets()['content'][1];
        $perms['products'] = 'delete';
        \App\Support\ClientPermissions::setForSite($site, $perms);

        $this->actingAs($client, 'customer');
        Filament::setCurrentPanel(Filament::getPanel('customer'));
        Livewire::test(EditProduct::class, ['record' => $product->slug])
            ->fillForm(['breadcrumb_position' => 'under-title'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('under-title', $product->fresh()->breadcrumb_position);
    }

    public function test_article_and_page_overrides_render(): void
    {
        Setting::set('breadcrumb_position', 'top-right', 'theme');
        Article::create([
            'title' => 'مقاله نمونه', 'slug' => 'sample-article',
            'body' => '<p>متن</p>', 'is_published' => true,
            'breadcrumb_position' => 'top-center', 'breadcrumb_font_size' => 'small',
        ]);
        $html = $this->get('/articles/sample-article')->assertOk()->getContent();
        $this->assertStringContainsString('arman-breadcrumb--pos-top-center', $html);
        $this->assertStringContainsString('arman-breadcrumb--small', $html);

        Page::create([
            'title' => 'درباره ما', 'slug' => 'about-us',
            'body' => '<p>متن برگه</p>', 'is_published' => true,
            'breadcrumb_position' => 'under-title',
        ]);
        $html = $this->get('/page/about-us')->assertOk()->getContent();
        $this->assertStringContainsString('arman-breadcrumb--pos-under-title', $html);
        $this->assertSame(1, substr_count($html, 'aria-label="مسیر صفحه"'));
        $this->assertGreaterThan(strpos($html, '<h1'), strpos($html, 'aria-label="مسیر صفحه"'));
    }

    public function test_export_carries_record_overrides(): void
    {
        $site = Site::create(['name' => 'میهن سنگ‌شکن', 'domain' => 'mihansangshekan.com',
            'is_primary' => false, 'is_active' => true]);
        $this->makeProduct([
            'site_id' => $site->id,
            'breadcrumb_enabled' => '0',
            'breadcrumb_position' => 'top-left',
            'breadcrumb_font_size' => 'large',
        ]);

        $data = SiteExporter::siteData($site, 'mihansangshekan.com');
        $row = collect($data['tables']['products'] ?? [])
            ->firstWhere('slug', 'sang-shekan-bnsa');
        $this->assertNotNull($row);
        $this->assertSame('0', (string) $row['breadcrumb_enabled']);
        $this->assertSame('top-left', $row['breadcrumb_position']);
        $this->assertSame('large', $row['breadcrumb_font_size']);
        // The form-field helper must ship in the customer zip.
        $this->assertFalse(SiteExporter::isExcludedFromCustomerPackage('app/Filament/Support/BreadcrumbFields.php'));
        $this->assertFalse(SiteExporter::isExcludedFromCustomerPackage('app/Support/BreadcrumbSettings.php'));
    }
}
