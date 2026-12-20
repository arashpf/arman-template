<?php
namespace App\Filament\Resources\VendorCommissions\Pages;
use App\Filament\Resources\VendorCommissions\VendorCommissionResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
class ListVendorCommissions extends ListRecords
{
    protected static string $resource = VendorCommissionResource::class;
    protected function getHeaderActions(): array { return []; }
}
