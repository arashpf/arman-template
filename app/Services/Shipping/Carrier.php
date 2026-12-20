<?php
namespace App\Services\Shipping;

use App\Models\Order;
use App\Models\Shipment;

/**
 * Carrier abstraction (v8). Implementations talk to a postal/courier API
 * (or, like ManualCarrier, just record what staff enter by hand). No
 * implementation may throw on label/tracking lookup for a normal order —
 * return a result array so checkout/admin flows degrade gracefully.
 */
interface Carrier
{
    public function key(): string;

    public function label(): string;

    /**
     * Create a shipment label with the carrier.
     * @return array{ok:bool,tracking_code:?string,error:?string,meta:array}
     */
    public function createLabel(Order $order, Shipment $shipment): array;

    /** Public tracking URL for a code, or null when unknown. */
    public function trackingUrl(?string $trackingCode): ?string;

    /**
     * Latest carrier status for a shipment, or null when the carrier
     * cannot be polled (manual carriers).
     * @return array{status:string,note:?string,location:?string}|null
     */
    public function fetchStatus(Shipment $shipment): ?array;
}
