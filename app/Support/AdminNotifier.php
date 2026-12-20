<?php
namespace App\Support;

use App\Models\BookingRequest;
use App\Models\CalendarBooking;
use App\Models\Lead;
use App\Models\Order;
use App\Models\User;
use App\Support\Notifications\AdminPanelNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Panel notifications for new orders / leads / bookings (v6).
 *
 * Two entry points:
 *  - notifyOrder()/notifyLead()/notifyBooking() for instant delivery
 *    (coordinator/commerce: call after creation), and
 *  - scanRecent() used by `php artisan arman:notify-admins` every minute,
 *    which needs no commerce-code changes and is idempotent thanks to a
 *    dedupe key per item+recipient.
 *
 * Recipients are site-aware: super admins always; site members with an
 * owner/admin role plus the relevant manager role; legacy global staff
 * only when they have no site memberships (single-site installs) or the
 * item has no site. Customers never receive panel notifications.
 */
class AdminNotifier
{
    public static function notifyOrder(Order $order): int
    {
        return self::send(
            type: 'order.created',
            title: 'سفارش جدید: '.$order->number,
            body: trim(($order->customer_name ?? '').' — '.Persian::price((int) $order->total)),
            url: '/admin/orders/'.$order->id.'/edit',
            siteId: $order->site_id ? (int) $order->site_id : null,
            dedupeKey: 'order:'.$order->id,
            siteRoles: ['owner', 'admin', 'shop_manager'],
            globalRoles: ['admin', 'shop_manager'],
        );
    }

    public static function notifyLead(Lead $lead): int
    {
        return self::send(
            type: 'lead.created',
            title: 'لید جدید: '.$lead->displayName(),
            body: trim($lead->sourceLabel().' — '.($lead->subject ?? $lead->phone ?? '')),
            url: '/admin/leads/'.$lead->id.'/edit',
            siteId: $lead->site_id ? (int) $lead->site_id : null,
            dedupeKey: 'lead:'.$lead->id,
            siteRoles: ['owner', 'admin', 'editor', 'shop_manager'],
            globalRoles: ['admin', 'editor', 'shop_manager'],
        );
    }

    public static function notifyBooking(object $booking): int
    {
        $isCalendar = $booking instanceof CalendarBooking;
        return self::send(
            type: 'booking.created',
            title: 'رزرو جدید: '.($booking->name ?? ''),
            body: trim(($booking->phone ?? '').' — '.($isCalendar
                ? optional($booking->date)->format('Y-m-d').' '.($booking->start_time ?? '')
                : ($booking->service ?? ''))),
            url: $isCalendar
                ? '/admin/calendar-bookings/'.$booking->id.'/edit'
                : '/admin/booking-requests/'.$booking->id.'/edit',
            siteId: !empty($booking->site_id) ? (int) $booking->site_id : null,
            dedupeKey: ($isCalendar ? 'calendar-booking:' : 'booking-request:').$booking->id,
            siteRoles: ['owner', 'admin', 'editor', 'shop_manager'],
            globalRoles: ['admin', 'editor', 'shop_manager'],
        );
    }

    /** Scan recent items and notify; returns notifications created. */
    public static function scanRecent(?int $hours = null): int
    {
        if (!Schema::hasTable('notifications')) return 0;
        $hours = max(1, $hours ?? (int) config('arman.notifications.scan_hours', 72));
        $since = now()->subHours($hours);
        $created = 0;
        try {
            if (Schema::hasTable('orders')) {
                Order::withoutGlobalScopes()->where('created_at', '>=', $since)
                    ->orderBy('id')->chunkById(100, function ($orders) use (&$created): void {
                        foreach ($orders as $order) $created += self::notifyOrder($order);
                    });
            }
            if (Schema::hasTable('leads')) {
                Lead::withoutGlobalScopes()->where('created_at', '>=', $since)
                    ->orderBy('id')->chunkById(100, function ($leads) use (&$created): void {
                        foreach ($leads as $lead) $created += self::notifyLead($lead);
                    });
            }
            if (Schema::hasTable('calendar_bookings')) {
                CalendarBooking::withoutGlobalScopes()->where('created_at', '>=', $since)
                    ->orderBy('id')->chunkById(100, function ($bookings) use (&$created): void {
                        foreach ($bookings as $booking) $created += self::notifyBooking($booking);
                    });
            }
            if (Schema::hasTable('booking_requests')) {
                BookingRequest::withoutGlobalScopes()->where('created_at', '>=', $since)
                    ->orderBy('id')->chunkById(100, function ($bookings) use (&$created): void {
                        foreach ($bookings as $booking) $created += self::notifyBooking($booking);
                    });
            }
        } catch (Throwable) {
            // Notifications must never break the scheduler run.
        }
        return $created;
    }

    /** @return Collection<int,User> */
    public static function recipients(?int $siteId, array $siteRoles, array $globalRoles): Collection
    {
        $users = User::query()
            ->where(fn ($q) => $q->where('is_admin', true)
                ->orWhereIn('role', array_merge($globalRoles, ['customer'])))
            ->get();
        return $users->filter(function (User $user) use ($siteId, $siteRoles, $globalRoles): bool {
            if ($user->isSuperAdmin()) return true;
            if ($siteId !== null && in_array($user->siteRole($siteId), $siteRoles, true)) return true;
            if (!$user->hasRole(...$globalRoles)) return false;
            // Global staff: only for unassigned items or legacy installs
            // without any site memberships.
            if ($siteId === null) return true;
            try {
                return !Schema::hasTable('site_user') || !$user->sites()->exists();
            } catch (Throwable) {
                return true;
            }
        })->values();
    }

    private static function send(
        string $type, string $title, string $body, ?string $url,
        ?int $siteId, string $dedupeKey, array $siteRoles, array $globalRoles,
    ): int {
        if (!Schema::hasTable('notifications')) return 0;
        $url = $url !== null && SafeUrl::isLocalPath($url) ? $url : null;
        $created = 0;
        foreach (self::recipients($siteId, $siteRoles, $globalRoles) as $user) {
            $exists = $user->notifications()
                ->where('data->dedupe_key', $dedupeKey)->exists();
            if ($exists) continue;
            $user->notify(new AdminPanelNotification(
                $type, mb_substr($title, 0, 190), mb_substr($body, 0, 500),
                $url, $siteId, $dedupeKey
            ));
            $created++;
        }
        return $created;
    }
}
