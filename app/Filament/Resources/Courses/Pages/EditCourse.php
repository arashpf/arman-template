<?php
namespace App\Filament\Resources\Courses\Pages;
use App\Filament\Resources\Courses\CourseResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
class EditCourse extends EditRecord
{
    protected static string $resource = CourseResource::class;
    protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; }
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
