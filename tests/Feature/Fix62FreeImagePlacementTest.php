<?php
namespace Tests\Feature;

use App\Filament\Resources\Products\Pages\EditProduct;
use App\Models\Media;
use App\Models\Product;
use App\Models\Site;
use App\Models\User;
use App\Support\ClientPermissions;
use App\Support\SiteExporter;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** fix62: visual free-placement editor — drag the product image anywhere
 *  across the page («عرض صفحه هرجا خواست عکسو بزارم»). */
class Fix62FreeImagePlacementTest extends TestCase
{
    use RefreshDatabase;

    private function makeProduct(array $extra = []): Product
    {
        $media = Media::create([
            'filename' => 'bnsa.png', 'path' => 'media/bnsa.png',
            'mime_type' => 'image/png', 'alt' => 'سنگ شکن BNSA', 'size' => 12345,
            'width' => 1024, 'height' => 1024,
        ]);

        return Product::create(array_merge([
            'title' => 'سنگ شکن BNSA', 'slug' => 'sang-shekan-bnsa',
            'excerpt' => 'سنگ‌شکن صنعتی.', 'description' => '<p>توضیح محصول</p>',
            'cover_media_id' => $media->id, 'is_published' => true,
            'image_size_percent' => 40, 'image_position' => 'free',
            'image_x_percent' => 10, 'image_y_percent' => 20,
        ], $extra));
    }

    public function test_free_mode_option_and_editor_in_edit_form(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        $product = $this->makeProduct();
        $this->actingAs($admin);

        $html = Livewire::test(EditProduct::class, ['record' => $product->slug])
            ->assertOk()->html();
        $this->assertStringContainsString('آزاد (کشیدن و رهاکردن)', $html);
        $this->assertStringContainsString('متن محصول همیشه کنار عکس می‌نشیند', $html); // fix63 adaptive canvas
        // Direct binding (fix57 lesson), drag writes via $wire.set.
        $this->assertStringContainsString('wire:model="data.image_x_percent"', $html);
        $this->assertStringContainsString('wire:model="data.image_y_percent"', $html);
        $this->assertStringContainsString("\$wire.set('data.image_x_percent'", $html);
        $this->assertStringContainsString('pointerdown', $html);
    }

    public function test_xy_save_via_edit_form_and_front_renders_left_top(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        $product = $this->makeProduct();
        $this->actingAs($admin);

        Livewire::test(EditProduct::class, ['record' => $product->slug])
            ->fillForm(['image_position' => 'free', 'image_size_percent' => 35,
                'image_x_percent' => 55, 'image_y_percent' => 30])
            ->call('save')->assertHasNoFormErrors();

        $fresh = $product->fresh();
        $this->assertSame('free', $fresh->image_position);
        $this->assertSame(55, (int) $fresh->image_x_percent);
        $this->assertSame(30, (int) $fresh->image_y_percent);

        $this->get('/products/sang-shekan-bnsa')->assertOk()
            ->assertSee('data-product-image-position="free"', false)
            ->assertSee('style="grid-template-columns:55% 35% 10%"', false) // fix64 exact grid, no absolute left/top
            ->assertSee('arman-product-top--free', false);
    }

    public function test_clamp_and_invalid_fallback(): void
    {
        // X clamped so a 40% image cannot leave the page (max left 60).
        $product = $this->makeProduct(['image_x_percent' => 95, 'image_y_percent' => 140]);
        $this->assertSame(60, $product->resolvedImageXPercent());
        $this->assertSame(100, $product->resolvedImageYPercent());

        $product->forceFill(['image_position' => 'nowhere'])->save();
        $this->assertSame('top-right', $product->fresh()->resolvedImagePosition());
    }

    public function test_customer_panel_same_editor_saves_xy(): void
    {
        $site = Site::create(['name' => 'میهن', 'domain' => 'm'.uniqid().'.example.com',
            'is_primary' => true, 'is_active' => true]);
        $product = $this->makeProduct(['site_id' => $site->id]);
        $client = User::create(['name' => 'مشتری', 'email' => 'c'.uniqid().'@example.com',
            'password' => 'password123', 'role' => 'customer']);
        $client->sites()->attach($site->id, ['role' => 'client']);
        $perms = ClientPermissions::presets()['content'][1];
        $perms['products'] = 'delete';
        ClientPermissions::setForSite($site, $perms);

        $this->actingAs($client, 'customer');
        Filament::setCurrentPanel(Filament::getPanel('customer'));
        Livewire::test(EditProduct::class, ['record' => $product->slug])
            ->fillForm(['image_position' => 'free', 'image_x_percent' => 5, 'image_y_percent' => 45])
            ->call('save')->assertHasNoFormErrors();

        $fresh = $product->fresh();
        $this->assertSame(5, (int) $fresh->image_x_percent);
        $this->assertSame(45, (int) $fresh->image_y_percent);
    }

    public function test_export_carries_free_xy(): void
    {
        $site = Site::create(['name' => 'میهن', 'domain' => 'mihan.example.com',
            'is_primary' => true, 'is_active' => true]);
        $this->makeProduct(['site_id' => $site->id]);

        $data = SiteExporter::siteData($site, 'mihan.example.com');
        $row = collect($data['tables']['products'] ?? [])->firstWhere('slug', 'sang-shekan-bnsa');
        $this->assertNotNull($row);
        $this->assertSame('free', $row['image_position']);
        $this->assertSame(10, (int) $row['image_x_percent']);
        $this->assertSame(20, (int) $row['image_y_percent']);
    }
}
