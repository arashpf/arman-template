<?php
namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\BookingService;
use App\Services\CalendarBookingService;
use App\Support\Theme;
use Illuminate\Http\Request;
use RuntimeException;

class CalendarBookingController extends Controller
{
    public function index(Request $request)
    {
        $services = BookingService::active()->with('provider')->get();
        $service = $request->filled('service')
            ? $services->firstWhere('id', $request->integer('service'))
            : $services->first();
        $date = $request->input('date', now()->addDay()->toDateString());
        $slots = $service ? CalendarBookingService::slots($service, $date) : [];

        return view(Theme::view('growth.calendar-booking'), [
            'services' => $services, 'service' => $service,
            'date' => $date, 'slots' => $slots,
            'days' => collect(range(0, 13))->map(fn ($i) => now()->addDays($i)->toDateString()),
        ]);
    }

    public function store(Request $request)
    {
        abort_if(filled($request->input('website')), 422); // honeypot
        $data = $request->validate([
            'booking_service_id' => ['required', 'integer'],
            'date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:190'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);
        $service = BookingService::active()->findOrFail($data['booking_service_id']);
        try {
            $booking = CalendarBookingService::book($service, $data);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
        return redirect()->route('calendar-booking.done', $booking->cancel_token)
            ->with('success', 'رزرو شما ثبت شد و در انتظار تأیید است.');
    }

    public function done(string $token)
    {
        $booking = \App\Models\CalendarBooking::withoutGlobalScopes()
            ->where('cancel_token', $token)->with(['service', 'provider'])->firstOrFail();
        return view(Theme::view('growth.calendar-booking-done'), ['booking' => $booking]);
    }

    public function cancel(Request $request, string $token)
    {
        $booking = CalendarBookingService::cancelByToken($token);
        abort_unless($booking, 404);
        return redirect()->route('calendar-booking.done', $token)
            ->with('success', 'رزرو شما لغو شد.');
    }
}
