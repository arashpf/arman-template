<?php
namespace App\Filament\Resources\ContentTypes\Pages;
use App\Filament\Resources\ContentTypes\ContentTypeResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
class ListContentTypes extends ListRecords
{
    protected static string $resource = ContentTypeResource::class;
    protected function getHeaderActions(): array { return [Actions\CreateAction::make()]; }
}
