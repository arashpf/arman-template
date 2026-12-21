<?php
namespace App\Filament\Resources\CustomThemes\Pages;
use App\Filament\Resources\CustomThemes\CustomThemeResource;
use Filament\Resources\Pages\CreateRecord;
class CreateCustomTheme extends CreateRecord
{
    protected static string $resource = CustomThemeResource::class;
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return CustomThemeResource::mutateData($data);
    }
}
