<?php
namespace App\Filament\Resources\LeadStages\Pages;
use App\Filament\Resources\LeadStages\LeadStageResource;
use Filament\Resources\Pages\CreateRecord;
class CreateLeadStage extends CreateRecord
{
    protected static string $resource = LeadStageResource::class;
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
