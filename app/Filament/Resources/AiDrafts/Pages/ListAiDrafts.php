<?php
namespace App\Filament\Resources\AiDrafts\Pages;
use App\Filament\Resources\AiDrafts\AiDraftResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
class ListAiDrafts extends ListRecords
{
    protected static string $resource = AiDraftResource::class;
    protected function getHeaderActions(): array { return [Actions\CreateAction::make()]; }
}
