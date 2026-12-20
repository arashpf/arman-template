<?php
namespace App\Filament\Resources\MediaFolders\Pages;
use App\Filament\Resources\MediaFolders\MediaFolderResource;
use Filament\Resources\Pages\CreateRecord;
class CreateMediaFolder extends CreateRecord
{
    protected static string $resource = MediaFolderResource::class;
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
