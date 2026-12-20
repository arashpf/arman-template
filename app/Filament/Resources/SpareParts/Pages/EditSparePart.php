<?php
namespace App\Filament\Resources\SpareParts\Pages;
use App\Filament\Resources\SpareParts\SparePartResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
class EditSparePart extends EditRecord
{
    protected static string $resource = SparePartResource::class;
    protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; }
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
