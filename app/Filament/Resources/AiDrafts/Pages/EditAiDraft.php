<?php
namespace App\Filament\Resources\AiDrafts\Pages;
use App\Filament\Resources\AiDrafts\AiDraftResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
class EditAiDraft extends EditRecord
{
    protected static string $resource = AiDraftResource::class;
    protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; }
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
