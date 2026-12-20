<?php
namespace App\Services\Industries;

use App\Models\ClinicAppointment;
use App\Models\Doctor;
use App\Models\User;
use App\Services\LeadService;
use App\Services\StatusTransitionService;
use App\Support\Modules;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Clinic booking (v7): overlap-safe under a doctor row lock. */
class ClinicService
{
    public static function book(Doctor $doctor, array $data, ?User $user = null): ClinicAppointment
    {
        if (!$doctor->is_active) throw new RuntimeException('این پزشک فعال نیست.');
        $starts = Carbon::parse($data['starts_at']);
        $ends = isset($data['ends_at']) && $data['ends_at']
            ? Carbon::parse($data['ends_at']) : $starts->copy()->addMinutes(30);
        if ($ends->lte($starts)) throw new RuntimeException('زمان پایان باید بعد از شروع باشد.');
        if ($starts->isPast()) throw new RuntimeException('زمان نوبت نمی‌تواند در گذشته باشد.');

        $appointment = DB::transaction(function () use ($doctor, $data, $user, $starts, $ends): ClinicAppointment {
            Doctor::withoutGlobalScopes()->lockForUpdate()->findOrFail($doctor->id);
            $overlap = ClinicAppointment::withoutGlobalScopes()
                ->where('doctor_id', $doctor->id)
                ->whereIn('status', ['pending', 'confirmed'])
                ->where('starts_at', '<', $ends)
                ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', $starts))
                ->exists();
            if ($overlap) throw new RuntimeException('این بازه زمانی برای پزشک رزرو شده است.');
            return ClinicAppointment::create([
                'site_id' => $doctor->site_id,
                'doctor_id' => $doctor->id,
                'user_id' => $user?->id,
                'patient_name' => $data['patient_name'],
                'patient_phone' => $data['patient_phone'],
                'patient_email' => $data['patient_email'] ?? null,
                'starts_at' => $starts,
                'ends_at' => $ends,
                'status' => 'pending',
                'reason' => $data['reason'] ?? null,
            ]);
        });
        LeadService::capture([
            'site_id' => $doctor->site_id, 'source' => 'booking', 'type' => 'booking',
            'name' => $appointment->patient_name, 'phone' => $appointment->patient_phone,
            'email' => $appointment->patient_email,
            'subject' => 'نوبت کلینیک: '.$doctor->name,
            'source_type' => ClinicAppointment::class, 'source_id' => $appointment->id,
        ]);
        Modules::hook('clinic.appointment_booked', $appointment);
        return $appointment;
    }

    public static function transition(ClinicAppointment $appointment, string $to): ClinicAppointment
    {
        StatusTransitionService::assertAllowed('clinic_appointment', $appointment->status, $to);
        $appointment->update(['status' => $to]);
        Modules::hook('clinic.appointment_'.$to, $appointment);
        return $appointment->refresh();
    }

    public static function cancelByToken(string $token): ?ClinicAppointment
    {
        $appointment = ClinicAppointment::withoutGlobalScopes()
            ->where('cancel_token', $token)->first();
        if (!$appointment) return null;
        if (in_array($appointment->status, ['pending', 'confirmed'], true)) {
            self::transition($appointment, 'cancelled');
        }
        return $appointment->refresh();
    }
}
