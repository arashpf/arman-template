<?php

namespace App\Filament\Resources\ArticleResource\Pages;

use App\Filament\Resources\ArticleResource\ArticleResource;
use Filament\Resources\Pages\CreateRecord;

class CreateArticle extends CreateRecord
{
    protected static string $resource = ArticleResource::class;
    protected string | \Filament\Support\Enums\Width | null $maxContentWidth = 'full';

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (empty($data['cover_media_id'])) {
            $data['cover_media_id'] = null;
        }

        if (empty($data['published_at'])) {
            $data['published_at'] = null;
        }

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}