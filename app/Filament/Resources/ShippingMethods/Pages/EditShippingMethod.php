<?php
namespace App\Filament\Resources\ShippingMethods\Pages;
use App\Filament\Resources\ShippingMethods\ShippingMethodResource;
use Filament\Resources\Pages\EditRecord;
class EditShippingMethod extends EditRecord
{
    protected static string $resource = ShippingMethodResource::class;
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
