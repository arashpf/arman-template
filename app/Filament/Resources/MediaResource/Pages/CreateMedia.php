<?php

namespace App\Filament\Resources\MediaResource\Pages;


use App\Filament\Resources\MediaResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Storage;

class CreateMedia extends CreateRecord
{
    protected static string $resource = MediaResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $path = $data['path'];
        $disk = 'public';

        $data['disk'] = $disk;
        $data['filename'] = basename($path);
        $data['size'] = Storage::disk($disk)->size($path);
        $data['mime_type'] = Storage::disk($disk)->mimeType($path) ?: 'application/octet-stream';

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}