<?php
namespace Tests\Feature;
use App\Filament\Pages\DeliveryChecklist;
use App\Models\Product;
use App\Models\Site;
use App\Models\User;
use App\Services\ProfileApplier;
use App\Support\ClientDelivery;
use App\Support\CurrentSite;
use App\Support\SiteExporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class Fix110DemoDeletePersistsTest extends TestCase
{
    use RefreshDatabase;
    private function demoItem(): array
    {
        foreach (ClientDelivery::checklist()['items'] as $item) {
            if ($item['label'] === 'محتوای نمونه/دمو') return $item;
        }
        $this->fail('demo checklist item missing');
    }
    public function test_deleted_demo_stays_deleted_for_session_site(): void
    {
        $primary = Site::create(['name' => 'اصلی', 'domain' => '127.0.0.1', 'is_primary' => true, 'is_active' => true]);
        $mihan = Site::create(['name' => 'میهن', 'domain' => 'mihansangshekan.com', 'is_primary' => false, 'is_active' => true]);
        $demo = ['title' => 'دستگاه نمونه صنعتی', 'slug' => 'industrial-machine-demo',
            'excerpt' => 'x', 'description' => '<p>x</p>', 'is_published' => true];
        $primaryCopy = Product::create([...$demo, 'site_id' => $primary->id]);
        $mihanCopy = Product::create([...$demo, 'site_id' => $mihan->id]);
        $mihanDupe = Product::create([...$demo, 'site_id' => $mihan->id]);

        // Builder works on Mihan (session) while the domain resolves to
        // the primary site: checklist must list Mihan's copies only.
        CurrentSite::set($primary);
        session(['arman_current_site_id' => $mihan->id]);
        $item = $this->demoItem();
        $ids = array_column($item['links'] ?? [], 'id');
        $this->assertContains($mihanCopy->id, $ids);
        $this->assertNotContains($primaryCopy->id, $ids);

        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);
        (new DeliveryChecklist())->deleteDemo('product', $mihanCopy->id);

        // Both Mihan copies gone, primary copy untouched, checklist green
        // on re-open, export carries no demo product for Mihan.
        $this->assertDatabaseMissing('products', ['id' => $mihanCopy->id]);
        $this->assertDatabaseMissing('products', ['id' => $mihanDupe->id]);
        $this->assertDatabaseHas('products', ['id' => $primaryCopy->id]);
        $this->assertSame('pass', $this->demoItem()['status']);
        $data = SiteExporter::siteData($mihan, 'mihansangshekan.com');
        $slugs = array_column($data['tables']['products'] ?? [], 'slug');
        $this->assertNotContains('industrial-machine-demo', $slugs);

        // Re-applying the industrial profile must not recreate it.
        CurrentSite::set($mihan);
        ProfileApplier::apply('industrial', true, false);
        $this->assertSame(0, Product::withoutGlobalScope('site')
            ->where('site_id', $mihan->id)->where('slug', 'industrial-machine-demo')->count());
        $this->assertSame('pass', $this->demoItem()['status']);
        CurrentSite::reset();
    }
}
