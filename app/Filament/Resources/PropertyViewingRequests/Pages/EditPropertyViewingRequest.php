<?php
namespace App\Filament\Resources\PropertyViewingRequests\Pages;
use App\Filament\Resources\PropertyViewingRequests\PropertyViewingRequestResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
class EditPropertyViewingRequest extends EditRecord
{
    protected static string $resource = PropertyViewingRequestResource::class;
    protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; }
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
