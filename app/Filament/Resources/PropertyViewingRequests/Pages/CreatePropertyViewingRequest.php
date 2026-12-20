<?php
namespace App\Filament\Resources\PropertyViewingRequests\Pages;
use App\Filament\Resources\PropertyViewingRequests\PropertyViewingRequestResource;
use Filament\Resources\Pages\CreateRecord;
class CreatePropertyViewingRequest extends CreateRecord
{
    protected static string $resource = PropertyViewingRequestResource::class;
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
