<?php
namespace App\Filament\Resources\LeadStages\Pages;
use App\Filament\Resources\LeadStages\LeadStageResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
class EditLeadStage extends EditRecord
{
    protected static string $resource = LeadStageResource::class;
    protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; }
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
