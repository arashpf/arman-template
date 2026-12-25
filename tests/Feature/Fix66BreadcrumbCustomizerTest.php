<?php
namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Site;
use App\Support\CurrentSite;
use App\Support\SiteExporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** fix66: breadcrumb is per-site customizable — «نمایش مسیر صفحه
 *  (بردکرامب)» on/off (default on) and «اندازه فونت مسیر صفحه»
 *  small/medium/large in شخصی‌ساز ← قالب و رنگ‌ها. User: if he does
 *  not want it on a site, he must be able to turn it off for that
 *  site only. */
class Fix66BreadcrumbCustomizerTest extends TestCase
{
    use RefreshDatabase;

    private function makeProduct(): void
    {
        $category = Category::create(['name' => 'سنگ شکن', 'slug' => 'sang-shekan']);
        Product::create([
            'title' => 'سنگ شکن BNSA', 'slug' => 'sang-shekan-bnsa',
            'excerpt' => 'سنگ‌شکن صنعتی.', 'description' => '<p>توضیح</p>',
            'category_id' => $category->id, 'is_published' => true,
        ]);
        Article::create([
            'title' => 'مقاله نمونه', 'slug' => 'sample-article',
            'body' => '<p>متن</p>', 'is_published' => true,
        ]);
    }

    public function test_customizer_fields_exist_in_theme_section(): void
    {
        $this->assertContains('breadcrumb_enabled', \App\Filament\Pages\Customizer::KEYS);
        $this->assertContains('breadcrumb_font_size', \App\Filament\Pages\Customizer::KEYS);
        $theme = config('site_settings.theme');
        $this->assertSame('نمایش مسیر صفحه (بردکرامب)', $theme['breadcrumb_enabled']['label']);
        $this->assertSame('toggle', $theme['breadcrumb_enabled']['type']);
        $this->assertSame('اندازه فونت مسیر صفحه', $theme['breadcrumb_font_size']['label']);
        $this->assertSame(
            ['small' => 'کوچک', 'medium' => 'متوسط', 'large' => 'بزرگ'],
            $theme['breadcrumb_font_size']['options']
        );
    }

    public function test_default_on_medium(): void
    {
        $this->makeProduct();
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString('class="arman-breadcrumb arman-breadcrumb--medium arman-breadcrumb--pos-top-right"', $html);
    }

    public function test_off_hides_breadcrumb_on_product_and_article(): void
    {
        $this->makeProduct();
        Setting::set('breadcrumb_enabled', '0', 'theme');

        $product = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringNotContainsString('arman-breadcrumb--', $product);
        $this->assertStringNotContainsString('aria-label="مسیر صفحه"', $product);

        $article = $this->get('/articles/sample-article')->assertOk()->getContent();
        $this->assertStringNotContainsString('arman-breadcrumb--', $article);
    }

    public function test_font_size_classes(): void
    {
        $this->makeProduct();

        Setting::set('breadcrumb_font_size', 'small', 'theme');
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString('arman-breadcrumb--small', $html);
        $this->assertStringContainsString('font-size:13px', $html);

        Setting::set('breadcrumb_font_size', 'large', 'theme');
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString('arman-breadcrumb--large', $html);
        $this->assertStringContainsString('font-size:16px', $html);

        // Invalid value falls back to medium.
        Setting::set('breadcrumb_font_size', 'huge', 'theme');
        $html = $this->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringContainsString('arman-breadcrumb--medium', $html);
    }

    public function test_per_site_isolation(): void
    {
        $this->makeProduct();
        $siteA = Site::create(['name' => 'سایت الف', 'domain' => 'a.example.com', 'is_primary' => false, 'is_active' => true]);
        $siteB = Site::create(['name' => 'سایت ب', 'domain' => 'b.example.com', 'is_primary' => false, 'is_active' => true]);
        // One product per site (front pages are site-scoped).
        Product::where('slug', 'sang-shekan-bnsa')->update(['site_id' => $siteA->id]);
        Product::create([
            'title' => 'محصول سایت ب', 'slug' => 'site-b-product',
            'excerpt' => 'نمونه.', 'description' => '<p>توضیح</p>',
            'is_published' => true, 'site_id' => $siteB->id,
        ]);
        Setting::set("site:{$siteA->id}:breadcrumb_enabled", '0', 'theme');
        Setting::set("site:{$siteA->id}:breadcrumb_font_size", 'large', 'theme');

        CurrentSite::set($siteA);
        $this->assertSame('0', (string) Setting::get('breadcrumb_enabled', '1'));
        // Local preview: the opened project (session) resolves the site.
        $html = $this->withSession(['arman_current_site_id' => $siteA->id])
            ->get('/products/sang-shekan-bnsa')->assertOk()->getContent();
        $this->assertStringNotContainsString('arman-breadcrumb--', $html);

        CurrentSite::set($siteB);
        $this->assertSame('1', (string) Setting::get('breadcrumb_enabled', '1'));
        $html = $this->withSession(['arman_current_site_id' => $siteB->id])
            ->get('/products/site-b-product')->assertOk()->getContent();
        $this->assertStringContainsString('arman-breadcrumb--medium', $html);

        CurrentSite::reset();
    }

    public function test_export_carries_site_breadcrumb_settings(): void
    {
        $site = Site::create(['name' => 'میهن سنگ‌شکن', 'domain' => 'mihansangshekan.com', 'is_primary' => false, 'is_active' => true]);
        Setting::set('breadcrumb_enabled', '1', 'theme');
        Setting::set("site:{$site->id}:breadcrumb_enabled", '0', 'theme');
        Setting::set("site:{$site->id}:breadcrumb_font_size", 'small', 'theme');

        $data = SiteExporter::siteData($site, 'mihansangshekan.com');
        $this->assertSame('0', (string) $data['settings']['breadcrumb_enabled']['value']);
        $this->assertSame('small', (string) $data['settings']['breadcrumb_font_size']['value']);
    }
}
