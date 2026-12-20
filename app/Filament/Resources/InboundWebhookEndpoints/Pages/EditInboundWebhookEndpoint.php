<?php
namespace App\Filament\Resources\InboundWebhookEndpoints\Pages;
use App\Filament\Resources\InboundWebhookEndpoints\InboundWebhookEndpointResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
class EditInboundWebhookEndpoint extends EditRecord
{
    protected static string $resource = InboundWebhookEndpointResource::class;
    protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; }
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
