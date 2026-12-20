<?php
namespace App\Filament\Resources\LeadTasks\Pages;
use App\Filament\Resources\LeadTasks\LeadTaskResource;
use Filament\Resources\Pages\CreateRecord;
class CreateLeadTask extends CreateRecord
{
    protected static string $resource = LeadTaskResource::class;
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
