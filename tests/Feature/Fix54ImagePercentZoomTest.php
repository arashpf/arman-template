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

/** fix54: percent product image size + numeric design zoom lock. */
class Fix54ImagePercentZoomTest extends TestCase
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

    public function test_percent_applied_as_inline_width(): void
    {
        $this->makeProduct(['image_size_percent' => 50]);

        $this->get('/products/sang-shekan-bnsa')->assertOk()
            ->assertSee('data-product-image-percent="50"', false)
            ->assertSee('style="width:50%"', false)
            ->assertSee('aspect-ratio:4/3', false);
    }

    public function test_legacy_sizes_map_to_percent(): void
    {
        $product = $this->makeProduct(['image_size' => 'small']);
        $this->assertSame(60, $product->resolvedImageSizePercent());

        $product->forceFill(['image_size' => 'medium'])->save();
        $this->assertSame(80, $product->fresh()->resolvedImageSizePercent());

        $product->forceFill(['image_size' => 'large'])->save();
        $this->assertSame(100, $product->fresh()->resolvedImageSizePercent());
    }

    public function test_site_percent_default_and_product_wins(): void
    {
        Setting::set('product_image_size_percent', '70', 'theme');
        $product = $this->makeProduct();
        $this->assertSame(70, $product->resolvedImageSizePercent());

        $product->forceFill(['image_size_percent' => 45])->save();
        $this->assertSame(45, $product->fresh()->resolvedImageSizePercent());

        // Out-of-range values fall back instead of breaking layout.
        $product->forceFill(['image_size_percent' => 500])->save();
        $this->assertSame(70, $product->fresh()->resolvedImageSizePercent());
    }

    public function test_export_carries_percent(): void
    {
        $site = Site::create(['name' => 'میهن', 'domain' => 'mihan.example.com',
            'is_primary' => true, 'is_active' => true]);
        $this->makeProduct(['site_id' => $site->id, 'image_size_percent' => 50]);

        $data = SiteExporter::siteData($site, 'mihan.example.com');
        $row = collect($data['tables']['products'] ?? [])->firstWhere('slug', 'sang-shekan-bnsa');
        $this->assertNotNull($row);
        $this->assertSame(50, (int) $row['image_size_percent']);
    }

    public function test_product_form_has_percent_field(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        $product = $this->makeProduct();

        $this->actingAs($admin)->get('/admin/products/'.$product->slug.'/edit')
            ->assertOk()
            ->assertSee('اندازه عکس این محصول (درصد از عرض صفحه)');
    }

    public function test_zoom_numeric_input_in_admin_not_customer(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        $this->actingAs($admin)->get('/admin/products')->assertOk()
            ->assertSee('قفل زوم طراحی')
            ->assertSee('arman-panel-zoom-percent', false)
            ->assertSee('arman-panel-zoom-range', false)
            ->assertSee('type="number"', false)
            ->assertSee('arman-panel-zoom-lock', false);
    }

    public function test_zoom_numeric_input_absent_from_customer(): void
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
            ->assertDontSee('arman-panel-zoom-percent', false);
    }

    public function test_front_zoom_lock_percent_handling_local_only(): void
    {
        $this->makeProduct();

        // fix55: front site has NO zoom UI; only the silent scale script.
        $this->get('/products/sang-shekan-bnsa')->assertOk()
            ->assertSee('deriveDeviceDpr', false)
            ->assertDontSee('arman-zoom-percent', false)
            ->assertDontSee('arman-zoom-range', false)
            ->assertDontSee('arman-zoom-toggle', false)
            ->assertDontSee('قفل زوم طراحی');

        $this->call('GET', 'http://mihansangshekan.com/products/sang-shekan-bnsa')
            ->assertOk()
            ->assertDontSee('arman-zoom-percent', false)
            ->assertSee('deriveDeviceDpr', false)
            ->assertDontSee('قفل زوم طراحی');
    }
}
