<?php
namespace Tests\Feature;
use App\Filament\Resources\Products\Pages\EditProduct;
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

/** fix72: drag canvas fix, more fonts, breadcrumb custom code slot. */
class Fix72BreadcrumbCodeFontsTest extends TestCase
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

    public function test_drag_canvas_handlers_and_no_overlay(): void
    {
        $view = file_get_contents(resource_path('views/filament/forms/breadcrumb-free-editor.blade.php'));
        $this->assertStringContainsString('pointer-events:none', $view); // preview never intercepts drag
        $this->assertStringContainsString('start($event)', $view);
        $this->assertStringContainsString('grabX', $view);
        $this->assertStringContainsString('setPointerCapture', $view);
        $this->assertStringContainsString("\$wire.set('data.breadcrumb_x_percent'", $view);
        $this->assertStringNotContainsString('wire:model="data.breadcrumb_x_percent"', $view);
    }

    public function test_many_fonts_and_google_load_only_when_selected(): void
    {
        $this->assertGreaterThanOrEqual(12, count(BreadcrumbSettings::FONTS));
        foreach (['noto-naskh-arabic','amiri','cairo','almarai','rubik'] as $f) {
            $this->assertArrayHasKey($f, BreadcrumbSettings::FONTS);
            $this->assertStringContainsString('fonts.googleapis.com', BreadcrumbSettings::fontUrl($f));
        }
        $this->assertNull(BreadcrumbSettings::fontUrl('tahoma'));
        $this->makeProduct(['breadcrumb_font_family' => 'amiri']);
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString('family=Amiri', $html);
        $this->assertStringContainsString('Amiri', $html);
    }

    public function test_custom_code_placeholders_and_sanitization(): void
    {
        $this->makeProduct(['breadcrumb_custom_code' =>
            '<style>.my-bc{position:absolute;right:0;top:5px}@import "x.css";</style>'
            . '<div class="my-bc" onclick="alert(1)"><a href="{{home_url}}">خانه</a> / {{breadcrumb}} — {{current_title}}</div>'
            . '<script>alert(2)</script><?php echo 1; ?>']);
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString('arman-breadcrumb-custom', $html);
        $this->assertStringContainsString('.my-bc{position:absolute;right:0;top:5px}', $html);
        $this->assertStringContainsString('سنگ شکن BNSA', $html);
        $this->assertStringNotContainsString('onclick', $html);
        $this->assertStringNotContainsString('alert(2)', $html);
        $this->assertStringNotContainsString('@import', $html);
        $this->assertStringNotContainsString('{{breadcrumb}}', $html);
    }

    public function test_empty_code_default_and_site_code_fallback(): void
    {
        $this->makeProduct();
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString('aria-label="مسیر صفحه"', $html);
        $this->assertStringNotContainsString('arman-breadcrumb-custom', $html);

        Setting::set('breadcrumb_custom_code', '<div class="site-bc">{{breadcrumb}}</div>');
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString('site-bc', $html);
    }

    public function test_save_code_and_font_via_edit_form_and_export(): void
    {
        $site = Site::create(['name' => 'میهن', 'domain' => 'mihansangshekan.com', 'is_primary' => false, 'is_active' => true]);
        $product = $this->makeProduct(['site_id' => $site->id]);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->fillForm(['breadcrumb_custom_code' => '<div>{{breadcrumb}}</div>', 'breadcrumb_font_family' => 'cairo'])
            ->call('save')->assertHasNoFormErrors();
        $this->assertSame('<div>{{breadcrumb}}</div>', $product->fresh()->breadcrumb_custom_code);
        $this->assertSame('cairo', $product->fresh()->breadcrumb_font_family);

        $data = SiteExporter::siteData($site, 'mihansangshekan.com');
        $row = collect($data['tables']['products'] ?? [])->firstWhere('slug', 'sang-shekan-bnsa');
        $this->assertSame('<div>{{breadcrumb}}</div>', $row['breadcrumb_custom_code']);
        $this->assertSame('cairo', $row['breadcrumb_font_family']);
    }
}
