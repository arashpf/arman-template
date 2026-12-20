<?php
namespace App\Filament\Resources\ApiTokens\Pages;
use App\Filament\Resources\ApiTokens\ApiTokenResource;
use Filament\Resources\Pages\EditRecord;
class EditApiToken extends EditRecord
{
    protected static string $resource = ApiTokenResource::class;
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
