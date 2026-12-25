<?php
namespace Tests\Feature;

use App\Models\Product;
use App\Models\Site;
use App\Support\ProductContentImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** fix50: JSON product-content pack updates one site's products by slug. */
class Fix50ProductContentImportTest extends TestCase
{
    use RefreshDatabase;

    private function site(string $domain): Site
    {
        return Site::create(['name' => $domain, 'domain' => $domain,
            'is_primary' => false, 'is_active' => true]);
    }

    private function pack(): array
    {
        return ['site_domain' => 'mihan.example.com', 'products' => [[
            'slug' => 'jaw-crusher',
            'excerpt' => 'خلاصه تازه',
            'description' => '<h2>معرفی</h2><p>متن</p><script>alert(1)</script>',
            'specs' => [['label' => 'کاربرد', 'value' => 'خردایش اولیه'], ['label' => '', 'value' => 'x']],
            'meta_title' => 'سنگ شکن فکی | میهن',
            'meta_description' => 'توضیح متا',
            'price' => 999,
        ]]];
    }

    public function test_updates_only_target_site_product_and_sanitizes(): void
    {
        $site = $this->site('mihan.example.com');
        $other = $this->site('other.example.com');
        $p = Product::create(['title' => 'سنگ شکن فکی', 'slug' => 'jaw-crusher',
            'site_id' => $site->id, 'price' => 100]);
        $o = Product::create(['title' => 'دیگر', 'slug' => 'jaw-crusher',
            'site_id' => $other->id, 'excerpt' => 'دست‌نخورده']);

        $r = ProductContentImporter::import($this->pack(), $site);

        $this->assertSame(1, $r['updated']);
        $this->assertSame(0, $r['skipped']);
        $p->refresh(); $o->refresh();
        $this->assertSame('خلاصه تازه', $p->excerpt);
        $this->assertStringNotContainsString('<script>', (string) $p->description);
        $this->assertSame([['label' => 'کاربرد', 'value' => 'خردایش اولیه']], $p->specs);
        $this->assertSame('سنگ شکن فکی | میهن', $p->meta_title);
        $this->assertSame(100, $p->price); // price never touched
        $this->assertSame('دست‌نخورده', $o->excerpt);
    }

    public function test_dry_run_writes_nothing(): void
    {
        $site = $this->site('mihan.example.com');
        $p = Product::create(['title' => 'x', 'slug' => 'jaw-crusher', 'site_id' => $site->id]);

        $r = ProductContentImporter::import($this->pack(), $site, dryRun: true);

        $this->assertSame(1, $r['updated']);
        $this->assertNull($p->fresh()->excerpt);
    }

    public function test_missing_product_and_domain_guard_are_skipped(): void
    {
        $site = $this->site('mihan.example.com');
        $r = ProductContentImporter::import($this->pack(), $site);
        $this->assertSame(0, $r['updated']);
        $this->assertSame(1, $r['skipped']);

        $wrong = $this->site('wrong.example.com');
        Product::create(['title' => 'x', 'slug' => 'jaw-crusher', 'site_id' => $wrong->id]);
        $r2 = ProductContentImporter::import($this->pack(), $wrong);
        $this->assertSame(0, $r2['updated']);
        $this->assertNotEmpty($r2['errors']);
    }

    public function test_command_dry_run_and_real_run(): void
    {
        $site = $this->site('mihan.example.com');
        $p = Product::create(['title' => 'سنگ شکن فکی', 'slug' => 'jaw-crusher', 'site_id' => $site->id]);
        $file = tempnam(sys_get_temp_dir(), 'pack').'.json';
        file_put_contents($file, json_encode($this->pack(), JSON_UNESCAPED_UNICODE));

        try {
            $this->artisan('arman:import-product-content', ['file' => $file,
                '--site' => 'mihan.example.com', '--dry-run' => true])->assertSuccessful();
            $this->assertNull($p->fresh()->excerpt);

            $this->artisan('arman:import-product-content', ['file' => $file,
                '--site' => (string) $site->id])->assertSuccessful();
            $this->assertSame('خلاصه تازه', $p->fresh()->excerpt);
        } finally {
            @unlink($file);
        }
    }
}
