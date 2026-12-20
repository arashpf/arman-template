<?php
namespace App\Filament\Resources\ClinicAppointments\Pages;
use App\Filament\Resources\ClinicAppointments\ClinicAppointmentResource;
use Filament\Resources\Pages\CreateRecord;
class CreateClinicAppointment extends CreateRecord
{
    protected static string $resource = ClinicAppointmentResource::class;
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
