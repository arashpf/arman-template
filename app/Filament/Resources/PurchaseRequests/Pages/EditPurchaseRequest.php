<?php
namespace App\Filament\Resources\PurchaseRequests\Pages;
use App\Filament\Resources\PurchaseRequests\PurchaseRequestResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
class EditPurchaseRequest extends EditRecord
{
    protected static string $resource = PurchaseRequestResource::class;
    protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; }
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
