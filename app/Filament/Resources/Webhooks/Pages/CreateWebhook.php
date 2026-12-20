<?php
namespace App\Filament\Resources\Webhooks\Pages;
use App\Filament\Resources\Webhooks\WebhookResource;
use Filament\Resources\Pages\CreateRecord;
class CreateWebhook extends CreateRecord
{
    protected static string $resource = WebhookResource::class;
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (empty($data['secret'])) $data['secret'] = \App\Models\Webhook::generateSecret();
        return $data;
    }

    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
