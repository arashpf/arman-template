<?php
namespace App\Filament\Resources\VendorPayouts\Pages;
use App\Filament\Resources\VendorPayouts\VendorPayoutResource;
use Filament\Resources\Pages\CreateRecord;
class CreateVendorPayout extends CreateRecord
{
    protected static string $resource = VendorPayoutResource::class;
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
