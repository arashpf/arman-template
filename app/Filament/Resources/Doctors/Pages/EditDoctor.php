<?php
namespace App\Filament\Resources\Doctors\Pages;
use App\Filament\Resources\Doctors\DoctorResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
class EditDoctor extends EditRecord
{
    protected static string $resource = DoctorResource::class;
    protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; }
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
