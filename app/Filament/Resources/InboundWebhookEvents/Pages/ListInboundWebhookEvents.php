<?php
namespace App\Filament\Resources\InboundWebhookEvents\Pages;
use App\Filament\Resources\InboundWebhookEvents\InboundWebhookEventResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
class ListInboundWebhookEvents extends ListRecords
{
    protected static string $resource = InboundWebhookEventResource::class;
    protected function getHeaderActions(): array { return []; }
}
