<?php
namespace App\Filament\Resources\DigitalLicenses\Pages;
use App\Filament\Resources\DigitalLicenses\DigitalLicenseResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
class EditDigitalLicense extends EditRecord
{
    protected static string $resource = DigitalLicenseResource::class;
    protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; }
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
