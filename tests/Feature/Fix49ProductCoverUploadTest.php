<?php
namespace Tests\Feature;

use App\Models\Media;
use App\Models\Product;
use App\Models\Site;
use App\Models\User;
use App\Support\ClientPermissions;
use App\Support\ProductCoverUpload;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** fix49: direct product-cover upload creates a site-scoped Media record. */
class Fix49ProductCoverUploadTest extends TestCase
{
    use RefreshDatabase;

    private function putPng(string $path): void
    {
        // 1x1 transparent PNG
        Storage::disk('public')->put($path, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8Xw8AAwMCAO+ip1sAAAAASUVORK5CYII='));
    }

    public function test_upload_creates_media_and_links_cover(): void
    {
        Storage::fake('public');
        $site = Site::create(['name' => 'میهن', 'domain' => 'm'.uniqid().'.example.com',
            'is_primary' => false, 'is_active' => true]);
        $this->putPng('media/2026/12/jaw.png');

        $data = ProductCoverUpload::apply(
            ['title' => 'سنگ شکن فکی', 'cover_upload' => 'media/2026/12/jaw.png', 'cover_media_id' => null],
            $site->id);

        $this->assertArrayNotHasKey('cover_upload', $data);
        $media = Media::withoutGlobalScope('site')->find($data['cover_media_id']);
        $this->assertNotNull($media);
        $this->assertSame($site->id, $media->site_id);
        $this->assertSame('image/png', $media->mime_type);
        $this->assertSame('سنگ شکن فکی', $media->alt);
        $this->assertSame('/storage/media/2026/12/jaw.png', $media->url);

        $product = Product::create(['title' => 'سنگ شکن فکی', 'slug' => 'jaw-'.uniqid(),
            'site_id' => $site->id, 'cover_media_id' => $data['cover_media_id']]);
        $this->assertSame($media->id, $product->cover->id);
    }

    public function test_no_upload_preserves_and_empty_select_removes_cover(): void
    {
        $keep = ProductCoverUpload::apply(['title' => 'x', 'cover_media_id' => 7]);
        $this->assertSame(7, $keep['cover_media_id']);

        $remove = ProductCoverUpload::apply(['title' => 'x', 'cover_media_id' => '']);
        $this->assertNull($remove['cover_media_id']);

        $none = ProductCoverUpload::apply(['title' => 'x']);
        $this->assertArrayNotHasKey('cover_upload', $none);
    }

    public function test_non_image_upload_is_rejected_and_deleted(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('media/2026/12/notes.txt', 'hello');
        try {
            ProductCoverUpload::apply(['title' => 'x', 'cover_upload' => 'media/2026/12/notes.txt']);
            $this->fail('non-image cover must be rejected');
        } catch (ValidationException) {
            $this->assertFalse(Storage::disk('public')->exists('media/2026/12/notes.txt'));
            $this->assertSame(0, Media::withoutGlobalScope('site')->count());
        }
    }

    public function test_customer_with_products_edit_but_no_media_may_upload_cover(): void
    {
        Storage::fake('public');
        $site = Site::create(['name' => 'میهن', 'domain' => 'm'.uniqid().'.example.com',
            'is_primary' => false, 'is_active' => true]);
        $client = User::create(['name' => 'مشتری', 'email' => 'c'.uniqid().'@example.com',
            'password' => 'password123', 'role' => 'customer']);
        $client->sites()->attach($site->id, ['role' => 'client']);
        ClientPermissions::setForSite($site, array_merge(
            array_fill_keys(array_keys(ClientPermissions::MODULES), 'none'),
            ['products' => 'edit', 'media' => 'none']));

        // Matrix: product editing allowed, media library closed...
        $this->assertTrue(ClientPermissions::clientAllows($client, 'products', 'update', $site->id));
        $this->assertFalse(ClientPermissions::clientAllows($client, 'media', 'viewAny', $site->id));
        $this->assertFalse($client->can('create', Media::class));

        // ...but direct cover upload (part of product editing) still works
        // and the file lands in the media library of the customer's site.
        $this->putPng('media/2026/12/cover.png');
        $data = ProductCoverUpload::apply(
            ['title' => 'بچینگ پلانت', 'cover_upload' => 'media/2026/12/cover.png'], $site->id);
        $media = Media::withoutGlobalScope('site')->find($data['cover_media_id']);
        $this->assertSame($site->id, $media->site_id);
    }

    public function test_product_form_has_direct_upload_and_existing_media_select(): void
    {
        $source = file_get_contents(app_path('Filament/Resources/Products/ProductResource.php'));
        $this->assertStringContainsString("FileUpload::make('cover_upload')", $source);
        $this->assertStringContainsString("Select::make('cover_media_id')", $source);
        $this->assertStringContainsString('تصویر کاور (آپلود مستقیم)', $source);

        // Real render: builder create + edit pages show both controls.
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        $product = Product::create(['title' => 'سنگ شکن BNSA', 'slug' => 'bnsa-'.uniqid(),
            'is_published' => true]);
        $this->actingAs($admin)->get('/admin/products/create')->assertOk()
            ->assertSee('تصویر کاور (آپلود مستقیم)');
        $this->actingAs($admin)->get('/admin/products/'.$product->slug.'/edit')->assertOk()
            ->assertSee('تصویر کاور (آپلود مستقیم)')
            ->assertSee('یا انتخاب از رسانه‌های قبلی');
    }
}
