<?php
namespace App\Filament\Resources\CalendarBookings\Pages;
use App\Filament\Resources\CalendarBookings\CalendarBookingResource;
use Filament\Resources\Pages\CreateRecord;
class CreateCalendarBooking extends CreateRecord
{
    protected static string $resource = CalendarBookingResource::class;
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
