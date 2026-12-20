<?php
namespace App\Filament\Resources\DynamicPriceRules\Pages;
use App\Filament\Resources\DynamicPriceRules\DynamicPriceRuleResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
class ListDynamicPriceRules extends ListRecords
{
    protected static string $resource = DynamicPriceRuleResource::class;
    protected function getHeaderActions(): array { return [Actions\CreateAction::make()]; }
}
