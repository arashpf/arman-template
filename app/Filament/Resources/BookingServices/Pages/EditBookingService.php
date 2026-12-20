<?php
namespace App\Filament\Resources\BookingServices\Pages;
use App\Filament\Resources\BookingServices\BookingServiceResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
class EditBookingService extends EditRecord
{
    protected static string $resource = BookingServiceResource::class;
    protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; }
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
