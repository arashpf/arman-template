<?php
namespace App\Filament\Resources\AutomationRules\Pages;
use App\Filament\Resources\AutomationRules\AutomationRuleResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
class EditAutomationRule extends EditRecord
{
    protected static string $resource = AutomationRuleResource::class;
    protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; }
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
