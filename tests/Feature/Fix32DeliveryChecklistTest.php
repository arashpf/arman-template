<?php
namespace Tests\Feature;
use App\Support\ClientDelivery;
use Tests\TestCase;
class Fix32DeliveryChecklistTest extends TestCase
{
    public function test_admin_password_item_is_not_in_client_checklist(): void
    {
        $labels = array_column(ClientDelivery::checklist()['items'], 'label');
        $this->assertNotContains('حساب مدیر و رمز نصب', $labels);
    }

    public function test_demo_item_links_point_to_exact_records(): void
    {
        foreach (ClientDelivery::checklist()['items'] as $item) {
            if ($item['label'] === 'محتوای نمونه/دمو' && $item['status'] !== 'pass') {
                $this->assertNotEmpty($item['links'] ?? []);
                foreach ($item['links'] as $link) {
                    // fix-33: direct delete here, no edit link (was 404).
                    $this->assertContains($link['type'], ['page', 'product']);
                    $this->assertIsInt($link['id']);
                }
            }
        }
        $this->assertTrue(true);
    }
}
