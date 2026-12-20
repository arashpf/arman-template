<?php
namespace App\Services\Shipping;

use App\Models\Order;
use App\Models\Shipment;
use Illuminate\Support\Str;

/**
 * Manual carrier (v8 default): staff enter the tracking code from the
 * post office/courier receipt; the label is the printable in-app label.
 * Tracking URL templates for known carriers live in config
 * (arman.v8.shipping.tracking_urls) so post/tipax codes entered manually
 * still link to the carrier's public tracking page.
 */
class ManualCarrier implements Carrier
{
    public function __construct(private string $carrierKey = 'manual', private ?string $carrierLabel = null) {}

    public function key(): string { return $this->carrierKey; }

    public function label(): string
    {
        return $this->carrierLabel ?? match ($this->carrierKey) {
            'post' => 'پست جمهوری اسلامی',
            'tipax' => 'تیپاکس',
            'courier' => 'پیک موتوری',
            default => 'ارسال دستی',
        };
    }

    public function createLabel(Order $order, Shipment $shipment): array
    {
        // Internal reference until staff enter the carrier's real code.
        return ['ok' => true,
            'tracking_code' => $shipment->tracking_code ?: 'ARM-'.strtoupper(Str::random(10)),
            'error' => null, 'meta' => ['manual' => true]];
    }

    public function trackingUrl(?string $trackingCode): ?string
    {
        if (!$trackingCode) return null;
        $template = config('arman.v8.shipping.tracking_urls.'.$this->carrierKey);
        return $template ? str_replace('{code}', urlencode($trackingCode), (string) $template) : null;
    }

    public function fetchStatus(Shipment $shipment): ?array
    {
        return null; // Manual carrier: status is updated by staff.
    }
}
