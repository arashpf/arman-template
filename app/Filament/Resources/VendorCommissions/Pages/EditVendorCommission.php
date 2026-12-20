<?php
namespace App\Filament\Resources\VendorCommissions\Pages;
use App\Filament\Resources\VendorCommissions\VendorCommissionResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
class EditVendorCommission extends EditRecord
{
    protected static string $resource = VendorCommissionResource::class;
    protected function getHeaderActions(): array { return []; }
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
