<?php
namespace App\Filament\Resources\Redirects\Pages;
use App\Filament\Resources\Redirects\RedirectResource;
use Filament\Resources\Pages\EditRecord;
class EditRedirect extends EditRecord
{
    protected static string $resource = RedirectResource::class;
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
