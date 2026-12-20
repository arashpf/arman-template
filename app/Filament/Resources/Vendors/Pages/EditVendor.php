<?php
namespace App\Filament\Resources\Vendors\Pages;
use App\Filament\Resources\Vendors\VendorResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
class EditVendor extends EditRecord
{
    protected static string $resource = VendorResource::class;
    protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; }
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
