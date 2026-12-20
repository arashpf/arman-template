<?php
namespace App\Filament\Resources\CustomForms\Pages;
use App\Filament\Resources\CustomForms\CustomFormResource;
use Filament\Resources\Pages\EditRecord;
class EditCustomForm extends EditRecord
{
    protected static string $resource = CustomFormResource::class;
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
