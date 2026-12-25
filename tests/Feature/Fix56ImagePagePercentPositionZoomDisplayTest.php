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

/** fix56: zoom percent number visible in panel; image percent of PAGE
 *  width; complete per-product image positions. */
class Fix56ImagePagePercentPositionZoomDisplayTest extends TestCase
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
            'excerpt' => 'سنگ‌شکن صنعتی.', 'description' => '<p>توضیح محصول</p>',
            'cover_media_id' => $media->id, 'is_published' => true,
        ], $extra));
    }

    public function test_image_percent_is_of_page_width(): void
    {
        $product = $this->makeProduct(['image_size_percent' => 100]);
        $this->get('/products/sang-shekan-bnsa')->assertOk()
            ->assertSee('style="width:100%"', false)
            ->assertSee('data-product-image-percent="100"', false);

        $product->forceFill(['image_size_percent' => 50])->save();
        $this->get('/products/sang-shekan-bnsa')->assertOk()
            ->assertSee('style="width:50%"', false)
            ->assertSee('data-product-image-percent="50"', false);
    }

    public function test_all_image_positions_render(): void
    {
        $product = $this->makeProduct();
        foreach (array_keys(Product::IMAGE_POSITIONS) as $position) {
            $product->forceFill(['image_position' => $position])->save();
            $this->assertSame($position, $product->fresh()->resolvedImagePosition());
            $this->get('/products/sang-shekan-bnsa')->assertOk()
                ->assertSee('data-product-image-position="'.$position.'"', false)
                ->assertSee('arman-product-media--'.$position, false);
        }

        // full-width forces 100% even if a smaller percent is stored.
        $product->forceFill(['image_position' => 'full-width', 'image_size_percent' => 40])->save();
        $this->get('/products/sang-shekan-bnsa')->assertOk()
            ->assertSee('style="width:100%"', false);

        // Legacy fix55 values still map to the new keys.
        foreach (['right' => 'top-right', 'left' => 'top-left', 'center' => 'top-center'] as $legacy => $new) {
            $product->forceFill(['image_position' => $legacy])->save();
            $this->assertSame($new, $product->fresh()->resolvedImagePosition());
        }
    }

    public function test_middle_and_bottom_positions_place_image_in_flow(): void
    {
        $product = $this->makeProduct(['image_position' => 'middle']);
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertLessThan(strpos($html, 'توضیح محصول'), strpos($html, '<figure class="arman-product-media arman-product-media--middle"'));
        $this->assertGreaterThan(strpos($html, 'سنگ شکن BNSA'), strpos($html, '<figure class="arman-product-media arman-product-media--middle"'));

        $product->forceFill(['image_position' => 'bottom'])->save();
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertGreaterThan(strpos($html, 'توضیح محصول'), strpos($html, '<figure class="arman-product-media arman-product-media--bottom"'));
    }

    public function test_zoom_percent_number_visible_only_in_builder_panel(): void
    {
        $this->makeProduct();
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        $this->actingAs($admin)->get('/admin/products')->assertOk()
            ->assertSee('قفل زوم طراحی')
            ->assertSee('arman-panel-zoom-display', false)
            ->assertSee('arman-panel-zoom-percent', false)
            ->assertSee('arman-panel-zoom-range', false);

        // Front site: no zoom UI, no percent display.
        $this->get('/products/sang-shekan-bnsa')->assertOk()
            ->assertDontSee('قفل زوم طراحی')
            ->assertDontSee('arman-panel-zoom-display', false);
    }

    public function test_zoom_display_absent_from_customer_panel(): void
    {
        $site = Site::create(['name' => 'میهن', 'domain' => 'm'.uniqid().'.example.com',
            'is_primary' => false, 'is_active' => true]);
        $client = User::create(['name' => 'مشتری', 'email' => 'c'.uniqid().'@example.com',
            'password' => 'password123', 'role' => 'customer']);
        $client->sites()->attach($site->id, ['role' => 'client']);
        ClientPermissions::setForSite($site, ClientPermissions::presets()['content'][1]);

        $this->actingAs($client, 'customer')->get('/customer/customer-dashboard')
            ->assertOk()
            ->assertDontSee('arman-panel-zoom-display', false)
            ->assertDontSee('قفل زوم طراحی');
    }

    public function test_product_form_has_slider_percent_and_positions(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        $product = $this->makeProduct(['image_position' => 'middle', 'image_size_percent' => 50]);

        $this->actingAs($admin)->get('/admin/products/'.$product->slug.'/edit')
            ->assertOk()
            ->assertSee('اندازه عکس این محصول (درصد از عرض صفحه)')
            ->assertSee('جای عکس این محصول')
            ->assertSee('تمام‌عرض، بالای صفحه')
            ->assertSee('پایین صفحه، قبل از استعلام');
    }

    public function test_export_carries_position_and_percent(): void
    {
        $site = Site::create(['name' => 'میهن', 'domain' => 'mihan.example.com',
            'is_primary' => true, 'is_active' => true]);
        $this->makeProduct(['site_id' => $site->id, 'image_position' => 'bottom',
            'image_size_percent' => 50]);

        $data = SiteExporter::siteData($site, 'mihan.example.com');
        $row = collect($data['tables']['products'] ?? [])->firstWhere('slug', 'sang-shekan-bnsa');
        $this->assertNotNull($row);
        $this->assertSame('bottom', $row['image_position']);
        $this->assertSame(50, (int) $row['image_size_percent']);
    }
}
