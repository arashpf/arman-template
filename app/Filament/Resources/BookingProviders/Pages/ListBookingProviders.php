<?php
namespace App\Filament\Resources\BookingProviders\Pages;
use App\Filament\Resources\BookingProviders\BookingProviderResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
class ListBookingProviders extends ListRecords
{
    protected static string $resource = BookingProviderResource::class;
    protected function getHeaderActions(): array { return [Actions\CreateAction::make()]; }
}
