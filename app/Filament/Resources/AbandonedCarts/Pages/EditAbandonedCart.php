<?php
namespace App\Filament\Resources\AbandonedCarts\Pages;
use App\Filament\Resources\AbandonedCarts\AbandonedCartResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
class EditAbandonedCart extends EditRecord
{
    protected static string $resource = AbandonedCartResource::class;
    protected function getHeaderActions(): array { return [DeleteAction::make()]; }
}
