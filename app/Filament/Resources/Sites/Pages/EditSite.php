<?php
namespace App\Filament\Resources\Sites\Pages;
use App\Filament\Resources\Sites\SiteResource;
use Filament\Resources\Pages\EditRecord;
class EditSite extends EditRecord
{
    protected static string $resource = SiteResource::class;
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
