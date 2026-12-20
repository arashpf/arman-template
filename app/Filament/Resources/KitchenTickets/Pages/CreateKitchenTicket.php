<?php
namespace App\Filament\Resources\KitchenTickets\Pages;
use App\Filament\Resources\KitchenTickets\KitchenTicketResource;
use Filament\Resources\Pages\CreateRecord;
class CreateKitchenTicket extends CreateRecord
{
    protected static string $resource = KitchenTicketResource::class;
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
