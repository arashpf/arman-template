<?php
namespace App\Filament\Resources\Webhooks\Pages;
use App\Filament\Resources\Webhooks\WebhookResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
class EditWebhook extends EditRecord
{
    protected static string $resource = WebhookResource::class;
    protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; }
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
