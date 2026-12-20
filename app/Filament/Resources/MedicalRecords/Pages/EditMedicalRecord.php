<?php
namespace App\Filament\Resources\MedicalRecords\Pages;
use App\Filament\Resources\MedicalRecords\MedicalRecordResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
class EditMedicalRecord extends EditRecord
{
    protected static string $resource = MedicalRecordResource::class;
    protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; }
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
