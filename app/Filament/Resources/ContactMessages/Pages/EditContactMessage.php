<?php
namespace App\Filament\Resources\ContactMessages\Pages;
use App\Filament\Resources\ContactMessages\ContactMessageResource;
use Filament\Resources\Pages\EditRecord;
class EditContactMessage extends EditRecord
{
    protected static string $resource = ContactMessageResource::class;
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
