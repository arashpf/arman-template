<?php
namespace Tests\Feature;

use App\Models\Media;
use App\Models\Product;
use App\Models\Setting;
use App\Support\LocalPreview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** fix52: contained product image, per-site size/fit, builder zoom lock. */
class Fix52ProductPageZoomTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); \App\Models\Setting::set('design_zoom_percent','89','design'); \App\Models\Setting::set('design_zoom_locked','1','design'); }

    private function makeProduct(): Product
    {
        $media = Media::create([
            'filename' => 'bnsa.png', 'path' => 'media/bnsa.png',
            'mime_type' => 'image/png', 'alt' => 'سنگ شکن BNSA', 'size' => 12345,
        ]);

        return Product::create([
            'title' => 'سنگ شکن BNSA', 'slug' => 'sang-shekan-bnsa',
            'excerpt' => 'سنگ‌شکن صنعتی برای خردایش سنگ‌های معدنی.',
            'description' => '<p>توضیح کامل محصول</p>',
            'specs' => [['label' => 'نوع دستگاه', 'value' => 'کوبیت']],
            'cover_media_id' => $media->id, 'is_published' => true,
        ]);
    }

    public function test_product_image_is_contained_with_defaults(): void
    {
        $this->makeProduct();

        $this->get('/products/sang-shekan-bnsa')
            ->assertOk()
            ->assertSee('arman-product-media', false)
            ->assertSee('data-product-image-size="medium"', false)
            ->assertSee('data-product-image-fit="contain"', false)
            ->assertSee('aspect-ratio:4/3', false)
            ->assertSee('data-product-image-percent="80"', false)
            ->assertSee('style="width:80%"', false)
            ->assertSee('height:auto', false) // fix57: contain = natural height, percent exact
            ->assertSee('سنگ شکن BNSA')
            ->assertSee('نوع دستگاه');
    }

    public function test_product_image_size_and_fit_settings_are_respected(): void
    {
        $this->makeProduct();
        Setting::set('product_image_size', 'small', 'theme');
        Setting::set('product_image_fit', 'cover', 'theme');

        $this->get('/products/sang-shekan-bnsa')
            ->assertOk()
            ->assertSee('data-product-image-size="small"', false)
            ->assertSee('data-product-image-fit="cover"', false)
            ->assertSee('data-product-image-percent="60"', false)
            ->assertSee('style="width:60%"', false)
            ->assertSee('object-fit:cover', false);
    }

    public function test_zoom_lock_only_on_local_preview_host(): void
    {
        $this->makeProduct();

        // Local design preview (default test host is localhost): fix55
        // applies the locked scale silently — NO visible zoom widget.
        $this->get('/products/sang-shekan-bnsa')
            ->assertOk()
            ->assertSee('deriveDeviceDpr', false)
            ->assertDontSee('قفل زوم طراحی')
            ->assertDontSee('arman-zoom-lock', false);

        // Real visitor domain: no builder tool.
        $this->call('GET', 'http://mihansangshekan.com/products/sang-shekan-bnsa')
            ->assertOk()
            ->assertDontSee('قفل زوم طراحی')
            ->assertSee('deriveDeviceDpr', false);
    }

    public function test_local_host_detection(): void
    {
        $this->assertTrue(LocalPreview::isLocalHost('127.0.0.1'));
        $this->assertTrue(LocalPreview::isLocalHost('localhost'));
        $this->assertTrue(LocalPreview::isLocalHost('192.168.1.20'));
        $this->assertFalse(LocalPreview::isLocalHost('mihansangshekan.com'));
        $this->assertFalse(LocalPreview::isLocalHost('8.8.8.8'));
    }
}
