<?php
namespace App\Filament\Resources\SpareParts\Pages;
use App\Filament\Resources\SpareParts\SparePartResource;
use Filament\Resources\Pages\CreateRecord;
class CreateSparePart extends CreateRecord
{
    protected static string $resource = SparePartResource::class;
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
