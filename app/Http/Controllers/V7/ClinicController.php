<?php
namespace App\Http\Controllers\V7;

use App\Models\ClinicAppointment;
use App\Models\Doctor;
use App\Services\Industries\ClinicService;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Clinic front (v8 Blade + v7 JSON compatibility, URLs unchanged).
 * /clinic/doctors renders doctors + appointment form for browsers and
 * keeps the exact v7 JSON for API consumers (see V7Controller::wantsJson).
 */
class ClinicController extends V7Controller
{
    public function doctors(Request $request)
    {
        $doctors = Doctor::active()->get();
        if ($this->wantsJson($request)) {
            return response()->json(['data' => $doctors->map(fn (Doctor $d) => [
                'id' => $d->id, 'name' => $d->name, 'slug' => $d->slug,
                'specialty' => $d->specialty, 'visit_fee' => $d->visit_fee, 'bio' => $d->bio,
            ])->all()]);
        }
        $selected = null;
        if ($request->filled('doctor')) {
            $selected = $doctors->firstWhere('slug', (string) $request->query('doctor'))
                ?? $doctors->firstWhere('id', $request->integer('doctor'));
        }

        return $this->industryView('clinic.doctors', [
            'doctors' => $doctors,
            'selectedDoctor' => $selected,
            'specialties' => $doctors->pluck('specialty')->filter()->unique()->values(),
        ]);
    }

    public function storeAppointment(Request $request)
    {
        $this->assertNotBot($request);
        $data = $request->validate([
            'doctor_id' => ['required', 'integer'],
            'patient_name' => ['required', 'string', 'max:190'],
            'patient_phone' => ['required', 'string', 'max:40'],
            'patient_email' => ['nullable', 'email', 'max:190'],
            'starts_at' => ['required', 'date', 'after:now'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);
        $doctor = Doctor::active()->findOrFail($data['doctor_id']);
        try {
            $appointment = ClinicService::book($doctor, $data, $request->user());
        } catch (RuntimeException $e) {
            return $this->fail($request, $e);
        }
        // cancel_token is returned once to the booker (guest cancellation).
        // For the Blade form it is flashed once so the page can show the
        // cancellation hint; it is never stored in a cookie or logged.
        if (!$this->wantsJson($request)) {
            session()->flash('clinic_cancel_token', $appointment->cancel_token);
        }
        return $this->respond($request, [
            'id' => $appointment->id, 'status' => $appointment->status,
            'starts_at' => $appointment->starts_at?->toIso8601String(),
            'cancel_token' => $appointment->cancel_token,
        ], 'نوبت ثبت شد و در انتظار تأیید است.', 201);
    }

    public function myAppointments(Request $request)
    {
        $items = ClinicAppointment::where('user_id', $request->user()->id)
            ->with('doctor')->latest('starts_at')->paginate($this->perPage($request));
        if ($this->wantsJson($request)) {
            return response()->json($items->through(fn (ClinicAppointment $a) => [
                'id' => $a->id, 'doctor' => $a->doctor?->name, 'status' => $a->status,
                'starts_at' => $a->starts_at?->toIso8601String(),
            ]));
        }

        return $this->industryView('clinic.my-appointments', ['appointments' => $items]);
    }

    public function cancelMine(Request $request, int $id)
    {
        $appointment = ClinicAppointment::where('user_id', $request->user()->id)->findOrFail($id);
        try {
            ClinicService::transition($appointment, 'cancelled');
        } catch (RuntimeException $e) {
            return $this->fail($request, $e);
        }
        return $this->respond($request, ['id' => $appointment->id, 'status' => 'cancelled'], 'نوبت لغو شد.');
    }

    public function cancelByToken(Request $request, string $token)
    {
        $appointment = ClinicService::cancelByToken($token);
        abort_unless($appointment, 404);
        return $this->respond($request, ['id' => $appointment->id, 'status' => $appointment->status], 'نوبت لغو شد.');
    }
}
