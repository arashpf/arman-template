<?php
namespace App\Filament\Resources\Properties\Pages;
use App\Filament\Resources\Properties\PropertyResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
class EditProperty extends EditRecord
{
    protected static string $resource = PropertyResource::class;
    protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; }
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
