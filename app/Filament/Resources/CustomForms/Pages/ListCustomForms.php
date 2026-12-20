<?php
namespace App\Filament\Resources\CustomForms\Pages;
use App\Filament\Resources\CustomForms\CustomFormResource;
use Filament\Resources\Pages\ListRecords;
class ListCustomForms extends ListRecords
{
    protected static string $resource = CustomFormResource::class;
}
