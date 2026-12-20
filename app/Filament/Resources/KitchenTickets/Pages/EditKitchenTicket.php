<?php
namespace App\Filament\Resources\KitchenTickets\Pages;
use App\Filament\Resources\KitchenTickets\KitchenTicketResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
class EditKitchenTicket extends EditRecord
{
    protected static string $resource = KitchenTicketResource::class;
    protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; }
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
