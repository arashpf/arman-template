<?php
namespace App\Filament\Resources\Properties\Pages;
use App\Filament\Resources\Properties\PropertyResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
class ListProperties extends ListRecords
{
    protected static string $resource = PropertyResource::class;
    protected function getHeaderActions(): array { return [Actions\CreateAction::make()]; }
}
