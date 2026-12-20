<?php
namespace App\Filament\Resources\BookingProviders\Pages;
use App\Filament\Resources\BookingProviders\BookingProviderResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
class EditBookingProvider extends EditRecord
{
    protected static string $resource = BookingProviderResource::class;
    protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; }
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
