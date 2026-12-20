<?php
namespace App\Filament\Resources\BookingServices\Pages;
use App\Filament\Resources\BookingServices\BookingServiceResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
class ListBookingServices extends ListRecords
{
    protected static string $resource = BookingServiceResource::class;
    protected function getHeaderActions(): array { return [Actions\CreateAction::make()]; }
}
