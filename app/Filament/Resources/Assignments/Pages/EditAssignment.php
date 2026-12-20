<?php
namespace App\Filament\Resources\Assignments\Pages;
use App\Filament\Resources\Assignments\AssignmentResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
class EditAssignment extends EditRecord
{
    protected static string $resource = AssignmentResource::class;
    protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; }
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
