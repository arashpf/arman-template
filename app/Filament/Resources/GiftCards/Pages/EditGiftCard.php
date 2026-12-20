<?php
namespace App\Filament\Resources\GiftCards\Pages;
use App\Filament\Resources\GiftCards\GiftCardResource;
use Filament\Resources\Pages\EditRecord;
class EditGiftCard extends EditRecord
{
    protected static string $resource = GiftCardResource::class;
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
