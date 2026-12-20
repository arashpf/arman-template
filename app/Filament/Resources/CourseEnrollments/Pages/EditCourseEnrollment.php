<?php
namespace App\Filament\Resources\CourseEnrollments\Pages;
use App\Filament\Resources\CourseEnrollments\CourseEnrollmentResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
class EditCourseEnrollment extends EditRecord
{
    protected static string $resource = CourseEnrollmentResource::class;
    protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; }
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
