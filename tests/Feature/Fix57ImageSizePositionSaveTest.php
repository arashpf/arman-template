<?php
namespace Tests\Feature;

use App\Filament\Resources\Products\Pages\EditProduct;
use App\Models\Media;
use App\Models\Product;
use App\Models\Site;
use App\Models\User;
use App\Support\ClientPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Tests\TestCase;

/** fix57: image size/position set in the edit form must actually save
 *  and change the rendered product page (user report: not applying). */
class Fix57ImageSizePositionSaveTest extends TestCase
{
    use RefreshDatabase;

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
            'image_size_percent' => 80, 'image_position' => 'top-right',
        ], $extra));
    }

    public function test_edit_form_save_persists_percent_and_position(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        $product = $this->makeProduct();

        $this->actingAs($admin);
        Livewire::test(EditProduct::class, ['record' => $product->slug])
            ->fillForm(['image_size_percent' => 50, 'image_position' => 'middle'])
            ->call('save')
            ->assertHasNoFormErrors();

        $fresh = $product->fresh();
        $this->assertSame(50, (int) $fresh->image_size_percent);
        $this->assertSame('middle', $fresh->image_position);

        $this->get('/products/sang-shekan-bnsa')->assertOk()
            ->assertSee('style="width:50%"', false)
            ->assertSee('data-product-image-position="middle"', false);
    }

    public function test_edit_form_save_persists_left_position(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        $product = $this->makeProduct();

        $this->actingAs($admin);
        Livewire::test(EditProduct::class, ['record' => $product->slug])
            ->fillForm(['image_size_percent' => 100, 'image_position' => 'top-left'])
            ->call('save')
            ->assertHasNoFormErrors();

        $fresh = $product->fresh();
        $this->assertSame(100, (int) $fresh->image_size_percent);
        $this->assertSame('top-left', $fresh->image_position);

        $this->get('/products/sang-shekan-bnsa')->assertOk()
            ->assertSee('style="width:100%"', false)
            ->assertSee('data-product-image-position="top-left"', false);
    }

    public function test_position_dropdown_has_no_duplicate_default_option(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        $product = $this->makeProduct(['image_position' => null]);

        $html = $this->actingAs($admin)
            ->get('/admin/products/'.$product->slug.'/edit')->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, 'بالای صفحه، سمت راست (پیش‌فرض)'));
        // fix57: slider/number bind directly via wire:model (no entangle).
        $this->assertStringContainsString('wire:model="data.image_size_percent"', $html);
        $this->assertStringNotContainsString("entangle('data.image_size_percent')", $html);
    }

    public function test_customer_panel_edit_form_save_persists_percent_and_position(): void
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
        // Customer panel mounts the same resource edit page.
        Livewire::test(EditProduct::class, ['record' => $product->slug])
            ->fillForm(['image_size_percent' => 50, 'image_position' => 'middle'])
            ->call('save')
            ->assertHasNoFormErrors();

        $fresh = $product->fresh();
        $this->assertSame(50, (int) $fresh->image_size_percent);
        $this->assertSame('middle', $fresh->image_position);
    }
}
