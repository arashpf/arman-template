<?php
namespace App\Filament\Resources\PropertyViewingRequests\Pages;
use App\Filament\Resources\PropertyViewingRequests\PropertyViewingRequestResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
class ListPropertyViewingRequests extends ListRecords
{
    protected static string $resource = PropertyViewingRequestResource::class;
    protected function getHeaderActions(): array { return [Actions\CreateAction::make()]; }
}
