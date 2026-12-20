<?php
namespace App\Filament\Resources\BookingProviders\Pages;
use App\Filament\Resources\BookingProviders\BookingProviderResource;
use Filament\Resources\Pages\CreateRecord;
class CreateBookingProvider extends CreateRecord
{
    protected static string $resource = BookingProviderResource::class;
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
