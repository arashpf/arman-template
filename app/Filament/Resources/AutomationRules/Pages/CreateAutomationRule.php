<?php
namespace App\Filament\Resources\AutomationRules\Pages;
use App\Filament\Resources\AutomationRules\AutomationRuleResource;
use Filament\Resources\Pages\CreateRecord;
class CreateAutomationRule extends CreateRecord
{
    protected static string $resource = AutomationRuleResource::class;
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
