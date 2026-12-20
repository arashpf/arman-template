<?php
namespace App\Filament\Resources\LeadTasks\Pages;
use App\Filament\Resources\LeadTasks\LeadTaskResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
class EditLeadTask extends EditRecord
{
    protected static string $resource = LeadTaskResource::class;
    protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; }
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
