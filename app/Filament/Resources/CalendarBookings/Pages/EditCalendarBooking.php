<?php
namespace App\Filament\Resources\CalendarBookings\Pages;
use App\Filament\Resources\CalendarBookings\CalendarBookingResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
class EditCalendarBooking extends EditRecord
{
    protected static string $resource = CalendarBookingResource::class;
    protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; }
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
