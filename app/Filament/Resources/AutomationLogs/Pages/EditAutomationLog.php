<?php
namespace App\Filament\Resources\AutomationLogs\Pages;
use App\Filament\Resources\AutomationLogs\AutomationLogResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
class EditAutomationLog extends EditRecord
{
    protected static string $resource = AutomationLogResource::class;
    protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; }
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
