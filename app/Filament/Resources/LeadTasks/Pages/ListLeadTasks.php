<?php
namespace App\Filament\Resources\LeadTasks\Pages;
use App\Filament\Resources\LeadTasks\LeadTaskResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
class ListLeadTasks extends ListRecords
{
    protected static string $resource = LeadTaskResource::class;
    protected function getHeaderActions(): array { return [Actions\CreateAction::make()]; }
}
