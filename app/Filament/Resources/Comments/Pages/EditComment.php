<?php
namespace App\Filament\Resources\Comments\Pages;
use App\Filament\Resources\Comments\CommentResource;
use Filament\Resources\Pages\EditRecord;
class EditComment extends EditRecord
{
    protected static string $resource = CommentResource::class;
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
