<?php
namespace App\Filament\Resources\TableOrders\Pages;
use App\Filament\Resources\TableOrders\TableOrderResource;
use Filament\Resources\Pages\CreateRecord;
class CreateTableOrder extends CreateRecord
{
    protected static string $resource = TableOrderResource::class;
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
