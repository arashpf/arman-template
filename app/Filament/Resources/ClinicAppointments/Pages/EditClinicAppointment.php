<?php
namespace App\Filament\Resources\ClinicAppointments\Pages;
use App\Filament\Resources\ClinicAppointments\ClinicAppointmentResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
class EditClinicAppointment extends EditRecord
{
    protected static string $resource = ClinicAppointmentResource::class;
    protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; }
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
