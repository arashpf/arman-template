<?php
namespace App\Filament\Resources\Webhooks\Pages;
use App\Filament\Resources\Webhooks\WebhookResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
class ListWebhooks extends ListRecords
{
    protected static string $resource = WebhookResource::class;
    protected function getHeaderActions(): array { return [Actions\CreateAction::make()]; }
}
