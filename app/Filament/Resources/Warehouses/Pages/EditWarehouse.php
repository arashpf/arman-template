<?php
namespace App\Filament\Resources\Warehouses\Pages;
use App\Filament\Resources\Warehouses\WarehouseResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
class EditWarehouse extends EditRecord
{
    protected static string $resource = WarehouseResource::class;
    protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; }
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
