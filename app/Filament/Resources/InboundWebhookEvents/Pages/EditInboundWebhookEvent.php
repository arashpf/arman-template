<?php
namespace App\Filament\Resources\InboundWebhookEvents\Pages;
use App\Filament\Resources\InboundWebhookEvents\InboundWebhookEventResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
class EditInboundWebhookEvent extends EditRecord
{
    protected static string $resource = InboundWebhookEventResource::class;
    protected function getHeaderActions(): array { return []; }
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
