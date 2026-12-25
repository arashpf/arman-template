<?php
namespace Tests\Feature;

use App\Filament\Resources\Products\Pages\EditProduct;
use App\Models\Media;
use App\Models\Product;
use App\Models\Site;
use App\Models\User;
use App\Support\SiteExporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** fix58: explicit corner positions for the product image. */
class Fix58ImageCornerPositionsTest extends TestCase
{
    use RefreshDatabase;

    private const CORNERS = [
        'corner-top-right' => 'گوشه بالا سمت راست',
        'corner-top-left' => 'گوشه بالا سمت چپ',
        'corner-bottom-right' => 'گوشه پایین سمت راست',
        'corner-bottom-left' => 'گوشه پایین سمت چپ',
    ];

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
            'image_size_percent' => 40, 'image_position' => 'top-right',
        ], $extra));
    }

    public function test_corner_options_exist_with_exact_labels(): void
    {
        foreach (self::CORNERS as $key => $label) {
            $this->assertSame($label, Product::IMAGE_POSITIONS[$key] ?? null);
        }
        // Existing positions kept.
        foreach (['top-right', 'top-left', 'top-center', 'middle', 'bottom', 'full-width'] as $key) {
            $this->assertArrayHasKey($key, Product::IMAGE_POSITIONS);
        }
    }

    public function test_each_corner_renders_anchored_with_percent(): void
    {
        $product = $this->makeProduct();
        foreach (array_keys(self::CORNERS) as $corner) {
            $product->forceFill(['image_position' => $corner])->save();
            $this->assertSame($corner, $product->fresh()->resolvedImagePosition());
            $this->get('/products/sang-shekan-bnsa')->assertOk()
                ->assertSee('data-product-image-position="'.$corner.'"', false)
                ->assertSee('arman-product-media--'.$corner, false)
                ->assertSee('arman-product-top--corner', false)
                ->assertSee('--arman-corner-percent:40', false)
                ->assertSee('style="width:40%"', false);
        }
        // Corner CSS anchors + mobile stacking present.
        $html = $this->get('/products/sang-shekan-bnsa')->getContent();
        $this->assertStringContainsString('.arman-product-media--corner-top-right{top:0;right:1rem}', $html);
        $this->assertStringContainsString('.arman-product-media--corner-bottom-left{bottom:0;left:1rem}', $html);
        $this->assertStringContainsString('position:static', $html);
    }

    public function test_edit_form_shows_corners_and_save_persists_corner(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        $product = $this->makeProduct();

        $html = $this->actingAs($admin)
            ->get('/admin/products/'.$product->slug.'/edit')->assertOk()->getContent();
        foreach (self::CORNERS as $label) {
            $this->assertStringContainsString($label, $html);
        }

        Livewire::test(EditProduct::class, ['record' => $product->slug])
            ->fillForm(['image_size_percent' => 35, 'image_position' => 'corner-top-left'])
            ->call('save')
            ->assertHasNoFormErrors();

        $fresh = $product->fresh();
        $this->assertSame('corner-top-left', $fresh->image_position);
        $this->assertSame(35, (int) $fresh->image_size_percent);
        $this->get('/products/sang-shekan-bnsa')->assertOk()
            ->assertSee('arman-product-media--corner-top-left', false)
            ->assertSee('style="width:35%"', false);
    }

    public function test_invalid_position_falls_back_and_export_carries_corner(): void
    {
        $site = Site::create(['name' => 'میهن', 'domain' => 'mihan.example.com',
            'is_primary' => true, 'is_active' => true]);
        $product = $this->makeProduct(['site_id' => $site->id,
            'image_position' => 'corner-bottom-right']);

        $data = SiteExporter::siteData($site, 'mihan.example.com');
        $row = collect($data['tables']['products'] ?? [])->firstWhere('slug', 'sang-shekan-bnsa');
        $this->assertNotNull($row);
        $this->assertSame('corner-bottom-right', $row['image_position']);

        $product->forceFill(['image_position' => 'nowhere'])->save();
        $this->assertSame('top-right', $product->fresh()->resolvedImagePosition());
    }
}
