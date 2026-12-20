<?php
namespace App\Filament\Resources\InboundWebhookEndpoints\Pages;
use App\Filament\Resources\InboundWebhookEndpoints\InboundWebhookEndpointResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
class ListInboundWebhookEndpoints extends ListRecords
{
    protected static string $resource = InboundWebhookEndpointResource::class;
    protected function getHeaderActions(): array { return [Actions\CreateAction::make()]; }
}
