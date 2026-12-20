<?php
namespace App\Services;

use App\Models\BookingService;
use App\Models\CalendarBooking;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Calendar booking with provider/service/weekly availability, slot capacity
 * and double-booking protection: the service row is locked inside a
 * transaction while overlapping active bookings are counted, so two
 * simultaneous requests for the last seat cannot both succeed.
 *
 * Availability JSON on the service: {"sat":[["09:00","13:00"],["16:00","20:00"]]}
 * with weekday keys sat..fri (Persian week). Empty = every day 09:00–17:00.
 */
class CalendarBookingService
{
    private const WEEKDAY_KEYS = [6 => 'sat', 0 => 'sun', 1 => 'mon', 2 => 'tue', 3 => 'wed', 4 => 'thu', 5 => 'fri'];

    /** @return array<int, array{start:string,end:string,remaining:int}> bookable slots for a date */
    public static function slots(BookingService $service, string $date): array
    {
        $day = Carbon::parse($date)->startOfDay();
        if ($day->isPast() && !$day->isToday()) return [];
        $duration = max(5, (int) $service->duration_minutes);
        $capacity = max(1, (int) $service->capacity);
        $windows = self::windowsFor($service, $day);

        $booked = CalendarBooking::withoutGlobalScopes()
            ->where('booking_service_id', $service->id)
            ->whereDate('date', $day->toDateString())
            ->whereIn('status', ['pending', 'confirmed'])
            ->get(['start_time', 'end_time']);

        $slots = [];
        foreach ($windows as [$from, $to]) {
            $cursor = Carbon::parse($day->toDateString().' '.$from);
            $end = Carbon::parse($day->toDateString().' '.$to);
            while ($cursor->copy()->addMinutes($duration)->lte($end)) {
                $slotEnd = $cursor->copy()->addMinutes($duration);
                if ($day->isToday() && $slotEnd->lte(now())) {
                    $cursor = $slotEnd;
                    continue;
                }
                $taken = $booked->filter(fn ($b) => $b->start_time < $slotEnd->format('H:i')
                    && $b->end_time > $cursor->format('H:i'))->count();
                if ($taken < $capacity) {
                    $slots[] = [
                        'start' => $cursor->format('H:i'),
                        'end' => $slotEnd->format('H:i'),
                        'remaining' => $capacity - $taken,
                    ];
                }
                $cursor = $slotEnd;
            }
        }
        return $slots;
    }

    /** Book a slot atomically; throws RuntimeException when full/invalid. */
    public static function book(BookingService $service, array $data): CalendarBooking
    {
        return DB::transaction(function () use ($service, $data): CalendarBooking {
            // Lock the service row: serialises competing bookings for it.
            $locked = BookingService::withoutGlobalScopes()->lockForUpdate()->findOrFail($service->id);
            if (!$locked->is_active) throw new RuntimeException('این خدمت در حال حاضر فعال نیست.');

            $date = Carbon::parse($data['date'])->startOfDay();
            $start = (string) $data['start_time'];
            $available = collect(self::slots($locked, $date->toDateString()))
                ->firstWhere('start', $start);
            if (!$available) {
                throw new RuntimeException('این بازه دیگر خالی نیست؛ بازه دیگری انتخاب کنید.');
            }

            $booking = CalendarBooking::create([
                'site_id' => $locked->site_id,
                'booking_service_id' => $locked->id,
                'provider_id' => $locked->provider_id,
                'name' => $data['name'],
                'phone' => $data['phone'],
                'email' => $data['email'] ?? null,
                'date' => $date->toDateString(),
                'start_time' => $available['start'],
                'end_time' => $available['end'],
                'status' => 'pending',
                'cancel_token' => Str::random(48),
                'note' => $data['note'] ?? null,
            ]);

            try {
                LeadService::capture([
                    'source' => 'booking', 'type' => 'booking',
                    'name' => $data['name'], 'email' => $data['email'] ?? null,
                    'phone' => $data['phone'],
                    'subject' => 'رزرو '.$locked->title.' — '.$date->toDateString().' '.$available['start'],
                    'site_id' => $locked->site_id,
                    'source_type' => 'calendar_bookings', 'source_id' => $booking->id,
                ]);
            } catch (\Throwable) {}

            return $booking;
        });
    }

    public static function cancelByToken(string $token): ?CalendarBooking
    {
        $booking = CalendarBooking::withoutGlobalScopes()->where('cancel_token', $token)->first();
        if (!$booking || in_array($booking->status, ['cancelled', 'done'], true)) return $booking;
        $booking->update(['status' => 'cancelled']);
        return $booking;
    }

    /** @return array<int, array{0:string,1:string}> */
    private static function windowsFor(BookingService $service, Carbon $day): array
    {
        $availability = (array) $service->availability;
        if (!$availability) return [['09:00', '17:00']];
        $key = self::WEEKDAY_KEYS[(int) $day->dayOfWeek] ?? 'sat';
        $windows = $availability[$key] ?? [];
        $out = [];
        foreach ((array) $windows as $window) {
            if (is_array($window) && count($window) >= 2
                && preg_match('/^\d{2}:\d{2}$/', (string) $window[0])
                && preg_match('/^\d{2}:\d{2}$/', (string) $window[1])
                && $window[0] < $window[1]) {
                $out[] = [(string) $window[0], (string) $window[1]];
            }
        }
        return $out;
    }
}
