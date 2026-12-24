<?php
namespace Tests\Feature;
use App\Support\ClientDelivery;
use Tests\TestCase;
class Fix31DeliveryChecklistTest extends TestCase
{
    public function test_every_incomplete_item_has_fix_link_or_action(): void
    {
        foreach (ClientDelivery::checklist()['items'] as $item) {
            $this->assertArrayHasKey('action', $item);
            if ($item['status'] !== 'pass') {
                $this->assertTrue(!empty($item['url']) || !empty($item['action']), $item['label']);
            }
        }
    }
}
