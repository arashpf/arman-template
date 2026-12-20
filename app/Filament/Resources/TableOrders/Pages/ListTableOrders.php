<?php
namespace App\Filament\Resources\TableOrders\Pages;
use App\Filament\Resources\TableOrders\TableOrderResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
class ListTableOrders extends ListRecords
{
    protected static string $resource = TableOrderResource::class;
    protected function getHeaderActions(): array { return [Actions\CreateAction::make()]; }
}
