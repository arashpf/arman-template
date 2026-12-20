<?php
namespace App\Filament\Resources\TableOrders\Pages;
use App\Filament\Resources\TableOrders\TableOrderResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
class EditTableOrder extends EditRecord
{
    protected static string $resource = TableOrderResource::class;
    protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; }
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
