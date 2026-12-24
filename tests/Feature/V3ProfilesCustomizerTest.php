<?php
namespace Tests\Feature;
use App\Models\BookingRequest;
use App\Models\ContentEntry;
use App\Models\ContentType;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductQuote;
use App\Models\ReusableBlock;
use App\Models\Setting;
use App\Models\ShowcaseItem;
use App\Models\User;
use App\Services\ProfileApplier;
use App\Services\SiteTransfer;
use App\Support\Commerce;
use App\Support\CssSanitizer;
use App\Support\Modules;
use Database\Seeders\CmsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class V3ProfilesCustomizerTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SettingsSeeder::class);
        $this->seed(CmsSeeder::class);
    }
    public function test_industrial_profile_hides_cart_and_enables_quote(): void
    {
        ProfileApplier::apply('industrial');
        $this->assertSame('industrial', Setting::get('site_profile'));
        $this->assertSame('quote', Commerce::mode());
        $this->assertFalse(Commerce::canBuy());
        $this->assertTrue(Commerce::canQuote());
        $this->assertFalse(Modules::enabled('shop'));
        $this->assertTrue(Modules::enabled('quotes'));
        $this->assertTrue(Page::where('slug', 'capabilities')->exists());
        $this->get('/')->assertOk()->assertDontSee('سبد خرید');
        $this->get('/cart')->assertNotFound();
        // Customer account is independent of the cart switch by design
        // (orders/downloads), so login stays reachable on industrial.
        $this->get('/account/login')->assertOk();
        $product = Product::where('slug', 'industrial-machine-demo')->firstOrFail();
        $this->get('/products/'.$product->slug)->assertOk()
            ->assertSee('درخواست استعلام')->assertDontSee('افزودن به سبد خرید');
        $this->post('/products/'.$product->slug.'/quote', [
            'name'=>'مدیر خرید','company'=>'شرکت نمونه','phone'=>'09120000000',
            'quantity'=>2,'message'=>'پیش‌فاکتور می‌خواهم',
        ])->assertSessionHas('success');
        $this->assertDatabaseHas('product_quotes', ['product_id'=>$product->id,'status'=>'new']);
        $this->assertSame(1, ProductQuote::count());
    }
    public function test_shop_profile_enables_direct_sale(): void
    {
        ProfileApplier::apply('shop');
        $this->assertSame('direct', Commerce::mode());
        $this->assertTrue(Commerce::canBuy());
        $this->get('/cart')->assertOk();
        $this->get('/')->assertOk()->assertSee('سبد خرید');
    }
    public function test_catalog_mode_shows_no_price_or_cart(): void
    {
        ProfileApplier::apply('catalog');
        $product = Product::create(['title'=>'کالای کاتالوگی','price'=>999000,'is_published'=>true]);
        $this->get('/products/'.$product->slug)->assertOk()
            ->assertDontSee('۹۹۹')->assertDontSee('افزودن به سبد خرید');
        $this->get('/cart')->assertNotFound();
    }
    public function test_customizer_palette_and_preview_draft(): void
    {
        Setting::set('color_palette', 'industrial', 'theme');
        $this->get('/')->assertOk()->assertSee('--primary:#ea580c', false);
        $admin = User::factory()->create(['is_admin'=>true,'role'=>'admin']);
        $this->actingAs($admin)
            ->withSession(['arman_preview_settings'=>['color_palette'=>'custom','primary_color'=>'#123456','site_name'=>'نام پیش‌نمایش']])
            ->get('/?arman_preview=1')->assertOk()
            ->assertSee('--primary:#123456', false)->assertSee('نام پیش‌نمایش');
        // Guests never see the draft.
        auth()->logout();
        $this->withSession(['arman_preview_settings'=>['site_name'=>'نام پیش‌نمایش']])
            ->get('/?arman_preview=1')->assertOk()->assertDontSee('نام پیش‌نمایش');
    }
    public function test_custom_css_is_sanitized(): void
    {
        $css = CssSanitizer::clean('@import url(evil.css); body{background:url(https://evil.test/x.png)} .x{color:red} </style><script>alert(1)</script>');
        $this->assertStringNotContainsString('@import', $css);
        $this->assertStringNotContainsString('evil.test', $css);
        $this->assertStringNotContainsString('<script', $css);
        $this->assertStringContainsString('color:red', $css);
    }
    public function test_new_blocks_and_reusable_block_render(): void
    {
        Modules::setEnabled('portfolio', true);
        ShowcaseItem::create(['type'=>'portfolio','title'=>'پروژه بلوکی','slug'=>'block-project','is_published'=>true]);
        $reusable = ReusableBlock::create([
            'title'=>'دعوت مشترک','slug'=>'shared-cta','is_active'=>true,
            'blocks'=>[['type'=>'cta','data'=>['title'=>'دعوت قابل استفاده مجدد','button_text'=>'تماس','button_url'=>'/contact']]],
        ]);
        Page::create([
            'title'=>'صفحه صنعتی','slug'=>'industrial-page','is_published'=>true,
            'blocks'=>[
                ['type'=>'spec_table','data'=>['title'=>'مشخصات فنی','items'=>[['label'=>'توان','value'=>'۱۰۰ کیلووات']],'_bg'=>'soft']],
                ['type'=>'process','data'=>['title'=>'فرایند','items'=>[['title'=>'استعلام','text'=>'ثبت درخواست']]]],
                ['type'=>'portfolio','data'=>['title'=>'پروژه‌ها','limit'=>3]],
                ['type'=>'reusable','data'=>['reusable_block_id'=>$reusable->id]],
            ],
        ]);
        $this->get('/page/industrial-page')->assertOk()
            ->assertSee('مشخصات فنی')->assertSee('۱۰۰ کیلووات')
            ->assertSee('پروژه بلوکی')->assertSee('دعوت قابل استفاده مجدد');
    }
    public function test_custom_content_type_public_pages(): void
    {
        $type = ContentType::create([
            'name'=>'شعبه‌ها','slug'=>'branches','is_active'=>true,
            'fields'=>[
                ['key'=>'city','label'=>'شهر','type'=>'text','required'=>true,'show_in_list'=>true],
                ['key'=>'phone','label'=>'تلفن','type'=>'text'],
            ],
        ]);
        ContentEntry::create([
            'content_type_id'=>$type->id,'title'=>'شعبه تهران','slug'=>'tehran-branch',
            'data'=>['city'=>'تهران','phone'=>'02100000000'],'is_published'=>true,
        ]);
        $this->get('/content/branches')->assertOk()->assertSee('شعبه تهران')->assertSee('تهران');
        $this->get('/content/branches/tehran-branch')->assertOk()->assertSee('02100000000');
    }
    public function test_export_import_never_carries_secrets(): void
    {
        Setting::set('site_name', 'سایت مبدأ', 'general');
        Setting::set('zibal_merchant', 'secret-merchant', 'payment');
        Setting::set('head_scripts', '<script>secret()</script>', 'operations');
        Page::create(['title'=>'برگه صادراتی','slug'=>'exported-page','is_published'=>true]);
        $export = SiteTransfer::export();
        $json = json_encode($export, JSON_UNESCAPED_UNICODE);
        $this->assertStringNotContainsString('secret-merchant', $json);
        $this->assertStringNotContainsString('secret()', $json);
        Setting::set('site_name', 'سایت مقصد', 'general');
        $summary = SiteTransfer::import($export);
        $this->assertGreaterThan(0, $summary['settings']);
        $this->assertSame('سایت مبدأ', Setting::get('site_name'));
        $this->assertSame('secret-merchant', Setting::get('zibal_merchant'));
    }
    public function test_maintenance_mode_blocks_guests_not_admins(): void
    {
        Setting::set('maintenance_enabled', '1', 'operations');
        Setting::set('maintenance_title', 'در حال به‌روزرسانی', 'operations');
        $this->get('/')->assertStatus(503)->assertSee('در حال به‌روزرسانی');
        $admin = User::factory()->create(['is_admin'=>true,'role'=>'admin']);
        $this->actingAs($admin)->get('/')->assertOk();
    }
    public function test_booking_module_request(): void
    {
        ProfileApplier::apply('medical');
        $this->get('/booking')->assertOk()->assertSee('درخواست نوبت');
        $this->post('/booking', ['name'=>'بیمار نمونه','phone'=>'09120000000','service'=>'ویزیت'])
            ->assertSessionHas('success');
        $this->assertSame(1, BookingRequest::count());
        Modules::setEnabled('booking', false);
        // v4 capability switch: the profile saved commerce_booking_enabled
        // explicitly, and an explicit capability wins over the module
        // toggle, so closing booking means turning the capability off.
        Setting::set('commerce_booking_enabled', '0', 'commerce');
        $this->get('/booking')->assertNotFound();
    }
    public function test_slug_can_repeat_on_another_site(): void
    {
        $primary = \App\Models\Site::primary();
        $other = \App\Models\Site::create(['name'=>'سایت دوم','domain'=>'second.example','is_active'=>true]);
        Page::create(['title'=>'درباره ما','slug'=>'about-us','site_id'=>$primary->id,'is_published'=>true]);
        Page::create(['title'=>'درباره ما','slug'=>'about-us','site_id'=>$other->id,'is_published'=>true]);
        $this->assertSame(2, Page::withoutGlobalScope('site')->where('slug', 'about-us')->count());
    }
    public function test_make_commands_create_skeletons(): void
    {
        // Clean before and after: the skeletons are real files in the
        // working tree, and leaving them made every second run fail.
        $cleanup = function (): void {
            \Illuminate\Support\Facades\File::deleteDirectory(resource_path('views/themes/test-theme-v3'));
            \Illuminate\Support\Facades\File::delete(app_path('Modules/TestModuleV3Module.php'));
            \Illuminate\Support\Facades\File::delete(resource_path('views/front/partials/blocks/test_block_v3.blade.php'));
        };
        $cleanup();
        try {
            $this->artisan('make:arman-theme', ['key'=>'test-theme-v3'])->assertSuccessful();
            $this->assertFileExists(resource_path('views/themes/test-theme-v3/theme.json'));
            $this->artisan('make:arman-module', ['key'=>'test_module_v3'])->assertSuccessful();
            $this->assertFileExists(app_path('Modules/TestModuleV3Module.php'));
            $this->artisan('make:arman-block', ['key'=>'test_block_v3'])->assertSuccessful();
            $this->assertFileExists(resource_path('views/front/partials/blocks/test_block_v3.blade.php'));
        } finally {
            $cleanup();
        }
    }
}
