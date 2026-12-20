<?php
namespace App\Filament\Resources\GiftCards\Pages;
use App\Filament\Resources\GiftCards\GiftCardResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
class ListGiftCards extends ListRecords
{
    protected static string $resource = GiftCardResource::class;
    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()->label('صدور کارت هدیه')];
    }
}
