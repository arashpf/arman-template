<?php
namespace App\Filament\Resources\AiDrafts\Pages;
use App\Filament\Resources\AiDrafts\AiDraftResource;
use Filament\Resources\Pages\CreateRecord;
class CreateAiDraft extends CreateRecord
{
    protected static string $resource = AiDraftResource::class;
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
