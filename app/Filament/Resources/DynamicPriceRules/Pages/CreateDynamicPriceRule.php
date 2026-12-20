<?php
namespace App\Filament\Resources\DynamicPriceRules\Pages;
use App\Filament\Resources\DynamicPriceRules\DynamicPriceRuleResource;
use Filament\Resources\Pages\CreateRecord;
class CreateDynamicPriceRule extends CreateRecord
{
    protected static string $resource = DynamicPriceRuleResource::class;
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
