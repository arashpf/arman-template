<?php
namespace App\Filament\Resources\MenuItems\Pages;
use App\Filament\Resources\MenuItems\MenuItemResource;
use Filament\Resources\Pages\EditRecord;
class EditMenuItem extends EditRecord
{
    protected static string $resource = MenuItemResource::class;
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
