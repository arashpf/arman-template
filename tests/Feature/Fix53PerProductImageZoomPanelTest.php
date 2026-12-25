<?php
namespace Tests\Feature;

use App\Models\Media;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Site;
use App\Models\User;
use App\Support\ClientPermissions;
use App\Support\SiteExporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** fix53: per-product image size/fit + zoom lock in builder sidebar. */
class Fix53PerProductImageZoomPanelTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); \App\Models\Setting::set('design_zoom_percent','89','design'); \App\Models\Setting::set('design_zoom_locked','1','design'); }

    private function makeProduct(array $extra = []): Product
    {
        $media = Media::create([
            'filename' => 'bnsa.png', 'path' => 'media/bnsa.png',
            'mime_type' => 'image/png', 'alt' => 'سنگ شکن BNSA', 'size' => 12345,
        ]);

        return Product::create(array_merge([
            'title' => 'سنگ شکن BNSA', 'slug' => 'sang-shekan-bnsa',
            'excerpt' => 'سنگ‌شکن صنعتی.', 'description' => '<p>توضیح</p>',
            'cover_media_id' => $media->id, 'is_published' => true,
        ], $extra));
    }

    public function test_per_product_override_wins_over_site_setting(): void
    {
        Setting::set('product_image_size', 'small', 'theme');
        Setting::set('product_image_fit', 'contain', 'theme');
        $this->makeProduct(['image_size' => 'large', 'image_fit' => 'cover']);

        $this->get('/products/sang-shekan-bnsa')->assertOk()
            ->assertSee('data-product-image-size="large"', false)
            ->assertSee('data-product-image-fit="cover"', false)
            ->assertSee('data-product-image-percent="100"', false)
            ->assertSee('style="width:100%"', false)
            ->assertSee('object-fit:cover', false);
    }

    public function test_empty_or_invalid_override_falls_back_to_site(): void
    {
        Setting::set('product_image_size', 'small', 'theme');
        Setting::set('product_image_fit', 'cover', 'theme');
        $product = $this->makeProduct();

        $this->assertSame('small', $product->resolvedImageSize());
        $this->assertSame('cover', $product->resolvedImageFit());

        $product->forceFill(['image_size' => 'huge', 'image_fit' => 'stretch'])->save();
        $this->assertSame('small', $product->fresh()->resolvedImageSize());
        $this->assertSame('cover', $product->fresh()->resolvedImageFit());

        $this->get('/products/sang-shekan-bnsa')->assertOk()
            ->assertSee('data-product-image-size="small"', false);
    }

    public function test_export_carries_per_product_image_fields(): void
    {
        $site = Site::create(['name' => 'میهن', 'domain' => 'mihan.example.com',
            'is_primary' => true, 'is_active' => true]);
        $this->makeProduct(['site_id' => $site->id, 'image_size' => 'large', 'image_fit' => 'cover']);

        $data = SiteExporter::siteData($site, 'mihan.example.com');
        $row = collect($data['tables']['products'] ?? [])
            ->firstWhere('slug', 'sang-shekan-bnsa');
        $this->assertNotNull($row);
        $this->assertSame('large', $row['image_size']);
        $this->assertSame('cover', $row['image_fit']);

        // Builder-only zoom panel view never ships in the customer zip.
        $this->assertTrue(SiteExporter::isExcludedFromCustomerPackage(
            'resources/views/filament/partials/builder-zoom-lock-panel.blade.php'));
        $this->assertTrue(SiteExporter::isExcludedFromCustomerPackage(
            'app/Providers/Filament/AdminPanelProvider.php'));
    }

    public function test_product_form_has_per_product_image_fields(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        $product = $this->makeProduct();

        $this->actingAs($admin)->get('/admin/products/'.$product->slug.'/edit')
            ->assertOk()
            ->assertSee('اندازه عکس این محصول (درصد از عرض صفحه)')
            ->assertSee('نمایش عکس این محصول')
            ->assertSee('پیش‌فرض سایت');
    }

    public function test_zoom_lock_in_builder_sidebar_not_customer_panel(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        $this->actingAs($admin)->get('/admin/products')->assertOk()
            ->assertSee('قفل زوم طراحی')
            ->assertSee('arman-panel-zoom-lock', false)
            ->assertSee('arman-panel-zoom-lock', false);
    }

    public function test_zoom_lock_absent_from_customer_panel(): void
    {
        $site = Site::create(['name' => 'میهن', 'domain' => 'm'.uniqid().'.example.com',
            'is_primary' => false, 'is_active' => true]);
        $client = User::create(['name' => 'مشتری', 'email' => 'c'.uniqid().'@example.com',
            'password' => 'password123', 'role' => 'customer']);
        $client->sites()->attach($site->id, ['role' => 'client']);
        ClientPermissions::setForSite($site, ClientPermissions::presets()['content'][1]);

        $this->actingAs($client, 'customer')->get('/customer/customer-dashboard')
            ->assertOk()
            ->assertDontSee('قفل زوم طراحی')
            ->assertDontSee('arman-panel-zoom-lock', false);
    }
}
