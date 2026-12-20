<?php
namespace App\Filament\Resources\InboundWebhookEndpoints\Pages;
use App\Filament\Resources\InboundWebhookEndpoints\InboundWebhookEndpointResource;
use Filament\Resources\Pages\CreateRecord;
class CreateInboundWebhookEndpoint extends CreateRecord
{
    protected static string $resource = InboundWebhookEndpointResource::class;
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
