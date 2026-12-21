<?php
namespace App\Filament\Resources\CustomThemes\Pages;
use App\Filament\Resources\CustomThemes\CustomThemeResource;
use App\Models\CustomTheme;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
class EditCustomTheme extends EditRecord
{
    protected static string $resource = CustomThemeResource::class;
    protected function mutateFormDataBeforeSave(array $data): array
    {
        return CustomThemeResource::mutateData($data, $this->record instanceof CustomTheme ? $this->record : null);
    }
    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('preview')->label('پیش‌نمایش زنده')->icon('heroicon-o-eye')
                ->action(fn () => redirect()->to(\App\Support\ThemeStudio::startPreview($this->record->slug))),
            Actions\DeleteAction::make(),
        ];
    }
}
