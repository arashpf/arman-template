<?php
namespace App\Filament\Resources\RestaurantTables\Pages;
use App\Filament\Resources\RestaurantTables\RestaurantTableResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
class EditRestaurantTable extends EditRecord
{
    protected static string $resource = RestaurantTableResource::class;
    protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; }
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
