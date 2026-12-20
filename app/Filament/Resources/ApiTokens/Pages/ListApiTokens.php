<?php
namespace App\Filament\Resources\ApiTokens\Pages;
use App\Filament\Resources\ApiTokens\ApiTokenResource;
use Filament\Resources\Pages\ListRecords;
class ListApiTokens extends ListRecords
{
    protected static string $resource = ApiTokenResource::class;
}
