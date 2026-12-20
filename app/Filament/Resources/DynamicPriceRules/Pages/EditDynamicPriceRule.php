<?php
namespace App\Filament\Resources\DynamicPriceRules\Pages;
use App\Filament\Resources\DynamicPriceRules\DynamicPriceRuleResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
class EditDynamicPriceRule extends EditRecord
{
    protected static string $resource = DynamicPriceRuleResource::class;
    protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; }
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
