<?php
namespace App\Filament\Resources\SpareParts\Pages;
use App\Filament\Resources\SpareParts\SparePartResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
class ListSpareParts extends ListRecords
{
    protected static string $resource = SparePartResource::class;
    protected function getHeaderActions(): array { return [Actions\CreateAction::make()]; }
}
