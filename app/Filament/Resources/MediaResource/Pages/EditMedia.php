<?php
namespace App\Filament\Resources\MediaResource\Pages;
use App\Filament\Resources\MediaResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Storage;
class EditMedia extends EditRecord
{
    protected static string $resource = MediaResource::class;
    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()->before(fn () => Storage::disk($this->record->disk)->delete($this->record->path))];
    }
    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (($data['path'] ?? null) && $data['path'] !== $this->record->path) {
            $meta = CreateMedia::metadata($data['path']);
            Storage::disk($this->record->disk)->delete($this->record->path);
            return [...$data, ...$meta];
        }
        return $data;
    }
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
