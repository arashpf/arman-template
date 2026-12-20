<?php
namespace App\Filament\Resources\CalendarBookings\Pages;
use App\Filament\Resources\CalendarBookings\CalendarBookingResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
class ListCalendarBookings extends ListRecords
{
    protected static string $resource = CalendarBookingResource::class;
    protected function getHeaderActions(): array { return [Actions\CreateAction::make()]; }
}
