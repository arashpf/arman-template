<?php
namespace Tests\Feature;
use App\Models\Page;
use App\Models\SeoBacklink;
use App\Models\SeoKeyword;
use App\Models\Site;
use App\Support\CurrentSite;
use App\Support\SeoAudit;
use App\Support\SiteExporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class V16SeoCenterTest extends TestCase
{
    use RefreshDatabase;
    public function test_seo_data_is_per_site_and_exports_without_builder_tool(): void
    {
        $a = Site::create(['name'=>'الف','domain'=>'a.example.com','is_primary'=>false,'is_active'=>true]);
        $b = Site::create(['name'=>'ب','domain'=>'b.example.com','is_primary'=>false,'is_active'=>true]);
        SeoKeyword::create(['site_id'=>$a->id,'keyword'=>'سنگ شکن فکی','target_url'=>'/products']);
        SeoKeyword::create(['site_id'=>$b->id,'keyword'=>'کلمه سایت دیگر']);
        SeoBacklink::create(['site_id'=>$a->id,'source_url'=>'https://example.org/post','target_url'=>'/products','anchor_text'=>'سنگ شکن']);
        Page::create(['site_id'=>$a->id,'title'=>'محصولات','slug'=>'products-page','is_published'=>true]);
        CurrentSite::set($a);
        $report = SeoAudit::report();
        $this->assertSame(1, $report['keywords']->count());
        $this->assertSame(1, $report['backlinks']->count());
        $this->assertNotEmpty($report['issues']); // missing meta description
        $data = SiteExporter::siteData($a, 'a.example.com');
        $this->assertSame('سنگ شکن فکی', $data['tables']['seo_keywords'][0]['keyword']);
        $this->assertTrue(SiteExporter::isExcludedFromCustomerPackage('app/Filament/Pages/SeoCenter.php'));
        $this->assertTrue(SiteExporter::isExcludedFromCustomerPackage('app/Support/SeoAudit.php'));
        CurrentSite::reset();
    }
}
