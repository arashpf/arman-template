<?php
namespace Tests\Feature;
use App\Support\ClientDelivery;
use Tests\TestCase;
class Fix33DeliveryLogoTest extends TestCase
{
    public function test_logo_and_favicon_are_one_checklist_item(): void
    {
        $labels = array_column(ClientDelivery::checklist()['items'], 'label');
        $this->assertContains('لوگو و فاوآیکون', $labels);
        $this->assertNotContains('فاوآیکون', $labels);
        $this->assertNotContains('لوگو', $labels);
    }

    public function test_brand_section_has_only_one_logo_upload(): void
    {
        $brand = config('site_settings.brand');
        $this->assertArrayHasKey('site_logo', $brand);
        $this->assertArrayNotHasKey('site_favicon', $brand);
        $this->assertArrayNotHasKey('site_logo_dark', $brand);
        $this->assertArrayNotHasKey('og_image', $brand);
        $this->assertArrayNotHasKey('brand_custom_code', $brand);
    }

    public function test_demo_items_delete_here_without_edit_links(): void
    {
        foreach (ClientDelivery::checklist()['items'] as $item) {
            if ($item['label'] === 'محتوای نمونه/دمو' && $item['status'] !== 'pass') {
                $this->assertNull($item['url']);
                foreach ($item['links'] ?? [] as $link) {
                    $this->assertContains($link['type'], ['page', 'product']);
                    $this->assertArrayNotHasKey('url', $link);
                }
            }
        }
        $this->assertTrue(true);
    }
}
