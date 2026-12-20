<?php
namespace App\Filament\Resources\MedicalRecords\Pages;
use App\Filament\Resources\MedicalRecords\MedicalRecordResource;
use Filament\Resources\Pages\CreateRecord;
class CreateMedicalRecord extends CreateRecord
{
    protected static string $resource = MedicalRecordResource::class;
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
