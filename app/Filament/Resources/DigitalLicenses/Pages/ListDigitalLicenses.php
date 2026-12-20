<?php
namespace App\Filament\Resources\DigitalLicenses\Pages;
use App\Filament\Resources\DigitalLicenses\DigitalLicenseResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
class ListDigitalLicenses extends ListRecords
{
    protected static string $resource = DigitalLicenseResource::class;
    // Licenses are issued via DigitalLicenseService, not created in the panel.
    protected function getHeaderActions(): array { return []; }
}
