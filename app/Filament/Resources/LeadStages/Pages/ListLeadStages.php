<?php
namespace App\Filament\Resources\LeadStages\Pages;
use App\Filament\Resources\LeadStages\LeadStageResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
class ListLeadStages extends ListRecords
{
    protected static string $resource = LeadStageResource::class;
    protected function getHeaderActions(): array { return [Actions\CreateAction::make()]; }
}
