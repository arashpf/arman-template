<?php
namespace App\Filament\Resources\CustomThemes\Pages;
use App\Filament\Resources\CustomThemes\CustomThemeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
class ListCustomThemes extends ListRecords
{
    protected static string $resource = CustomThemeResource::class;
    protected ?string $heading = 'استودیو قالب — قالب‌های من';
    protected ?string $subheading = 'قالب خودتان را بسازید یا از یک قالب آماده کپی بگیرید، پیش‌نمایش ببینید و روی سایت مشتری فعال کنید.';

    protected function getHeaderActions(): array { return [CreateAction::make()]; }
}
