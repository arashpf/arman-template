<?php
namespace App\Services;

use App\Models\BookingRequest;
use App\Models\CalendarBooking;
use App\Models\ClinicAppointment;
use App\Models\KitchenTicket;
use App\Models\Lead;
use App\Models\Order;
use App\Models\PurchaseRequest;
use App\Models\TableOrder;
use App\Models\VendorPayout;
use InvalidArgumentException;
use RuntimeException;

/**
 * Central status-transition guard (v7).
 *
 * Known built-in statuses may only move along the maps below. Custom order
 * statuses (commerce_order_statuses setting) are not in the map and pass
 * through, so existing installs with extra statuses keep working; the
 * panel's direct status edit remains an admin override (unchanged).
 * Same-status is always a no-op success.
 */
class StatusTransitionService
{
    /** @var array<string,array<string,string[]>> entity => from => allowed to */
    public const MAPS = [
        'order' => [
            'pending' => ['awaiting_review', 'partially_paid', 'paid', 'processing', 'cancelled'],
            'awaiting_review' => ['pending', 'partially_paid', 'paid', 'processing', 'cancelled'],
            'partially_paid' => ['paid', 'processing', 'cancelled', 'refunded'],
            'paid' => ['processing', 'shipped', 'delivered', 'cancelled', 'refunded'],
            'processing' => ['shipped', 'delivered', 'cancelled', 'refunded'],
            'shipped' => ['delivered', 'paid', 'refunded'], // COD: pay on delivery
            'delivered' => ['refunded'],
            'cancelled' => ['pending'],
            'refunded' => [],
        ],
        'lead' => [
            'new' => ['contacted', 'qualified', 'won', 'lost', 'spam'],
            'contacted' => ['new', 'qualified', 'won', 'lost', 'spam'],
            'qualified' => ['contacted', 'won', 'lost', 'spam'],
            'won' => ['contacted'],
            'lost' => ['new', 'contacted'],
            'spam' => ['new'],
        ],
        'calendar_booking' => [
            'pending' => ['confirmed', 'cancelled'],
            'confirmed' => ['pending', 'done', 'cancelled', 'no_show'],
            'done' => [],
            'cancelled' => ['pending'],
            'no_show' => ['pending'],
        ],
        'booking_request' => [
            'new' => ['confirmed', 'cancelled'],
            'confirmed' => ['done', 'cancelled'],
            'done' => [],
            'cancelled' => ['new'],
        ],
        'table_order' => [
            'new' => ['preparing', 'cancelled'],
            'preparing' => ['ready', 'cancelled'],
            'ready' => ['served'],
            'served' => [],
            'cancelled' => [],
        ],
        'clinic_appointment' => [
            'pending' => ['confirmed', 'cancelled'],
            'confirmed' => ['pending', 'done', 'cancelled', 'no_show'],
            'done' => [],
            'cancelled' => ['pending'],
            'no_show' => ['pending'],
        ],
        'kitchen_ticket' => [
            'queued' => ['preparing', 'cancelled'],
            'preparing' => ['ready', 'cancelled'],
            'ready' => ['served'],
            'served' => [],
            'cancelled' => [],
        ],
        'purchase_request' => [
            'draft' => ['pending', 'cancelled'],
            'pending' => ['approved', 'rejected', 'cancelled'],
            'approved' => ['ordered', 'cancelled'],
            'rejected' => ['draft'],
            'ordered' => ['received', 'cancelled'],
            'received' => [],
            'cancelled' => [],
        ],
        'vendor_payout' => [
            'requested' => ['approved', 'rejected'],
            'approved' => ['paid', 'rejected'],
            'paid' => [],
            'rejected' => [],
        ],
        'property_viewing' => [
            'new' => ['confirmed', 'cancelled'],
            'confirmed' => ['done', 'cancelled'],
            'done' => [],
            'cancelled' => ['new'],
        ],
    ];

    public static function entityFor(object $model): ?string
    {
        return match (true) {
            $model instanceof Order => 'order',
            $model instanceof Lead => 'lead',
            $model instanceof CalendarBooking => 'calendar_booking',
            $model instanceof BookingRequest => 'booking_request',
            $model instanceof TableOrder => 'table_order',
            $model instanceof ClinicAppointment => 'clinic_appointment',
            $model instanceof KitchenTicket => 'kitchen_ticket',
            $model instanceof PurchaseRequest => 'purchase_request',
            $model instanceof VendorPayout => 'vendor_payout',
            default => null,
        };
    }

    public static function allowed(string $entity, ?string $from, string $to): bool
    {
        $map = self::MAPS[$entity] ?? throw new InvalidArgumentException("وضعیت ناشناخته: {$entity}");
        if ($from === null || $from === '' || $from === $to) return true;
        // Custom/legacy statuses outside the built-in map pass through.
        if (!array_key_exists($from, $map) || !self::isKnown($map, $to)) return true;
        return in_array($to, $map[$from], true);
    }

    /** @param array<string,string[]> $map */
    private static function isKnown(array $map, string $status): bool
    {
        if (array_key_exists($status, $map)) return true;
        foreach ($map as $targets) {
            if (in_array($status, $targets, true)) return true;
        }
        return false;
    }

    /** @throws RuntimeException when the transition is not allowed */
    public static function assertAllowed(string $entity, ?string $from, string $to): void
    {
        if (!self::allowed($entity, $from, $to)) {
            throw new RuntimeException("تغییر وضعیت از «{$from}» به «{$to}» مجاز نیست.");
        }
    }

    /** Guard + persist a plain status change (no domain side effects). */
    public static function transition(object $model, string $to, array $extra = []): object
    {
        $entity = self::entityFor($model)
            ?? throw new InvalidArgumentException('مدل پشتیبانی نمی‌شود: '.$model::class);
        self::assertAllowed($entity, $model->status ?? null, $to);
        $model->update(array_merge(['status' => $to], $extra));
        return $model->refresh();
    }
}
