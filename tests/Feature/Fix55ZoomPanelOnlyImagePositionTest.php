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

/** fix55: zoom control only in builder panel; per-product image position. */
class Fix55ZoomPanelOnlyImagePositionTest extends TestCase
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

    public function test_front_site_has_no_zoom_ui_only_silent_script_locally(): void
    {
        $this->makeProduct();

        // Local design preview: silent scale script, zero visible widget.
        $this->get('/products/sang-shekan-bnsa')->assertOk()
            ->assertSee('deriveDeviceDpr', false)
            ->assertDontSee('قفل زوم طراحی')
            ->assertDontSee('arman-zoom-lock', false)
            ->assertDontSee('arman-zoom-percent', false)
            ->assertDontSee('arman-zoom-range', false)
            ->assertDontSee('arman-zoom-toggle', false)
            ->assertDontSee('قفل کن');

        // Homepage too.
        $this->get('/')->assertOk()
            ->assertDontSee('قفل زوم طراحی')
            ->assertDontSee('arman-zoom-lock', false);

        // Real domain / visitor: no control and no scale script at all.
        $this->call('GET', 'http://mihansangshekan.com/products/sang-shekan-bnsa')
            ->assertOk()
            ->assertDontSee('قفل زوم طراحی')
            ->assertSee('deriveDeviceDpr', false);
    }

    public function test_zoom_control_only_in_builder_panel_not_customer(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        $this->actingAs($admin)->get('/admin/products')->assertOk()
            ->assertSee('قفل زوم طراحی')
            ->assertSee('arman-panel-zoom-percent', false)
            ->assertSee('arman-panel-zoom-range', false)
            ->assertSee('arman-panel-zoom-lock', false);
    }

    public function test_zoom_control_absent_from_customer_panel(): void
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
            ->assertDontSee('arman-panel-zoom-percent', false)
            ->assertDontSee('arman-panel-zoom-lock', false);
    }

    public function test_image_position_defaults_right_and_applies(): void
    {
        $product = $this->makeProduct();
        $this->assertSame('top-right', $product->resolvedImagePosition());

        $this->get('/products/sang-shekan-bnsa')->assertOk()
            ->assertSee('arman-product-media--top-right', false)
            ->assertSee('data-product-image-position="top-right"', false);

        $product->forceFill(['image_position' => 'left'])->save();
        $this->get('/products/sang-shekan-bnsa')->assertOk()
            ->assertSee('arman-product-media--top-left', false)
            ->assertSee('data-product-image-position="top-left"', false);

        $product->forceFill(['image_position' => 'center'])->save();
        $this->get('/products/sang-shekan-bnsa')->assertOk()
            ->assertSee('arman-product-media--top-center', false)
            ->assertSee('data-product-image-position="top-center"', false);

        // Invalid value falls back to right instead of breaking layout.
        $product->forceFill(['image_position' => 'diagonal'])->save();
        $this->assertSame('top-right', $product->fresh()->resolvedImagePosition());
    }

    public function test_image_position_field_in_product_form(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        $product = $this->makeProduct(['image_position' => 'left']);

        $this->actingAs($admin)->get('/admin/products/'.$product->slug.'/edit')
            ->assertOk()
            ->assertSee('جای عکس این محصول')
            ->assertSee('اندازه عکس این محصول (درصد از عرض صفحه)');
    }

    public function test_export_carries_image_position(): void
    {
        $site = Site::create(['name' => 'میهن', 'domain' => 'mihan.example.com',
            'is_primary' => true, 'is_active' => true]);
        $this->makeProduct(['site_id' => $site->id, 'image_position' => 'center',
            'image_size_percent' => 50]);

        $data = SiteExporter::siteData($site, 'mihan.example.com');
        $row = collect($data['tables']['products'] ?? [])->firstWhere('slug', 'sang-shekan-bnsa');
        $this->assertNotNull($row);
        $this->assertSame('center', $row['image_position']);
        $this->assertSame(50, (int) $row['image_size_percent']);
    }
}
