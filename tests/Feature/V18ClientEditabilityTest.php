<?php
namespace Tests\Feature;

use App\Models\Article;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Site;
use App\Models\User;
use App\Support\ClientDelivery;
use App\Support\ClientPermissions;
use App\Support\CurrentSite;
use App\Support\CustomCode;
use App\Support\EditableContent;
use App\Support\SiteExporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * v18: customer editability + per-site customer permissions.
 * Placeholders/blocks follow panel data, the permission matrix is
 * enforced server-side, and both survive the customer zip round-trip.
 */
class V18ClientEditabilityTest extends TestCase
{
    use RefreshDatabase;

    private function siteWithClient(array $levels = []): array
    {
        $site = Site::create(['name' => 'میهن', 'domain' => 'mihan.example.com',
            'is_primary' => false, 'is_active' => true]);
        $client = User::create(['name' => 'مشتری', 'email' => 'c'.uniqid().'@example.com',
            'password' => 'password123', 'role' => 'customer']);
        $client->sites()->attach($site->id, ['role' => 'client']);
        if ($levels !== []) ClientPermissions::setForSite($site, $levels);
        return [$site, $client];
    }

    public function test_placeholders_render_escaped_site_values(): void
    {
        [$site] = $this->siteWithClient();
        Setting::set("site:{$site->id}:phone", '09120000000');
        Setting::set("site:{$site->id}:editable_hero_title", '<script>alert(1)</script>میهن');
        CurrentSite::set($site);

        $html = CustomCode::render('<a href="tel:{{site.phone}}">{{site.phone}}</a><h1>{{hero.title}}</h1>');
        $this->assertStringContainsString('09120000000', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    public function test_placeholders_are_isolated_per_site_and_unknown_ones_kept(): void
    {
        [$mine] = $this->siteWithClient();
        $other = Site::create(['name' => 'دیگر', 'domain' => 'other.example.com',
            'is_primary' => false, 'is_active' => true]);
        Setting::set("site:{$mine->id}:phone", '09121111111');
        Setting::set("site:{$other->id}:phone", '09122222222');

        CurrentSite::set($mine);
        $this->assertStringContainsString('09121111111', CustomCode::render('{{site.phone}}'));
        CurrentSite::set($other);
        $this->assertStringContainsString('09122222222', CustomCode::render('{{site.phone}}'));
        // Unknown placeholders and plain code render unchanged (BC).
        $this->assertSame('<p>{{unknown.thing}}</p>', CustomCode::render('<p>{{unknown.thing}}</p>'));
        $this->assertSame('<p>سلام</p>', CustomCode::render('<p>سلام</p>'));
    }

    public function test_dangerous_url_values_are_neutralized(): void
    {
        [$site] = $this->siteWithClient();
        Setting::set("site:{$site->id}:editable_hero_button_url", 'javascript:alert(1)');
        CurrentSite::set($site);
        $html = CustomCode::render('<a href="{{hero.button_url}}">کلیک</a>');
        $this->assertStringContainsString('href="#"', $html);
        $this->assertStringNotContainsString('javascript:', $html);
    }

    public function test_products_block_only_published_current_site(): void
    {
        [$site] = $this->siteWithClient();
        $other = Site::create(['name' => 'دیگر', 'domain' => 'o.example.com',
            'is_primary' => false, 'is_active' => true]);
        Product::create(['title' => 'سنگ‌شکن فکی', 'slug' => 'jaw', 'site_id' => $site->id, 'is_published' => true]);
        Product::create(['title' => 'پیش‌نویس', 'slug' => 'draft', 'site_id' => $site->id, 'is_published' => false]);
        Product::create(['title' => 'محصول سایت دیگر', 'slug' => 'other-p', 'site_id' => $other->id, 'is_published' => true]);

        CurrentSite::set($site);
        $html = CustomCode::render('<section>[[products]]</section>');
        $this->assertStringContainsString('سنگ‌شکن فکی', $html);
        $this->assertStringContainsString('/products/jaw', $html);
        $this->assertStringNotContainsString('پیش‌نویس', $html);
        $this->assertStringNotContainsString('محصول سایت دیگر', $html);
    }

    public function test_articles_block_renders_published_articles(): void
    {
        [$site] = $this->siteWithClient();
        Article::create(['title' => 'خبر اول', 'slug' => 'news-1', 'site_id' => $site->id,
            'is_published' => true, 'published_at' => now()->subDay()]);
        Article::create(['title' => 'خبر مخفی', 'slug' => 'news-2', 'site_id' => $site->id,
            'is_published' => false]);
        CurrentSite::set($site);
        $html = CustomCode::render('[[articles:3]]');
        $this->assertStringContainsString('خبر اول', $html);
        $this->assertStringNotContainsString('خبر مخفی', $html);
    }

    public function test_permission_off_denies_policy_and_page(): void
    {
        [$site, $client] = $this->siteWithClient(array_merge(
            ClientPermissions::defaults(), ['products' => 'none', 'homepage' => 'none']));
        $product = Product::create(['title' => 'پ', 'slug' => 'p1', 'site_id' => $site->id, 'is_published' => true]);
        CurrentSite::set($site);

        $this->assertFalse($client->can('viewAny', Product::class));
        $this->assertFalse($client->can('view', $product));
        $this->assertFalse($client->can('create', Product::class));
        $this->assertFalse($client->can('update', $product));

        $this->actingAs($client, 'customer');
        $this->assertFalse(\App\Filament\Customer\Pages\CustomerContent::canAccess());
        $this->get('/customer/customer-content')->assertForbidden();
    }

    public function test_view_only_cannot_create_edit_or_delete(): void
    {
        [$site, $client] = $this->siteWithClient(array_merge(
            ClientPermissions::defaults(), ['products' => 'view']));
        $product = Product::create(['title' => 'پ', 'slug' => 'p2', 'site_id' => $site->id, 'is_published' => true]);
        CurrentSite::set($site);

        $this->assertTrue($client->can('viewAny', Product::class));
        $this->assertTrue($client->can('view', $product));
        $this->assertFalse($client->can('create', Product::class));
        $this->assertFalse($client->can('update', $product));
        $this->assertFalse($client->can('delete', $product));
    }

    public function test_delete_level_grants_delete_and_presets_are_valid(): void
    {
        [$site, $client] = $this->siteWithClient(ClientPermissions::presets()['manager'][1]);
        $product = Product::create(['title' => 'پ', 'slug' => 'p3', 'site_id' => $site->id, 'is_published' => true]);
        CurrentSite::set($site);
        $this->assertTrue($client->can('delete', $product));

        foreach (ClientPermissions::presets() as $key => [$label, $levels]) {
            $this->assertSame(array_keys(ClientPermissions::MODULES), array_keys($levels), $key);
            foreach ($levels as $level) $this->assertArrayHasKey($level, ClientPermissions::LEVELS);
        }
        // «فقط محتوا» must not expose orders/coupons/customers/reports.
        $content = ClientPermissions::presets()['content'][1];
        foreach (['orders', 'coupons', 'customers', 'reports'] as $module) {
            $this->assertSame('none', $content[$module]);
        }
    }

    public function test_defaults_preserve_v17_fixed_access(): void
    {
        [$site, $client] = $this->siteWithClient(); // nothing configured
        $product = Product::create(['title' => 'پ', 'slug' => 'p4', 'site_id' => $site->id, 'is_published' => true]);
        CurrentSite::set($site);
        $this->assertTrue($client->can('viewAny', Product::class));
        $this->assertTrue($client->can('create', Product::class));
        $this->assertTrue($client->can('update', $product));
        $this->assertFalse($client->can('delete', $product)); // as before v18
        $this->actingAs($client, 'customer');
        // v19: homepage editing is not in the PDF model; default off.
        $this->assertFalse(\App\Filament\Customer\Pages\CustomerContent::canAccess());
    }

    public function test_builder_admin_is_never_restricted_by_matrix(): void
    {
        [$site] = $this->siteWithClient(array_fill_keys(array_keys(ClientPermissions::MODULES), 'none'));
        $admin = User::create(['name' => 'مدیر', 'email' => 'a@example.com',
            'password' => 'password123', 'role' => 'admin', 'is_admin' => true]);
        $product = Product::create(['title' => 'پ', 'slug' => 'p5', 'site_id' => $site->id, 'is_published' => true]);
        CurrentSite::set($site);
        $this->assertTrue($admin->can('viewAny', Product::class));
        $this->assertTrue($admin->can('update', $product));
        $this->assertTrue($admin->can('delete', $product));
    }

    public function test_customer_content_save_is_whitelisted_to_own_site(): void
    {
        [$site] = $this->siteWithClient();
        EditableContent::save($site, [
            'editable_hero_title' => 'عنوان جدید',
            'phone' => '09123333333',
            'header_custom_code' => '<script>evil</script>', // must be ignored
            'zibal_merchant' => 'secret',                     // must be ignored
        ]);
        $this->assertSame('عنوان جدید', EditableContent::value('editable_hero_title', $site));
        $this->assertSame('09123333333', EditableContent::value('phone', $site));
        $this->assertNull(Setting::where('key', "site:{$site->id}:header_custom_code")->first());
        $this->assertNull(Setting::where('key', "site:{$site->id}:zibal_merchant")->first());
    }

    public function test_permissions_and_editable_content_survive_zip_round_trip(): void
    {
        [$site] = $this->siteWithClient(array_merge(
            ClientPermissions::defaults(), ['coupons' => 'none', 'products' => 'view']));
        EditableContent::save($site, ['editable_hero_title' => 'میهن سنگ‌شکن', 'phone' => '09124444444']);

        $data = SiteExporter::siteData($site, 'mihansangshekan.com');
        $this->assertArrayHasKey('client_permissions', $data['settings']);
        $this->assertSame('میهن سنگ‌شکن', $data['settings']['editable_hero_title']['value']);

        // Simulate the customer install: wipe + import into a primary site.
        Setting::query()->delete();
        Site::create(['name' => 'اصلی', 'domain' => null, 'is_primary' => true, 'is_active' => true]);
        SiteExporter::importData($data);

        $matrix = ClientPermissions::forSite(null);
        $this->assertSame('none', $matrix['coupons']);
        $this->assertSame('view', $matrix['products']);
        $this->assertSame('میهن سنگ‌شکن', EditableContent::value('editable_hero_title'));
        $this->assertSame('09124444444', EditableContent::value('phone'));
    }

    public function test_builder_permissions_page_not_in_customer_package(): void
    {
        $this->assertTrue(SiteExporter::isExcludedFromCustomerPackage('app/Filament/Pages/CustomerAccess.php'));
        $this->assertTrue(SiteExporter::isExcludedFromCustomerPackage('resources/views/filament/pages/customer-access.blade.php'));
        $this->assertFalse(SiteExporter::isExcludedFromCustomerPackage('app/Filament/Customer/Pages/CustomerContent.php'));
        $this->assertFalse(SiteExporter::isExcludedFromCustomerPackage('app/Support/ClientPermissions.php'));
        $this->assertFalse(SiteExporter::isExcludedFromCustomerPackage('app/Support/EditableContent.php'));
    }

    public function test_checklist_warns_about_hardcoded_customer_content(): void
    {
        [$site] = $this->siteWithClient();
        session(['arman_current_site_id' => $site->id]);
        Setting::set("site:{$site->id}:header_custom_code",
            '<a href="tel:09121886271">تماس</a><a href="mailto:info@mihansangshekan.com">ایمیل</a>');
        Setting::set("site:{$site->id}:home_custom_code",
            '<a href="/products/jaw">فکی</a><a href="/products/cone">مخروطی</a>');

        $warnings = ClientDelivery::hardcodedContentWarnings();
        $this->assertNotEmpty($warnings);
        $labels = array_column(ClientDelivery::checklist()['items'], 'label');
        $this->assertContains('محتوای قابل ویرایش مشتری', $labels);
        $this->assertContains('دسترسی‌های پنل مشتری', $labels);
        $this->assertContains('تست پنل مشتری قبل از تحویل', $labels);

        // Placeholders/blocks instead of hardcoded values: warning clears.
        Setting::set("site:{$site->id}:header_custom_code",
            '<a href="tel:{{site.phone}}">{{site.phone}}</a><a href="mailto:{{site.email}}">ایمیل</a>');
        Setting::set("site:{$site->id}:home_custom_code", '<h1>{{hero.title}}</h1>[[products]]');
        $this->assertSame([], ClientDelivery::hardcodedContentWarnings());
    }

    public function test_header_product_strip_still_works_with_placeholders(): void
    {
        [$site] = $this->siteWithClient();
        Product::create(['title' => 'راک اند راک', 'slug' => 'rock', 'site_id' => $site->id, 'is_published' => true]);
        Setting::set("site:{$site->id}:phone", '09125555555');
        CurrentSite::set($site);
        $html = CustomCode::renderHeader(
            '<header>{{site.phone}}<div class="mss-strip"><div class="mss-strip-in">قدیمی</div></div></header>');
        $this->assertStringContainsString('09125555555', $html);
        $this->assertStringContainsString('راک اند راک', $html);
    }
}
