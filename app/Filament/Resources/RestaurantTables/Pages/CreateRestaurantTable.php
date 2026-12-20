<?php
namespace App\Filament\Resources\RestaurantTables\Pages;
use App\Filament\Resources\RestaurantTables\RestaurantTableResource;
use Filament\Resources\Pages\CreateRecord;
class CreateRestaurantTable extends CreateRecord
{
    protected static string $resource = RestaurantTableResource::class;
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
