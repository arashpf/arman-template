<?php
namespace App\Filament\Resources\ProductQuotes\Pages;
use App\Filament\Resources\ProductQuotes\ProductQuoteResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
class ListProductQuotes extends ListRecords
{
    protected static string $resource = ProductQuoteResource::class;
    protected function getHeaderActions(): array { return []; }
}
